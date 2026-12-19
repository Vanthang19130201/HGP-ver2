const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const base='http://127.0.0.1:8182';
let phase='launch';
const check=(value,label)=>{if(!value)throw new Error('QA: '+label)};
const out='.browser-check/admin-review';
fs.mkdirSync(out,{recursive:true});
function preview(path,changes){
  const php='require "backend/bootstrap.php";require "backend/content.php";'+
    '[$path,$changes]=json_decode(stream_get_contents(STDIN),true);echo renderChanges(file_get_contents(SITE.$path."index.html"),$changes);';
  return execFileSync('.browser-check/php/php.exe',['-r',php],{input:JSON.stringify([path,changes]),encoding:'utf8'});
}
(async()=>{
 const browser=await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
 try{
  const page=await browser.newPage();
  page.setDefaultTimeout(6000);
  const errors=[];
  page.on('pageerror',()=>errors.push(phase));
  const go=async path=>{
    phase=path;
    const response=await page.goto(base+path,{waitUntil:'domcontentloaded'});
    check(response.status()===200,'HTTP '+response.status());
    await page.evaluate(()=>document.fonts.ready);
  };
  const size=async width=>{
    await page.setViewportSize({width,height:850});
    check(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'overflow '+width);
  };
  await go('/admin/');
  const csrf=await page.locator('[name=csrf]').inputValue();
  for(const origin of ['null','https://example.invalid']){
    const refused=await page.request.post(base+'/admin/',{headers:{Origin:origin},form:{csrf,action:'invalid'}});
    check(refused.status()===403 && !(await refused.text()).includes('Phiên'),'Origin guard');
  }
  const denied=await page.request.post(base+'/admin/',{headers:{Origin:base},form:{csrf:'invalid'}});
  check(denied.status()===403 && (await denied.text()).includes('Phiên'),'CSRF guard');
  console.log('Origin and CSRF guards OK');
  for(const width of [360,768,1440]){
    await size(width);
    await page.screenshot({path:out+'/login-'+width+'.png'});
  }
  phase='login';
  const [name,password]=fs.readFileSync(process.argv.includes('--fixture-stdin')?0:'.browser-check/.env.admin','utf8').trim().split(/\r?\n/);
  await page.fill('[name=username]',name);
  await page.fill('[name=password]',password);
  const loginResponse=page.waitForResponse(r=>r.request().method()==='POST');
  await page.getByRole('button',{name:'Đăng nhập'}).click();
  console.log('Login HTTP',(await loginResponse).status(),await page.title());
  await page.waitForSelector('.metric');
  for(const [name,path] of [['editor','/admin/?page=homepage'],['library','/admin/?page=media'],['preview','/?home_preview=1']]){
    await go(path);
    if(name==='editor')assert.equal(await page.locator('[data-block]').count(),12);
    if(name==='library')assert.equal(await page.locator('input[type=file]').count(),1);
    if(name==='preview')assert.ok((await page.title()).includes('Xem trước'));
    await page.screenshot({path:out+'/actual-'+name+'.png'});
  }
  console.log('Homepage, library and authenticated preview OK');
  for(const width of [360,768,1440]){
    for(const route of ['home','contacts','contacts&category=estimate','content','content&kind=service','content&kind=project','content&kind=reference','content&kind=article','content&kind=faq','activity']){
      await go('/admin/?page='+route);
      await size(width);
      if(route==='home')await page.screenshot({path:out+'/home-'+width+'.png'});
      if(route.startsWith('content')){
        await page.locator('td a').first().click();
        await page.waitForSelector('textarea[name=body]');
        await size(width);
      }
    }
    console.log('Admin OK',width);
  }
  await page.click('[value=logout]');
  await page.waitForSelector('[name=password]');
  phase='customer content';
  const changes={};
  for(const code of ['faq0','faq8','post0','item0','s0','project0','project1']){
    changes[code]={title:'Mới & '+code,body:'Đoạn đầu '+code+'\nĐoạn sau <b>thử</b>\nMục 2\nNội dung 2'};
  }
  for(const [path,code] of [
    ['/cau-hoi/','faq0'],['/cau-hoi/','faq8'],['/kien-thuc/do-bep-truoc-khi-dat-tu/','post0'],
    ['/mau-noi-that/tu-trang-tri-lien-vach/','item0'],['/dich-vu/thiet-ke-noi-that/','s0'],
    ['/du-an/nha-o-phong-khach-va-bep/','project0'],['/du-an/can-ho-bep-va-phong-ngu/','project1']
  ]){
    const html=preview(path,changes);
    await page.route(base+path,r=>r.fulfill({contentType:'text/html; charset=utf-8',body:html}),{times:1});
    await go(path);
    if(code.startsWith('faq'))await page.getByText(changes[code].title,{exact:true}).click();
    check(await page.locator('main').innerText().then(t=>t.includes(changes[code].title)&&t.includes('Đoạn đầu '+code)&&t.includes('Đoạn sau <b>thử</b>')),'render '+code);
    if(code==='post0'){
      assert.equal(await page.locator('.article-toc a').count(),2);
      await page.locator('.article-toc a').last().click();
      check(page.url().endsWith('#muc-2'),'article anchor');
      assert.equal(await page.locator('#muc-2 p').innerText(),'Nội dung 2');
    }
  }
  console.log('Content previews OK');
  await page.evaluate(()=>sessionStorage.setItem('hgp.brief.v2',JSON.stringify({
    building:'flat',areas:['area0'],pieces:['piece0'],
    estimate:{area:78,material:'wood0',level:'complete',measures:[{code:'piece0',unit:'m',quantity:2.5}]}
  })));
  await go('/tu-van/?context=item0');
  const token=await (await page.request.get(base+'/api/contact')).json();
  const rejected=await page.request.post(base+'/api/contact',{headers:{Origin:base},form:{csrf:token.csrf,consent:'no'}});
  check(rejected.status()===422,'reject incomplete request');
  await page.fill('#contact-name','Kiểm thử');
  await page.fill('#contact-phone','0900000000');
  await page.fill('#contact-message','Dữ liệu thử nghiệm');
  await page.click('[data-contact-next]');
  await page.click('[data-contact-next]');
  await page.waitForSelector('[data-error]:not(:empty)');
  await page.check('[name=consent]');
  const requests=[];
  await page.route(base+'/api/contact',async route=>{
    if(route.request().method()==='GET')return route.continue();
    requests.push(new URLSearchParams(route.request().postData()));
    await route.fulfill({status:requests.length===1?500:200,json:{saved:requests.length>1}});
  });
  await page.click('[data-contact-next]');
  await page.waitForSelector('[data-error]:not(:empty)');
  check(await page.isHidden('[data-contact-prepared]'),'false success');
  await page.click('[data-contact-next]');
  await page.waitForSelector('[data-contact-prepared]:visible');
  check(requests.length===2 && requests[0].get('key')===requests[1].get('key') && requests[1].get('context')==='item0' && requests[1].get('consent')==='yes','retry/context');
  const estimate=JSON.parse(requests[1].get('brief')).estimate;
  check(estimate.area===78 && estimate.measures[0].quantity===2.5,'estimate');
  check(await page.evaluate(()=>![location.href,JSON.stringify(localStorage),JSON.stringify(sessionStorage)].join('').includes('0900000000')),'privacy');
  check(!errors.length,'page errors '+errors.join(','));
  console.log('Consent, estimate, simulated failure/retry and success OK');
  await page.reload();
  check(await page.isHidden('[data-contact-prepared]'),'stale success after refresh');
  await page.unroute(base+'/api/contact');
  const staticUrl=base+'/tu-van/';
  await page.route(staticUrl,r=>r.fulfill({contentType:'text/html; charset=utf-8',body:fs.readFileSync('site/tu-van/index.html')}),{times:1});
  await go('/tu-van/');
  await page.fill('#contact-name','Kiểm thử');
  await page.fill('#contact-phone','0900000000');
  await page.fill('#contact-message','Dữ liệu thử nghiệm');
  await page.click('[data-contact-next]');
  await page.check('[name=consent]');
  await page.route(base+'/api/contact',r=>{errors.push('static POST');return r.abort()});
  await page.click('[data-contact-next]');
  await page.waitForSelector('[data-contact-prepared]:visible');
  check(!errors.length && (await page.locator('[data-contact-prepared]').innerText()).includes('chưa được gửi'),'static fallback');
  console.log('Static fallback OK');
 }finally{await browser.close()}
})().catch(e=>{
 console.error('Failed at',phase,e.message.startsWith('QA:')?e.message:e.name,e.stack.split('\n').find(s=>s.includes('admin_visual.cjs:'))||'');
 process.exitCode=1;
});
