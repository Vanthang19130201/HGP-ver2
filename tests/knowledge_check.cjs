const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const out='tests/knowledge',checks=[],errors=[],routes=JSON.parse(fs.readFileSync('docs/frontend-routes.json')),articles=routes.filter(r=>r.page==='article'),data=JSON.parse(fs.readFileSync('site/assets/data/design21.json','utf8')).filter(r=>r.kind==='article');
fs.mkdirSync(out,{recursive:true});assert.equal(articles.length,6);
(async()=>{try{for(const engine of ['Chrome','WebKit']){
 const b=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):webkit.launch());
 try{const page=await b.newPage({viewport:{width:390,height:844},deviceScaleFactor:1});page.on('pageerror',e=>errors.push({engine,error:e.message}));
 await page.emulateMedia({reducedMotion:'reduce'});
 const ok=(name,v)=>{assert.ok(v,engine+': '+name);checks.push({engine,name,passed:true});console.log(engine+': '+name)};
 const go=async r=>{await page.goto('http://localhost:8080/'+r);await page.evaluate(()=>document.fonts.ready)};
 const shot=async name=>{await page.evaluate(async()=>{await Promise.all([...document.images].map(i=>{i.loading='eager';return i.decode().catch(()=>{})}))});await page.screenshot({path:out+'/'+engine.toLowerCase()+'-'+name+'.jpg',fullPage:true,type:'jpeg',quality:80})};
 await go('');await page.locator('.knowledge .section-heading a').click();await page.waitForFunction(()=>location.pathname==='/kien-thuc/');ok('homepage opens all six practical articles',await page.locator('main .journal-card').count()===6);
 for(const width of [320,390,430,768,1024,1280,1440,1920]){
  await page.setViewportSize({width,height:844});await go('kien-thuc/');ok('index without overflow '+width,await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  for(let i=0;i<articles.length;i++){
   await go(articles[i].url);const record=data.find(r=>r.title===articles[i].title);
   await page.locator('.journal-hero img').evaluate(n=>n.decode());
   ok('readable article '+record.code+' at '+width,await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth&&document.querySelector('.journal-hero img').naturalWidth>0&&document.querySelectorAll('.article-section').length===5&&document.querySelectorAll('.article-checklist li').length===4));
   if(width===390){await page.locator('.article-toc a').nth(2).focus();await page.keyboard.press('Enter');await page.waitForFunction(()=>document.activeElement.id==='muc-3');ok('TOC updates URL and focuses visible section '+record.code,await page.evaluate(()=>location.hash==='#muc-3'&&document.activeElement.getBoundingClientRect().top>=parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header'))));
    ok('image credit links to company source '+record.code,(await page.locator('.journal-hero figcaption a').getAttribute('href')).startsWith('https://noithathoanggiaphat.com/'));
    ok('related articles are distinct and exclude current '+record.code,await page.locator('.related .journal-card').evaluateAll((nodes,id)=>nodes.length===3&&new Set(nodes.map(n=>n.dataset.code)).size===3&&nodes.every(n=>n.dataset.code!==id),record.code));
    await page.locator('.article-consult a.primary').click();await page.waitForFunction(()=>document.body.dataset.page==='contact');ok('consultation carries article context '+record.code,await page.locator('.context-note').textContent().then(s=>s.includes(record.title)));
   }
  }
 }
 await page.setViewportSize({width:390,height:844});await go(articles[2].url+'#muc-4');await page.waitForFunction(()=>Math.abs(document.getElementById('muc-4').getBoundingClientRect().top)<180);ok('direct section URL restores reading position',true);
 await go('tim-kiem/?q=tu%20van%20noi%20that');ok('global unaccented search includes new articles',await page.locator('main [data-code=post5]').isVisible());
 await go('kien-thuc/');await page.locator('main [data-code=post4] h2 a').click();await page.waitForFunction(()=>document.body.dataset.page==='article');await page.goBack();await page.waitForFunction(()=>location.pathname==='/kien-thuc/'&&document.body.dataset.page==='listing'&&!document.documentElement.hasAttribute('aria-busy'));ok('Back restores article index',await page.locator('main .journal-card').count()===6);
 for(const width of [390,1440]){await page.setViewportSize({width,height:844});await go('kien-thuc/');await shot('index-'+width+'-after');for(const i of [0,2,5]){await go(articles[i].url);await shot('post'+i+'-'+width+'-after')}}
 }finally{await b.close()}
}assert.deepEqual(errors,[]);}finally{fs.writeFileSync(out+'/knowledge-results.json',JSON.stringify({checks,errors,articleCount:articles.length,totalRoutes:routes.length,limits:'Windows Chrome/WebKit emulation; images sourced from company website, Facebook unavailable.'},null,2))}})().catch(e=>{console.error(e);process.exitCode=1});
