const {spawn}=require('node:child_process');
const fs=require('node:fs');
const path=require('node:path');
module.exports=async function launch(){
 const root=path.resolve(__dirname,'..');
 const proc=spawn('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',['--headless','--disable-gpu','--hide-scrollbars','--no-first-run','--remote-debugging-port=9223',`--user-data-dir=${path.join(root,'.browser-check')}`],{stdio:'ignore'});
 let tabs;for(let i=0;i<50;i++){try{tabs=await(await fetch('http://127.0.0.1:9223/json')).json();break;}catch{await new Promise(r=>setTimeout(r,150));}}
 if(!tabs)throw Error('Chrome did not start');
 const ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.onopen=r);
 let id=0;const pending=new Map(),errors=[];
 ws.onmessage=e=>{const m=JSON.parse(e.data);if(m.id){pending.get(m.id)?.(m);pending.delete(m.id);}else if(m.method==='Network.responseReceived'&&m.params.response.status>=400)errors.push('HTTP '+m.params.response.status+' '+m.params.response.url);else if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.exception?.description||m.params.exceptionDetails.text);else if(m.method==='Log.entryAdded'&&m.params.entry.level==='error'&&m.params.entry.source==='javascript')errors.push(m.params.entry.text);};
 const call=(method,params={})=>new Promise((resolve,reject)=>{const n=++id;pending.set(n,m=>m.error?reject(Error(JSON.stringify(m.error))):resolve(m.result));ws.send(JSON.stringify({id:n,method,params}));});
 const evaluate=async expression=>{const r=await call('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true,userGesture:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;};
 await call('Network.enable');await call('Network.setCacheDisabled',{cacheDisabled:true});await call('Runtime.enable');await call('Page.enable');await call('Page.addScriptToEvaluateOnNewDocument',{source:"window.__hgpCLS=0;try{new PerformanceObserver(list=>{for(const e of list.getEntries())if(!e.hadRecentInput)window.__hgpCLS+=e.value}).observe({type:'layout-shift',buffered:true})}catch{}"});await call('Log.enable');
 const delay=ms=>new Promise(r=>setTimeout(r,ms));
 const load=async(url='http://localhost:8080/')=>{await call('Page.navigate',{url});await delay(300);await evaluate('Promise.race([Promise.all([document.fonts.ready,...[...document.images].map(i=>{i.loading="eager";return i.decode().catch(()=>{})})]),new Promise(resolve=>setTimeout(resolve,5000))])');
  // Responsive srcset changes can abort decode while the replacement is still loading.
  // Await actual completion; genuine failed images remain detectable by naturalWidth.
  await evaluate('(async()=>{const deadline=Date.now()+10000;for(;;){const images=[...document.images].filter(i=>i.hasAttribute("src")&&i.getClientRects().length);images.forEach(i=>i.loading="eager");if(images.every(i=>i.complete))return;if(Date.now()>deadline)throw Error("Visible image loading timed out");await new Promise(r=>setTimeout(r,50));}})()');
 };
 const viewport=async(width,height=950,scale=1)=>call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:scale,mobile:false});
 const shot=async(name,width)=>{await evaluate('scrollTo({top:0,behavior:"instant"})');const m=await call('Page.getLayoutMetrics');const s=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip:{x:0,y:0,width,height:m.cssContentSize.height,scale:1}});fs.writeFileSync(path.join(root,'tests/refinement',name),Buffer.from(s.data,'base64'));};
 return {root,call,evaluate,load,viewport,shot,delay,errors,close:async()=>{try{await call('Browser.close');}finally{ws.close();proc.kill();}}};
};
