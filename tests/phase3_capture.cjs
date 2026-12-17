/* Render every mapped customer state at the two reference viewports. */
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
async function writeCapture(file,data){for(let attempt=0;;attempt++){try{fs.writeFileSync(file,data);return;}catch(error){if(attempt>=5)throw error;await new Promise(resolve=>setTimeout(resolve,200));}}}
(async()=>{
 const b=await require('./cdp.cjs')(),E=b.evaluate,output=process.env.HGP_CAPTURE_DIR||'tests/phase3',out=path.join(b.root,output),states=JSON.parse(fs.readFileSync(path.join(b.root,'docs/design21-states.json'))),results=[];
 const imageOut=process.env.HGP_CAPTURE_DIR?path.join(out,'states'):out;fs.mkdirSync(imageOut,{recursive:true});
 const brief={building:'office',scope:'each',service:'s1',areas:['area5','area2'],pieces:['piece4'],estimate:{area:85,material:'wood1',level:'complete',measures:[{code:'piece4',unit:'set',quantity:2}]}};
 const key=async(k,c,v)=>{await b.call('Input.dispatchKeyEvent',{type:'keyDown',key:k,code:c,windowsVirtualKeyCode:v});await b.call('Input.dispatchKeyEvent',{type:'keyUp',key:k,code:c,windowsVirtualKeyCode:v});};
 try {
  await b.load();await E(`sessionStorage.setItem('hgp.brief.v2',${JSON.stringify(JSON.stringify(brief))});localStorage.setItem('hgp.savedSamples.v1','["living","item11"]')`);
  // Read the handover's preview index directly without executing any backend.
  const preview=path.join(b.root,'handover/design-2.1/Hoang-Gia-Phat-Gui-Dev-2026-12-16/Hoang-Gia-Phat-Preview/index.html');
  await b.load('file:///'+preview.replaceAll('\\','/'));console.log('Reference preview index opened:',await E('document.title'));
  for(const [device,w,h] of [['desktop',1280,800],['mobile',390,844]]) {
   await b.viewport(w,h);
   for(const state of states) {
    const k=state.key;let route=state.sourceUrl.replace(/^\//,'').split(' → ')[0].replace(/\?.*$/,'');
    if(k==='404')route='404.html';
    if(k==='download')route='nhu-cau/tai';
    if(/^photo\d+$/.test(k))route=states.find(s=>s.key==='item'+k.slice(5)).sourceUrl.slice(1)+'/?photo=0';
    if(['projZoom','projNext','projA3','projB','projB2','projB3'].includes(k))route=states.find(s=>s.key===(k.startsWith('projB')?'project1':'project0')).sourceUrl.slice(1)+'/?photo='+({projZoom:0,projNext:1,projA3:2,projB:0,projB2:1,projB3:2}[k]);
    if(k==='result')route='tim-kiem/?q=go%20soi';
    if(k==='cost')route='du-toan/?result=1';
    if(['confirm','sent'].includes(k))route='tu-van/';
    if(route&&!route.endsWith('/')&&!route.includes('?')&&!route.endsWith('.html'))route+='/';
    await b.load('http://localhost:8080/'+route);
    if(['slide2','slide3'].includes(k)) {for(let i=0;i<(k==='slide2'?1:2);i++){await E("document.querySelector('[data-next]').click()");await b.delay(120);}await E("document.querySelector('#hero-image').decode()");}
    if(k==='menu') {await E(device==='mobile'?"document.querySelector('.menu-toggle').click();document.querySelector('#more-trigger-mobile').click()":"document.querySelector('#more-trigger-desktop').click()");await b.delay(240);}
    if(['confirm','sent'].includes(k)){
     await E("document.querySelector('#contact-name').value='Bản kiểm thử giao diện';document.querySelector('#contact-phone').value='0900000000';document.querySelector('#contact-message').value='Nội dung kiểm thử frontend, không phải yêu cầu khách hàng.';document.querySelector('#contact-form').requestSubmit()");
     if(k==='sent')await E("document.querySelector('[name=consent]').checked=true;document.querySelector('#contact-form').requestSubmit()");
    }
    await b.delay(70);await E('scrollTo({top:0,behavior:"instant"})');
    const check=await E(`(()=>{const k=${JSON.stringify(k)};return {heading:!!document.querySelector('h1')?.textContent.trim(),overflow:document.documentElement.scrollWidth>innerWidth,broken:[...document.images].filter(i=>i.getClientRects().length&&i.hasAttribute('src')&&!i.naturalWidth).length,menu:k!=='menu'||!!document.querySelector('[data-more-menu].is-open'),viewer:!/^photo\\d+$/.test(k)&&!k.startsWith('projZ')&&!k.startsWith('projN')&&!k.startsWith('projA')&&!/^projB/.test(k)||document.querySelector('#photo-viewer').open,confirm:k!=='confirm'||!document.querySelector('[data-contact-confirm]').hidden,sent:k!=='sent'||!document.querySelector('[data-contact-prepared]').hidden,cost:k!=='cost'||!document.querySelector('#estimate-result').hidden,slide:k!=='slide2'&&k!=='slide3'||document.querySelector('#slide-count').textContent.startsWith(k==='slide2'?'02':'03')}})()`);
    assert.ok(check.heading&&!check.overflow&&!check.broken&&check.menu&&check.viewer&&check.confirm&&check.sent&&check.cost&&check.slide,JSON.stringify({device,k,...check}));
    const screenshot=await b.call('Page.captureScreenshot',{format:'jpeg',quality:84});const file=`${device}-${k}.jpg`;await writeCapture(path.join(imageOut,file),Buffer.from(screenshot.data,'base64'));
    results.push({state:k,device,width:w,height:h,url:await E('location.pathname+location.search'),checks:check,screenshot:output+(process.env.HGP_CAPTURE_DIR?'/states':'')+'/'+file,status:'Verified'});
   }
   console.log(device+': '+states.length+' mapped states captured and checked');
  }
  assert.equal(b.errors.filter(e=>!e.includes('file:')).length,0,JSON.stringify(b.errors));
 } finally {fs.writeFileSync(path.join(out,'coverage-results.json'),JSON.stringify({results,errors:b.errors},null,2));await b.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
