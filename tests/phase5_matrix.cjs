const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const routes=JSON.parse(fs.readFileSync('docs/frontend-routes.json')),out='tests/phase5',results=[],errors=[];
(async()=>{try{for(const engine of ['Chrome','WebKit']){
 const browser=await(engine==='Chrome'?chromium.launch({headless:true,executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):webkit.launch({headless:true}));
 try{const context=await browser.newContext(),page=await context.newPage();page.on('pageerror',e=>errors.push({engine,error:e.message}));page.on('response',r=>{if(r.status()>=400)errors.push({engine,status:r.status(),url:r.url()})});
 const sizes=[320,360,375,390,414,430,768,820,1024,1280,1366,1440,1536,1920].map(width=>({width,height:844,mode:'viewport'})).concat([{width:844,height:390,mode:'landscape'},{width:1280,height:480,mode:'short desktop'},{width:1024,height:640,mode:'125% equivalent CSS viewport'},{width:853,height:533,mode:'150% equivalent CSS viewport'}]);
 for(const size of sizes){await page.setViewportSize({width:size.width,height:size.height});for(const route of routes){
  await page.goto('http://localhost:8080/'+route.url);await page.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].filter(i=>i.getBoundingClientRect().top<innerHeight).map(i=>i.decode().catch(()=>{})))});
  const check=await page.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,h1:document.querySelectorAll('h1').length,clipped:[...document.querySelectorAll('main h1,main h2,main label,main legend')].filter(n=>{const s=getComputedStyle(n);return n.getClientRects().length&&['hidden','clip'].includes(s.overflowY)&&n.scrollHeight>n.clientHeight+2}).length,bodyFont:getComputedStyle(document.body).fontFamily,creditVisible:!!document.querySelector('.template-credit')?.getClientRects().length,contactVisible:!!document.querySelector('.footer-essential .footer-contact')?.getClientRects().length}));
  const entry={engine,url:route.url,...size,...check};results.push(entry);assert.ok(!check.overflow&&check.h1===1&&!check.clipped&&check.creditVisible&&check.contactVisible,JSON.stringify(entry));
 }console.log(engine+' '+size.width+'×'+size.height+' '+size.mode+': 43 routes passed');fs.writeFileSync(path.join(out,'matrix-results.json'),JSON.stringify({results,errors},null,2));}
 }finally{await browser.close();}
}assert.equal(errors.length,0,JSON.stringify(errors));}finally{fs.writeFileSync(path.join(out,'matrix-results.json'),JSON.stringify({results,errors,limits:'Windows engines. CSS viewport zoom equivalents; browser toolbar zoom, physical device and virtual keyboard were not operated.'},null,2));}})().catch(e=>{console.error(e);process.exitCode=1});
