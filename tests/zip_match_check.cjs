const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const out='tests/zip-match';fs.mkdirSync(out,{recursive:true});
(async()=>{const results=[],errors=[];try{for(const engine of ['Chrome','WebKit']){
 const browser=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',headless:true}):webkit.launch());
 try{const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));await page.emulateMedia({reducedMotion:'reduce'});
 for(const width of [390,1280]){await page.setViewportSize({width,height:width===390?844:800});for(const [name,route] of [['home',''],['catalog','mau-noi-that/'],['product','mau-noi-that/tu-trang-tri-lien-vach/'],['services','dich-vu/'],['contact','tu-van/']]){
 await page.goto('http://localhost:8080/'+route);await page.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].filter(i=>i.getClientRects().length&&i.getBoundingClientRect().top<innerHeight).map(i=>{i.loading='eager';return i.decode().catch(()=>{})}));});
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false,name+' overflow');
 await page.screenshot({path:`${out}/${engine}-${width}-${name}.jpg`,type:'jpeg',quality:85});results.push({engine,width,page:name,overflow:false});if(engine==='Chrome'&&name==='home'){await page.evaluate(async()=>{await Promise.all([...document.images].filter(i=>i.hasAttribute('src')).map(i=>{i.loading='eager';return i.decode().catch(()=>{})}));});await page.screenshot({path:`${out}/${engine}-${width}-home-full.jpg`,type:'jpeg',quality:80,fullPage:true});}
 }
 await page.goto('http://localhost:8080/');if(width===390){await page.locator('.menu-toggle').click();await page.locator('#more-trigger-mobile').click();assert.equal(await page.locator('#more-trigger-mobile').getAttribute('aria-expanded'),'true');await page.screenshot({path:`${out}/${engine}-${width}-menu.jpg`,type:'jpeg',quality:85});if(engine==='Chrome')fs.copyFileSync(`${out}/${engine}-${width}-menu.jpg`,`${out}/states/mobile-menu.jpg`);await page.keyboard.press('Escape');}else{await page.locator('#more-trigger-desktop').click();await page.locator('#more-panel-desktop .more-label').click();assert.equal(await page.locator('#more-trigger-desktop').getAttribute('aria-expanded'),'true');await page.keyboard.press('Escape');}
 await page.goto('http://localhost:8080/mau-noi-that/');await page.locator('[data-catalog-choice=room][data-value=room0]').click();await page.locator('[data-catalog-choice=wood][data-value=wood0]').click();assert.equal(await page.locator('main .editorial-card:visible').count(),3);assert.match(page.url(),/room=room0/);await page.locator('[data-reference-reset]').click();assert.equal(await page.locator('main .editorial-card:visible').count(),12);await page.locator('.catalog-search summary').click();await page.locator('[name=sample-query]').fill('go soi');assert.equal(await page.locator('main .editorial-card:visible').count(),2);
 results.push({engine,width,filters:'passed',more:'passed'});
 }
 }finally{await browser.close();}
 }assert.deepEqual(errors,[]);}finally{fs.writeFileSync(out+'/visual-results.json',JSON.stringify({results,errors,limits:'Local Windows Chrome/WebKit; not physical Safari/iOS.'},null,2));}console.log('ZIP visual and interaction checks passed.');})().catch(e=>{console.error(e);process.exitCode=1});
