const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const out=process.env.HGP_QA_DIR||'tests/header-footer',company=JSON.parse(fs.readFileSync('site/assets/data/design21.json','utf8')).find(r=>r.code==='company').fields;
(async()=>{const checks=[],errors=[];fs.mkdirSync(out+'/after',{recursive:true});try{for(const engine of ['Chrome','WebKit']){
 const browser=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',headless:true}):webkit.launch());
 try{const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));await page.emulateMedia({reducedMotion:'reduce'});
 const footerShot=async file=>{const style=await page.addStyleTag({content:'.site-header{visibility:hidden!important}'});try{await page.locator('footer').screenshot({path:file});}finally{await style.evaluate(n=>n.remove());}};
 for(const width of [320,390,430,768,1024,1121,1280,1440,1920]){
  await page.setViewportSize({width,height:844});await page.goto('http://localhost:8080/mau-noi-that/');await page.waitForFunction(()=>getComputedStyle(document.body).fontFamily.includes('Inter'));await page.evaluate(()=>document.fonts.ready);
  const r=await page.evaluate(()=>{const a=document.querySelector('.brand').getBoundingClientRect(),b=document.querySelector('#navigation').getBoundingClientRect(),c=document.querySelector('.header-tools').getBoundingClientRect();return{overflow:document.documentElement.scrollWidth>innerWidth,overlap:b.width?(a.right>b.left||b.right>c.left):a.right>c.left};});assert.ok(!r.overflow&&!r.overlap,JSON.stringify({engine,width,...r}));
  assert.equal(await page.locator('.menu-toggle').isVisible(),width<=1120,'menu breakpoint');assert.equal(await page.locator('#navigation').isVisible(),width>1120,'navigation breakpoint');
  if(width<=1120){await page.locator('.menu-toggle').click();assert.ok(await page.locator('#mobile-drawer').evaluate(n=>n.open));await page.keyboard.press('Escape');await page.waitForFunction(()=>document.activeElement===document.querySelector('.menu-toggle'),null,{timeout:5000});assert.ok(await page.locator('.menu-toggle').evaluate(n=>n===document.activeElement));}
  assert.equal(await page.locator('footer .phone').getAttribute('href'),'tel:'+company.phone);assert.equal(await page.locator('footer .footer-location p').textContent(),company.address);
  assert.equal(new URL(await page.locator('.footer-map').getAttribute('href')).searchParams.get('query'),company.address);await page.locator('footer').scrollIntoViewIfNeeded();
  assert.ok(await page.locator('.footer-socials a').evaluateAll(a=>a.length===2&&a.every(n=>n.getAttribute('aria-label')&&n.getBoundingClientRect().width>=44&&n.getBoundingClientRect().height>=44)),'named 44px social controls');
  if(engine==='Chrome'&&[320,390,768,1024,1280,1440,1920].includes(width)){await page.evaluate(()=>document.activeElement?.blur());await page.locator('header').screenshot({path:`${out}/after/header-${width}.png`});await footerShot(`${out}/after/footer-${width}.png`);}
  if(await page.locator('.footer-details>summary').isVisible())await page.locator('.footer-details>summary').click();assert.ok(await page.locator('.footer-details nav>a').first().isVisible());assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  if(engine==='Chrome'&&width===1440)await footerShot(`${out}/after/footer-expanded.png`);
  assert.equal(await page.locator('footer a[href*="htmlcodex"],footer a[href*="themewagon"]').count(),0);
  assert.ok(await page.locator('.footer-bottom a[href="dieu-khoan/"]').isVisible());
  if(width===390||width===1440){
    await page.locator('.footer-bottom a[href="dieu-khoan/"]').click();
    await page.waitForURL('**/dieu-khoan/');
    for(const host of ['htmlcodex.com','themewagon.com']){
      assert.ok(await page.locator('main .website-credits a[href="https://'+host+'/"]').isVisible());
    }
  }
  checks.push({engine,width,...r,menuBreakpoint:true,contactLinks:true,footerAccordion:true});
 }
 await page.setViewportSize({width:1440,height:844});await page.goto('http://localhost:8080/');await page.evaluate(()=>document.fonts.ready);await page.locator('header').screenshot({path:`${out}/after/${engine}-header-home.png`});
 await page.goto('http://localhost:8080/mau-noi-that/tu-trang-tri-lien-vach/');assert.match(await page.locator('.footer-consult').getAttribute('href'),/context=item0/);await page.locator('.footer-consult').click();await page.waitForURL('**/tu-van/?context=item0');assert.ok(await page.locator('.context-note').isVisible());checks.push({engine,footerConsultationContext:true});
 }finally{await browser.close();}
 }assert.deepEqual(errors,[]);}finally{fs.writeFileSync(out+'/layout-results.json',JSON.stringify({checks,errors,limits:'Local Windows Chrome/WebKit; no physical iOS claim.'},null,2));}console.log('18 header/footer configurations passed.');})().catch(e=>{console.error(e);process.exitCode=1});
