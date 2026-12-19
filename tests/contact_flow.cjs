// Local only. Supply the current owner's credentials on stdin, username then password.
const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:8182',out='.browser-check/crm';
const marker='QA HGP '+require('node:crypto').randomBytes(9).toString('hex');
const query=mode=>JSON.parse(execFileSync('.browser-check/php/php.exe',['tests/contact_fixture.php',mode],{input:marker,encoding:'utf8'}));
let phase='login';
async function main(){
 const [user,password]=fs.readFileSync(0,'utf8').trim().split(/\r?\n/);
 const b=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 fs.mkdirSync(out,{recursive:true});
 try{
  const errors=[];
  const admin=await b.newPage(),p=await b.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
  for(const page of [p,admin]){
   page.setDefaultTimeout(7500);
   page.on('pageerror',err=>errors.push(err.name));
  }
  await admin.goto(base+'/admin/');
  await admin.fill('[name=username]',user);await admin.fill('[name=password]',password);
  const [login]=await Promise.all([admin.waitForResponse(r=>r.request().method()==='POST'),admin.locator('form button').last().click()]);
  console.log('Login status',login.status());assert.equal(login.status(),303);
  await admin.waitForSelector('.metric');
  for(const kind of ['consult','estimate']){
   phase=kind+' context';
   if(kind==='consult'){
    await p.goto(base+'/mau-noi-that/tu-trang-tri-lien-vach/');
    await p.locator('main a[href*="tu-van/?context=item0"]:visible').first().click();
   }else{
    await p.goto(base+'/du-toan/?context=item0');
    await p.fill('#area','78');
    await p.selectOption('#material','wood0');
    await p.selectOption('#level','complete');
    await p.selectOption('[data-measure] select','m');
    await p.fill('[data-measure] input','2.5');
    await p.fill('#estimate-note','Ghi chú thử nội bộ');
    await p.click('#estimate-form button.primary');
    await p.click('#estimate-result a[href*="tu-van/"]');
   }
   await p.waitForSelector('#contact-time');
   assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
   await p.fill('#contact-name',marker);
   await p.fill('#contact-phone',kind==='consult'?'0900000000':'+84900000000');
   await p.fill('#contact-time','Chiều thứ Bảy');
   await p.fill('#contact-message','Kiểm tra tư vấn nội thất '+kind);
   await p.click('[data-contact-next]');
   await p.waitForSelector('[data-error]:not(:empty)');
   await p.check('[name=consent]');
   if(kind==='estimate')await p.setInputFiles('#contact-plan','site/assets/images/design21/ban-tra.webp');
   if(kind==='consult')await p.screenshot({path:out+'/form.png'});
   phase=kind+' delivery';
   const [r]=await Promise.all([p.waitForResponse(r=>r.request().method()==='POST'&&r.url()===base+'/api/contact'),p.getByRole('button',{name:'Gửi yêu cầu tư vấn'}).click()]);
   assert.equal(r.status(),200);await p.waitForSelector('[data-contact-prepared]:visible');
   assert.ok(await p.evaluate(m=>![location.href,JSON.stringify(localStorage),JSON.stringify(sessionStorage)].join('').includes(m),marker));
   if(kind==='consult'){
    const data=Object.fromEntries(new URLSearchParams(r.request().postData()));
    const post=form=>p.request.post(base+'/api/contact',{headers:{Origin:base},form});
    assert.equal((await post(data)).status(),200);
    assert.equal((await post({...data,key:require('node:crypto').randomBytes(16).toString('hex')})).status(),200);
   }
   const rows=query('read');
   assert.equal(rows.length,kind==='consult'?1:2);
   const row=rows.find(t=>t.category===kind);
   assert.equal(row.context_code,'item0');assert.equal(row.status,'new');assert.ok(row.brief.includes('Chiều thứ Bảy'));
   assert.ok(row.brief.includes('Vật liệu mẫu'));
   if(kind==='estimate')assert.ok(row.brief.includes('78 m²')&&row.brief.includes('2.5 m dài')&&row.brief.includes('Ghi chú thử nội bộ'));
   phase=kind+' admin';
   await admin.goto(base+'/admin/?page=contacts');
   await admin.locator('a[href*="&id='+row.id+'"]').first().click();
   await admin.waitForSelector('[name=note]');
   const body=await admin.innerText('main');
   assert.ok(body.includes(marker)&&body.includes('Chiều thứ Bảy'));
   assert.ok(await admin.locator('main img').count());
   if(kind==='estimate'){
    const link=await admin.locator('a[href*="plan=1"]').getAttribute('href');
    assert.equal((await admin.request.get(base+link)).headers()['content-type'],'image/webp');
    assert.notEqual((await p.request.get(base+link)).headers()['content-type'],'image/webp');
   }
   await admin.selectOption('[name=assigned_to]',{index:1});
   await admin.fill('[name=appointment_at]','2030-05-12T15:30');
   await admin.fill('[name=note]','Lịch thử nội bộ');
   for(const status of (kind==='consult'?['contacted','working','quoted','won']:['lost'])){
    phase=kind+' '+status;
    await admin.selectOption('select[name=status]',status);
    if(status==='lost')await admin.selectOption('[name=loss_reason]',{index:1});
    await Promise.all([admin.waitForNavigation(),admin.click('[value=follow]')]);
    assert.equal(await admin.inputValue('select[name=status]'),status);
    assert.ok((await admin.innerText('main')).includes('Lịch thử nội bộ'));
    if(status==='contacted'){
     await admin.goto(base+'/admin/?page=contacts&category=appointments');
     await admin.locator('a[href*="&id='+row.id+'"]').first().click();
    }
   }
   console.log(kind,'OK real POST, duplicate, database, admin, assignment, notes and status');
  }
  assert.deepEqual(errors,[]);
 }finally{
  await b.close();
  assert.equal(query('clean'),0);console.log('Temporary requests removed');
 }
}
main().catch(e=>{console.error(phase,e.name,e.stack?.split('\n').find(s=>s.includes('contact_flow.cjs:')));process.exitCode=1});
