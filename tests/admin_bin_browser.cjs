const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH=require('node:path').resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const base='http://127.0.0.1:8182/admin/?page=contacts';
const fixture=mode=>execFileSync('.browser-check/php/php.exe',['tests/admin_bin.php',mode],{encoding:'utf8'});
const pages=[fixture('list'),fixture('bin')];
(async()=>{
for(const engine of [chromium,webkit]){
 const b=await engine.launch(engine===chromium?{executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'}:{});
 try{
 const p=await b.newPage();const errors=[];p.on('pageerror',e=>errors.push(e.message));
 let posts=[];
 p.setDefaultTimeout(10000);
 await p.route('**/*',route=>{
 const r=route.request();
 if(r.url().includes('crm=pulse'))return route.fulfill({json:{fresh:1,overdue:0,soon:0,priorities:{}}});
 if(!r.url().startsWith(base))return r.method()==='GET'?route.continue():route.abort();
 let bin=r.url().includes('bin=1');
 if(r.method()==='POST'){const data=new URLSearchParams(r.postData());posts.push(data.get('action'));bin=!bin;}
 return route.fulfill({contentType:'text/html; charset=utf-8',body:pages[+bin]});
 });
 for(const width of [1440,390,320,768]){
 await p.setViewportSize({width,height:900});await p.goto(base);await p.evaluate(()=>document.fonts.ready);
 const fits=()=>p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1);
 assert.ok(await fits(),'list '+width);
 const btn=p.locator('.contact-move [value=bin_contact]').first();
 await btn.waitFor();
 if(engine===chromium)await p.screenshot({path:'.browser-check/bin-'+width+'.png'});
 await btn.click();await p.locator('.bin-dialog').waitFor();
 await p.keyboard.press('Escape');await p.locator('.bin-dialog').waitFor({state:'detached'});
 assert.equal(posts.length,0);
 await btn.click();await p.locator('.bin-dialog [value=confirm]').click();
 await p.locator('[value=restore_contact]').first().waitFor();
 assert.ok(await fits(),'bin '+width);
 await p.locator('[value=restore_contact]').first().click();await btn.waitFor();
 assert.deepEqual(posts,['bin_contact','restore_contact']);posts=[];
 }
 assert.deepEqual(errors,[]); console.log(engine.name(),'4 widths, cancel, move and restore OK');
 }finally{await b.close()}
}
})().catch(e=>{console.error(e);process.exitCode=1});
