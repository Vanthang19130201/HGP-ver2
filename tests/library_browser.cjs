const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const path=require('node:path');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const base='http://127.0.0.1:8182';
const php='.browser-check/php/php.exe';
const preview=execFileSync(php,['tests/library_check.php','preview'],{encoding:'utf8'});
async function check(engine){
  const browser=await engine.launch(engine===chromium?{executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}:{});
  try {
    const page=await browser.newPage();
    const errors=[];
    page.setDefaultTimeout(7000);
    page.on('pageerror',error=>errors.push(error.message));
    await page.route(base+'/media/**',route=>route.fulfill({path:route.request().url().endsWith('.mp4')?
      'site/assets/videos/workshop/villa-q9-ground-preview.mp4':'site/assets/images/design21/hero-can-ho.webp'}));
    await page.route(base+'/admin/?**',route=>{
      const req=route.request(), query=new URL(req.url()).search.slice(1);
      const body=query==='page=media'?preview:execFileSync(php,['tests/admin_preview.php'],{
        encoding:'utf8',input:JSON.stringify([query,req.postData()||'','editor'])});
      assert.ok(body.startsWith('<!doctype html>')&&!/PHP (Fatal|Warning)/.test(body));
      return route.fulfill({contentType:'text/html',body,headers:{'Content-Security-Policy':"default-src 'self'; form-action 'self'"}});
    });
    for (const width of [1366,375]){
      await page.setViewportSize({width,height:900});
      await page.goto(base+'/admin/?page=media',{waitUntil:'domcontentloaded'});
      const image=page.locator('.library form').filter({has:page.locator('canvas')}).first();
      await image.locator('summary').filter({hasText:'Mô tả'}).click();
      await image.locator('[name=ratio]').selectOption('16:9');
      await image.locator('[name=x]').fill('75');
      await page.waitForFunction(()=>document.querySelector('.lib canvas:not([hidden])')?.height===270);
      assert.ok(await image.locator('button[name=hidden]').isDisabled());
      assert.ok(await page.locator('.lib video[poster]').count());
      const fits=async()=>assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow '+width);
      await fits();
      await page.locator('.tabs [data-originals]').click();
      await page.locator('[name=asset]').first().waitFor({state:'attached'});
      assert.equal(await page.locator('[name=asset]').count(),20);
      await fits();
      await page.locator('#search [name=type]').selectOption('video');
      await page.locator('#search button').first().click();
      await page.locator('.lib video').first().waitFor();
      assert.equal(await page.locator('.lib video').count(),4);
      await fits();
      await page.locator('.tabs a[href*="hidden=1"]').click();
      await page.locator('.lib h2').filter({hasText:'Thùng rác'}).waitFor();
    }
    assert.deepEqual(errors,[]);
    console.log(engine.name(),'desktop/mobile library, focus preview, usage, search, trash OK');
  } finally {await browser.close();}
}
(async()=>{await check(chromium);await check(webkit)})().catch(error=>{console.error(error);process.exitCode=1});
