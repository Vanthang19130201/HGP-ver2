const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit,firefox}=require('../.browser-check/qa/node_modules/playwright');
const out=(process.env.HGP_QA_DIR||'tests/final-refinement')+'/after',checks=[];
(async()=>{fs.mkdirSync(out,{recursive:true});for(const engine of ['Chrome','WebKit','Firefox']){
 const browser=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):engine==='WebKit'?webkit.launch():firefox.launch());
 try{const p=await browser.newPage({reducedMotion:'reduce'});
  for(const width of [320,360,375,390,414,430,768,820,1024,1280,1366,1440,1536,1920]){
   await p.setViewportSize({width,height:844});await p.goto('http://localhost:8080/');await p.evaluate(()=>document.fonts.ready);
   const r=await p.locator('.hero h1').evaluate(n=>{const [a,b]=[...n.children].map(s=>s.getBoundingClientRect());return{overflow:document.documentElement.scrollWidth>innerWidth,gap:b.left-a.right,newLine:b.top>a.top+5}});
   assert.ok(!r.overflow&&(r.newLine||r.gap>=4),JSON.stringify({engine,width,...r}));checks.push({engine,width,...r});
   if([390,1440].includes(width)){
    await p.evaluate(async()=>{await Promise.all([...document.images].filter(i=>i.hasAttribute('src')).map(i=>{i.loading='eager';return i.decode().catch(()=>{})}))});
    await p.screenshot({path:path.join(out,engine.toLowerCase()+'-home-'+width+'.jpg'),fullPage:true,type:'jpeg',quality:80});
   }
  }
  if(engine==='Chrome')for(const [name,route] of [['catalog','mau-noi-that/'],['product','mau-noi-that/tu-trang-tri-lien-vach/'],['services','dich-vu/'],['service','dich-vu/noi-that-tron-goi/'],['projects','du-an/'],['project','du-an/noi-that-go-tu-nhien-cho-nha-pho/'],['knowledge','kien-thuc/'],['article','kien-thuc/do-bep-truoc-khi-dat-tu/'],['estimate','du-toan/'],['contact','tu-van/']])for(const width of [390,1440]){
   await p.setViewportSize({width,height:844});await p.goto('http://localhost:8080/'+route);await p.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].filter(i=>i.hasAttribute('src')).map(i=>{i.loading='eager';return i.decode().catch(()=>{})}))});
   await p.screenshot({path:path.join(out,name+'-'+width+'.jpg'),fullPage:true,type:'jpeg',quality:80});
  }
  console.log(engine+': final Hero geometry and screenshots passed');
 }finally{await browser.close()}
}fs.writeFileSync(path.join(out,'visual-results.json'),JSON.stringify({checks},null,2));})().catch(e=>{console.error(e);process.exitCode=1});
