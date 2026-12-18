const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit,firefox}=require('../.browser-check/qa/node_modules/playwright');
const out=process.env.HGP_QA_DIR||'tests/final-refinement',checks=[],errors=[];
(async()=>{try{for(const engine of ['Chrome','WebKit','Firefox']){
 const browser=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):engine==='WebKit'?webkit.launch():firefox.launch());
 try{
  const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'}),p=await context.newPage(),writes=[];
  p.on('pageerror',e=>errors.push({engine,error:e.message}));context.on('request',r=>{if(!['GET','HEAD'].includes(r.method()))writes.push(r.method())});
  const ok=(name,value)=>{assert.ok(value,engine+': '+name);checks.push({engine,name,passed:true});console.log(engine+': '+name)};
  const go=async route=>{await p.goto('http://localhost:8080/'+route);await p.evaluate(()=>document.fonts.ready)};
  for(const building of ['house','town','flat','office','other']){
   await go('nhu-cau/?sample=item0');
   await p.locator('[name=building][value='+building+']').check();await p.locator('[name=scope][value=each]').check();await p.locator('[name=service][value=s1]').check();
   await p.locator('#scope-form button.primary').click();await p.waitForURL('**/nhu-cau/hang-muc/');
   await p.locator('[name=areas][value=area5]').check();await p.locator('#brief-note').fill('Synthetic private need');
   await p.locator('#plan-form button.primary').click();await p.waitForURL('**/nhu-cau/tom-tat/');
   ok('building and selections survive step '+building,await p.evaluate(b=>{const s=JSON.parse(sessionStorage.getItem('hgp.brief.v2'));return s.building===b&&s.areas.includes('area5')},building));
  }
  await go('du-toan/');await p.locator('#material').selectOption('wood0');
  for(const value of ['-1','0','100001','1.23']){
   await p.locator('#area').fill(value);await p.locator('#estimate-form button.primary').click();
   ok('invalid area rejected: '+value,await p.locator('#area').evaluate(n=>n===document.activeElement&&n.getAttribute('aria-invalid')==='true'));
  }
  await p.locator('#area').fill('');await p.locator('#estimate-form button.primary').click();ok('empty dimensions rejected',await p.locator('#estimate-result').isHidden());
  const amount=p.locator('[data-measure] input').first(),unit=p.locator('[data-measure] select').first();
  await amount.fill('0');await p.locator('#estimate-form button.primary').click();ok('zero quantity rejected',await amount.getAttribute('aria-invalid')==='true');
  await amount.fill('12.5');await unit.selectOption({index:1});await p.locator('#estimate-form button.primary').click();
  ok('quantity-only estimate has truthful result',await p.locator('#estimate-result').isVisible()&&(await p.locator('[data-estimate-summary]').textContent()).includes('12.5'));
  await p.locator('[data-edit-estimate]').click();ok('editing estimate retains decimal quantity',await amount.inputValue()==='12.5');
  await go('nhu-cau/tai/');const pending=p.waitForEvent('download');await p.locator('[data-download]').click();const download=await pending;
  const content=fs.readFileSync(await download.path(),'utf8');ok('real UTF-8 download retains office alternative and no submission claim',content.includes('Công trình khác')&&content.includes('chưa gửi tới Hoàng Gia Phát'));
  await go('tu-van/?context=item0');await p.locator('[data-contact-next]').click();ok('empty contact focuses first inline error',await p.locator('#contact-name').getAttribute('aria-invalid')==='true');
  await p.locator('#contact-name').fill('QA Synthetic');await p.locator('#contact-phone').fill('12345');await p.locator('#contact-message').fill('Synthetic private message');await p.locator('[data-contact-next]').click();
  ok('malformed phone rejected',await p.locator('#contact-phone').getAttribute('aria-invalid')==='true');await p.locator('#contact-phone').fill('0900000000');await p.locator('[data-contact-next]').click();
  await p.locator('[data-contact-next]').click();ok('explicit consent required',await p.locator('[name=consent]').getAttribute('aria-invalid')==='true');await p.locator('[name=consent]').check();await p.locator('[data-contact-next]').click();
  await p.evaluate(()=>Object.defineProperty(navigator,'clipboard',{configurable:true,value:{writeText:async value=>{window.__copied=value}}}));await p.locator('[data-copy-contact]').click();
  ok('copy prepares actual contact text with sample context',await p.evaluate(()=>window.__copied.includes('0900000000')&&window.__copied.includes('Tủ trang trí')));
  ok('private fields never enter URL or storage',await p.evaluate(()=>!/(0900000000|Synthetic)/.test(location.href+JSON.stringify({...localStorage,...sessionStorage}))));
  ok('forms make no network writes',writes.length===0);
  await go('mau-noi-that/');const sibling=await context.newPage();await sibling.goto('http://localhost:8080/da-luu/');
  const save=p.locator('[data-save=living]').first();await save.click();await sibling.waitForFunction(()=>document.querySelector('[data-save=living]').getAttribute('aria-pressed')==='true');
  ok('save synchronizes to another tab',await sibling.locator('.editorial-card:visible').count()===1);await save.click();await sibling.waitForFunction(()=>!document.querySelector('.editorial-card:not([hidden])'));ok('remove synchronizes to another tab',true);await sibling.close();
  await go('');let release,started;const gate=new Promise(r=>release=r),requested=new Promise(r=>started=r);
  await p.route('**/mau-noi-that/',async route=>{started();await gate;await route.continue()});
  await p.locator('#hero a[href="mau-noi-that/"]').click();await requested;await p.locator('.site-header .brand').click();release();await p.waitForLoadState('networkidle');
  ok('return home cancels stale delayed navigation',new URL(p.url()).pathname==='/'&&await p.locator('body').getAttribute('data-page')==='home');await p.unroute('**/mau-noi-that/');
  await p.evaluate(()=>{window.HGP.mount();window.HGP.mount()});await p.locator('[data-next]').click();await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='02 / 03');ok('repeated mounting registers carousel once',true);
  await go('tu-van/');await p.locator('#contact-name').fill('QA Synthetic');
  await p.route('**/mau-noi-that/',route=>route.abort());await p.locator('.menu-toggle').click();await p.locator('#mobile-drawer .drawer-category>a[href="mau-noi-that/"]').click();
  await p.locator('#navigation-error[open]').waitFor();ok('failed navigation keeps current page and private draft',await p.locator('#contact-name').inputValue()==='QA Synthetic'&&new URL(p.url()).pathname==='/tu-van/');
  await p.locator('[data-navigation-stay]').click();await p.waitForFunction(()=>!document.body.classList.contains('scroll-locked')&&document.activeElement===document.querySelector('.menu-toggle'),null,{timeout:5000});ok('failure dialog closes with usable focus',await p.evaluate(()=>!document.body.classList.contains('scroll-locked')&&document.activeElement!==document.body));
  await p.locator('.menu-toggle').click();await p.locator('#mobile-drawer .drawer-category>a[href="mau-noi-that/"]').click();await p.locator('#navigation-error[open]').waitFor();
  await p.unroute('**/mau-noi-that/');await p.locator('[data-navigation-retry]').click();await p.waitForURL('**/mau-noi-that/');ok('retry succeeds after network recovers',await p.locator('body').getAttribute('data-page')==='catalog');
 }finally{await browser.close()}
}assert.deepEqual(errors,[]);}finally{fs.mkdirSync(out,{recursive:true});fs.writeFileSync(path.join(out,'journey-results.json'),JSON.stringify({checks,errors,limits:'Clipboard permission is stubbed for content verification; native OS clipboard, keyboards and physical iOS are not established.'},null,2))}})().catch(e=>{console.error(e);process.exitCode=1});
