// Exercise the disabled components in a private browser response, never in site/.
const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const assert=require('node:assert/strict'),fs=require('node:fs'),{execFileSync}=require('node:child_process');
const demo=execFileSync('python',['-c',[
 "import sys;sys.path.insert(0,'scripts')",
 "from home_evidence import comparison,reviews",
 "g=dict(enabled=True,verified=True,project='QA',sourceCredit='QA',before='assets/images/design21/source-house-3.webp')",
 "assert not comparison(g) and not reviews(dict(enabled=True,items=[]))",
 "assert not comparison(dict(g,verified=False,after='assets/images/design21/source-house-4.webp'))",
 "print(comparison(dict(g,after='assets/images/design21/source-house-4.webp')))",
 "print(reviews(dict(enabled=True,items=[dict(g,quote=str(i)) for i in range(2)])))"
].join('\n')],{encoding:'utf8',env:{...process.env,PYTHONUTF8:'1'}});
const html=fs.readFileSync('site/index.html','utf8')
 .replace('</main>',demo+'</main>');
(async()=>{
 const b=await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
 try{
 const p=await b.newPage({viewport:{width:1280,height:820}});p.setDefaultTimeout(4000);
 const errors=[];p.on('pageerror',e=>errors.push(e.message));
 await p.route('http://localhost:8080/',r=>r.fulfill({contentType:'text/html',body:html}));
 // No video asset is supplied. Stub media calls only, keep native dialog and range.
 await p.addInitScript(()=>{
  const proto=HTMLMediaElement.prototype;
  Object.defineProperty(proto,'src',{set(value){this.dataset.testSrc=value}});
  Object.defineProperty(proto,'paused',{get(){return !this.dataset.playing}});
  proto.play=async function(){this.dataset.playing='1';this.dispatchEvent(new Event('play'))};
  proto.pause=function(){if(!this.paused){delete this.dataset.playing;this.dispatchEvent(new Event('pause'))}};
 });
 const stage=p.locator('[data-selected=true] .film-stage'),watch=p.locator('.film-actions:visible [data-watch]'),modal=p.locator('.film-dialog');
 await p.goto('http://localhost:8080/');
 assert.equal(await stage.locator('video').count(),0);
 const center=()=>stage.evaluate(n=>n.scrollIntoView({behavior:'instant',block:'center'}));
 await center();await stage.locator('video[data-playing]').waitFor();
 for(const action of ['escape','outside','close']){
  await watch.click();assert(await modal.isVisible());assert(await p.evaluate(()=>document.body.classList.contains('scroll-locked')));
  assert.equal(await p.locator('video[data-playing]').count(),1);
  if(action==='escape')await p.keyboard.press('Escape');
  if(action==='outside')await p.mouse.click(3,3);
  if(action==='close')await modal.locator('button').click();
  await p.waitForFunction(()=>document.activeElement.matches('.film-actions [data-watch]')&&!document.body.classList.contains('scroll-locked'));
  await stage.locator('video[data-playing]').waitFor();
 }
 await stage.locator('video').evaluate(v=>v.pause());await p.evaluate(()=>scrollTo({top:0,behavior:'instant'}));await p.waitForTimeout(180);await center();await p.waitForTimeout(200);
 assert.equal(await stage.locator('video[data-playing]').count(),0);
 const range=p.locator('.compare-stage input');await range.focus();await p.keyboard.press('ArrowRight');
 assert.equal(await range.inputValue(),'51');
 await range.evaluate(n=>n.scrollIntoView({block:'center',behavior:'instant'}));
 const box=await range.boundingBox();await p.mouse.move(box.x+box.width*.5,box.y+100);await p.mouse.down();await p.mouse.move(box.x+box.width*.75,box.y+100,{steps:12});await p.mouse.up();
 assert(Number(await range.inputValue())>70);
 await p.locator('[data-quote="1"]').click();assert.equal(await p.locator('.client-voices figure:visible blockquote').textContent(),'1');
 await p.emulateMedia({reducedMotion:'reduce'});await p.reload();await center();await stage.locator('video').waitFor();
 assert.equal(await stage.locator('video[data-playing]').count(),0);
 assert.deepEqual(errors,[]);console.log('PASS isolated dialog, focus, media state (stubbed), range and review navigation');
 }finally{await b.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
