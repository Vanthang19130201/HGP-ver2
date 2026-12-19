const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:8182/',out='.browser-check/syncQA';
(async()=>{
 const [name,password]=fs.readFileSync(0,'utf8').trim().split(/\r?\n/);
 const b=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'});
 const p=await b.newPage({viewport:{width:1366,height:820}});
 const issues=[];
 p.on('response',r=>{if(r.status()>=400)issues.push([r.status(),new URL(r.url()).pathname])});
 p.on('pageerror',e=>issues.push(e.message));
 p.setDefaultTimeout(9000);
 try{
  await p.goto(base+'admin/');
  await p.fill('[name=username]',name);await p.fill('[name=password]',password);
  await p.getByRole('button',{name:'Đăng nhập'}).click();await p.waitForSelector('.metric');
  for(const q of ['settings','content&kind=article&code=post0','content&kind=product&code=item0','media&originals=1','homepage']){
   await p.goto(base+'admin/?page='+q);
   if(q==='settings')await p.waitForSelector('[name=copy_hours]');
   if(q==='homepage'){
    await p.click('[data-preview-width="390"]');
    await p.frameLocator('#hp-preview iframe').locator('#hero-image').waitFor();
    await p.click('[data-close-preview]');
    await p.click('[data-block="chi-tiet"] .block-title');
    assert.equal(await p.locator('.hp-pin').count(),9);
    await p.locator('.hp-stage').first().scrollIntoViewIfNeeded();
    const pt=await p.locator('.hp-pin').first().boundingBox();
    const point=p.locator('[name="fields[chi-tiet][living-room-sofa_x]"]');
    const initial=await point.inputValue();
    await p.mouse.move(pt.x+16,pt.y+16);await p.mouse.down();await p.mouse.move(pt.x+63,pt.y+32,{steps:4});await p.mouse.up();
    assert.notEqual(await point.inputValue(),initial);
    console.log('Authenticated preview and dragging OK');
   }
   for(const width of [1366,390,320]){
    await p.setViewportSize({width,height:840});
    await p.evaluate(()=>document.fonts.ready);
    if(q==='homepage')await p.locator('.hp-stage').first().scrollIntoViewIfNeeded();
    const delta=await p.evaluate(()=>document.documentElement.scrollWidth-innerWidth);
    if(delta>0)issues.push([q,width,delta]);
    if(width!==320)await p.screenshot({path:out+'/'+q+'-'+width+'.png'});
   }
   console.log(q,'checked');
  }
  console.log('Issues',JSON.stringify(issues));assert.equal(issues.length,0);
 }finally{await b.close()}
})().catch(e=>{console.error(e.message.slice(0,220));process.exitCode=1})
