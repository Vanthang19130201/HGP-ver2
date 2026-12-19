const fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process');
const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const base='http://127.0.0.1:8182';
const routes=fs.readdirSync('site',{recursive:true}).filter(f=>f.endsWith('.html')).map(f=>'/'+f.replaceAll('\\','/').replace(/index.html$/,''));
const admin=['home','homepage','contacts','contacts&category=estimate','contacts&fixture=1','content','content&kind=faq','content&kind=article&code=post0','content&kind=product&code=item0','content&kind=company&code=company','content&new=1','media','media&originals=1','media&hidden=1','settings','accounts','accounts&new=1','password','activity'];
const cache=new Map();
(async()=>{
const browser=await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
try{
const page=await browser.newPage();
const cdp=await page.context().newCDPSession(page);
await cdp.send('DOM.enable');await cdp.send('CSS.enable');
await page.route('**/*',route=>{
 const url=new URL(route.request().url());
 if(url.origin!==base)return route.abort();
 if(url.pathname==='/admin/'&&url.search){
   const query=url.search.slice(1);
   if(!cache.has(query))cache.set(query,execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input:JSON.stringify([query,'','owner']),encoding:'utf8'}));
   return route.fulfill({contentType:'text/html; charset=utf-8',body:cache.get(query)});
 }
 if(['image','media'].includes(route.request().resourceType)&& !process.env.FONT_SHOTS)return route.abort();
 return route.continue();
});
const stats={},problems=new Set();
for (const width of [375,1440]){
 await page.setViewportSize({width,height:900});
 const list=process.env.FONT_ROUTES?process.env.FONT_ROUTES.split(','):[...routes,'/admin/',...admin.map(q=>'/admin/?page='+q)];
 for(const route of list){
 const res=await page.goto(base+route,{waitUntil:'load'});
 if(!res.ok())problems.add(route+' '+res.status());
 if(process.env.FONT_PREVIEW)await page.addStyleTag({content:process.env.FONT_PREVIEW});
 const data=await page.evaluate(async()=>{
 await document.fonts.ready;
 const visible=e=>e.offsetWidth&&e.offsetHeight&&e.innerText?.trim();
 const nodes=[...document.querySelectorAll('h1,h2,h3,h4,p,button,label,a,small,summary,th,td,li,strong')].filter(visible);
 const issues=[];
 const kinds=new Set();
 for(const e of nodes){
 const s=getComputedStyle(e),size=parseFloat(s.fontSize),name=e.localName;
 if(!/Inter|Lora/.test(s.fontFamily)&&/[a-zA-ZÀ-ỹ]/.test(e.innerText))issues.push(name+' '+s.fontFamily);
 if(e.clientWidth>1 && e.scrollWidth>e.clientWidth+3 && s.overflowX==='hidden' && !e.querySelector('img,svg'))issues.push(name+' clipped '+e.className);
 if(size<12&&name==='p')issues.push('small p '+e.className);
 if(['h1','p'].includes(name))kinds.add(name+' '+s.fontFamily.split(',')[0]+' '+size.toFixed(1)+'/'+s.lineHeight);
 }
 if(document.documentElement.scrollWidth>innerWidth+1)issues.push('overflow');
 if(!nodes.length||[...document.fonts].some(f=>f.status==='error'))issues.push('missing fonts or empty');
 return {issues,kinds:[...kinds]};
 });
 for (const issue of data.issues)problems.add(route+' '+width+' '+issue);
 for (const kind of data.kinds)stats[kind]=(stats[kind]||0)+1;
 const {root}=await cdp.send('DOM.getDocument');
 for(const selector of ['h1','body']){
 const {nodeId}=await cdp.send('DOM.querySelector',{nodeId:root.nodeId,selector});
 if(nodeId){
 const {fonts}=await cdp.send('CSS.getPlatformFontsForNode',{nodeId});
 for(const font of fonts)if(font.glyphCount>4&&!font.isCustomFont)problems.add(route+' '+selector+' '+font.familyName);
 }}
 if(process.env.FONT_SHOTS)await page.screenshot({path:'tests/library-font-'+width+'-'+route.replace(/[^a-z0-9]+/gi,'-')+'.png'});
 }
 console.log(width,list.length,'pages');
}
console.log(stats,[...problems].slice(0,30),problems.size);
}finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
