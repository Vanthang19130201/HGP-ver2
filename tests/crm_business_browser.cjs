const assert=require('node:assert/strict'),path=require('node:path'),{execFileSync}=require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const php=(file,arg)=>execFileSync('.browser-check/php/php.exe',['tests/'+file+'.php',arg],{encoding:'utf8'});
const quote=php('crm_business','html');
const detail=php('crm-check','detail').replace('<section class="panel related-contacts">',quote.match(/<article class="quote-sheet">[\s\S]*?<\/article>/)[0]+'<section class="panel related-contacts">');
const base='http://127.0.0.1:8182/admin/?page=contacts';
async function test(engine){
 const browser=await engine.launch(engine===chromium?{executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'}:{});
 try{
 const page=await browser.newPage({viewport:{width:360,height:780}});
 page.setDefaultTimeout(7000);
 await page.route('**/admin/?*',r=>r.fulfill({contentType:'text/html; charset=utf-8',body:detail}));
 await page.goto(base);
 await page.locator('.crm-quotes summary').click();
 const form=page.locator('[data-quote]');
 for(const [key,value] of Object.entries({title:'QA',qty:'1,125',price:'1004',unit:'m²'}))await form.locator('[data-col='+key+']').fill(value);
 assert.match(await form.locator('output').textContent(),/1\.130/);
 await form.locator('[data-add]').click();
 assert.equal(await form.locator('fieldset').count(),2);
 assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
 await form.locator('[data-remove]').first().click();
 assert.equal(await form.locator('[data-col=qty]').getAttribute('name'),'lines[0][qty]');
 await page.evaluate(()=>{window.print=()=>{}});
 await page.locator('[data-print]').click();
 await page.emulateMedia({media:'print'});
 assert.equal(await page.locator('main').isVisible(),false);
 assert.match(await page.locator('.print-order').innerText(),/1\.130/);
 if(engine===chromium)assert.ok((await page.pdf()).length>1000);
 console.log(engine.name(),'quote rows, totals, mobile width and print isolation OK');
 }finally{await browser.close()}
}
(async()=>{for(const engine of [chromium,webkit])await test(engine)})().catch(err=>{console.error(err);process.exitCode=1});
