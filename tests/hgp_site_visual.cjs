const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
(async()=>{
const routes=JSON.parse(fs.readFileSync('docs/frontend-routes.json','utf8'));
const base='http://127.0.0.1:8182/';
for(const engine of ['Chrome','WebKit']){
 const b=engine==='Chrome'?await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):await webkit.launch();
 try{
 const p=await b.newPage({reducedMotion:'reduce',deviceScaleFactor:.6});
 const issues=[];
 p.on('pageerror',e=>issues.push(e.message.slice(0,100)));
 p.on('response',r=>{if(r.status()>=400)issues.push([r.status(),new URL(r.url()).pathname])});
 for(const width of [1440,390]){
 await p.setViewportSize({width,height:900});
 for(const {url} of routes){
 await p.goto(base+url,{waitUntil:'load',timeout:15000});
 const ok=await p.evaluate(async()=>{
   await document.fonts.ready;
   const css=[...document.styleSheets].some(s=>s.href?.includes('frontend.min.css')&&s.cssRules.length>50);
   const title=document.querySelector('main h1');
   return [css,document.documentElement.scrollWidth<=innerWidth,!!title,!!document.querySelector('.site-header')];
 });
 if(ok.includes(false))issues.push([width,url,ok]);
 if(['','mau-noi-that/','du-an/'].includes(url))await p.screenshot({path:'.browser-check/current-'+engine+'-'+width+'-'+(url.split('/')[0]||'home')+'.jpg'});
 }
 console.log(engine,width,routes.length,'pages, issues:',JSON.stringify(issues.slice(0,8)));
 }
 if(issues.length)process.exitCode=1;
 }finally{await b.close()}
}
})().catch(e=>{console.error(e.message);process.exitCode=1});
