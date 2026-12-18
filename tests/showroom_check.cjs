const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const assert=require('node:assert/strict'),fs=require('node:fs');
const out='tests/showroom/',config=require('../site/assets/data/homepage.json');
fs.mkdirSync(out,{recursive:true});
(async()=>{
  const browser=await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
  const errors=[];
  try{
    for(const [width,height] of [[1280,720],[1366,768],[1440,900],[1536,864],[1920,1080],[390,844],[768,1024],[1121,800]]){
      const p=await browser.newPage({viewport:{width,height},hasTouch:width<1121});
      p.setDefaultTimeout(4500);
      p.on('response',r=>{if(r.status()>=400)errors.push(r.url())});
      p.on('console',m=>{if(m.type()==='error')errors.push(m.text())});
      p.on('pageerror',e=>errors.push(e.message));
      const el=s=>p.locator(s),shot=id=>p.screenshot({path:out+id+'-'+width+'.jpg',quality:85});
      const center=n=>n.evaluate(node=>node.scrollIntoView({block:'center',behavior:'instant'}));
      await p.goto('http://localhost:8080/');await p.evaluate(()=>document.fonts.ready);
      assert(await p.evaluate(()=>document.documentElement.scrollWidth===document.documentElement.clientWidth));
      assert(await el('[href^="tel:"]').count()&&await el('[href*="zalo.me"]').count());
      if(width>1120){
        assert(await p.evaluate(()=>{const rect=s=>document.querySelector(s).getBoundingClientRect();return rect('.brand').right<rect('#navigation').left&&rect('#navigation').right<rect('.header-tools').left}));
        for(const id of ['catalog','services']){
          const menu=el('#mega-'+id);
          await el('#mega-trigger-'+id).hover();await menu.waitFor();
          for(const a of await menu.locator('[data-mega-preview]').all()){
            await a.hover();assert(await a.evaluate(n=>n.matches('.is-preview')));
            assert.equal(await menu.locator('.is-preview').count(),1);
            await menu.locator('figure img').first().evaluate(n=>n.decode());
          }
          await menu.locator('figure').hover();await p.waitForTimeout(330);
          const r=await menu.boundingBox();assert(r&&r.y+r.height<=height);
          assert.equal(await menu.locator('figure img').count(),1);
          await p.keyboard.press('Escape');assert(await menu.isHidden());
        }
        await p.mouse.move(0,600);
        for(const view of config.scenes){
          const tab=el('[data-room-view="'+view.id+'"]');
          await center(tab);await tab.click();
          assert.equal(await el('.hotspot-popover:visible').count(),0);
          const scene=el('[data-scene="'+view.id+'"]');
          await center(scene);await scene.locator('img').first().evaluate(n=>n.decode());await p.waitForTimeout(350);
          if(width===1440)await scene.screenshot({path:out+view.id+'.jpg'});
          const bounds=await scene.boundingBox();
          for(const point of view.hotspots){
            const hs=el('[data-hotspot="'+view.id+'-'+point.id+'"]');
            const b=await hs.boundingBox();
            assert(b.x>bounds.x&&b.y>bounds.y&&b.x+b.width<bounds.x+bounds.width&&b.y+b.height<bounds.y+bounds.height);
            await hs.hover();assert(await hs.locator('small').isVisible());
            await hs.click();const pop=el('.hotspot-popover:visible');await pop.waitFor();
            assert.equal(await pop.count(),1);
            const r=await pop.boundingBox();
            assert(r.x>=0&&r.x+r.width<=width&&r.y>=74&&r.y+r.height<=height+1,JSON.stringify({width,point,r}));
            const detail=await pop.locator('a').first().getAttribute('href');
            assert(detail.startsWith('mau-noi-that/')&&fs.existsSync('site/'+detail+'index.html'));
            assert.equal(await pop.locator('a.primary').getAttribute('href'),'tu-van/?context='+point.sample);
            await pop.locator('img').evaluate(n=>n.decode());
            if(width===1440&&point.id==='tv-wall')await shot('tv');
            if(point!==view.hotspots.at(-1))await p.keyboard.press('Escape');
          }
        }
        await p.mouse.click(2,200);assert.equal(await el('.hotspot-popover:visible').count(),0);
        assert(await el('.site-header.scrolled').isVisible());
        await el('[data-room-view=kitchen]').click();await el('[data-room-view=living-room]').click();
        await el('[data-scene=living-room]').waitFor();
      }else{
        assert(await el('.scene-picker').isHidden());
        assert.equal(await el('[data-hotspot]').count(),3);
        await center(el('.hotspot-scene'));await el('[data-hotspot]').first().tap();
        assert(await el('.hotspot-popover:visible').count());await p.keyboard.press('Escape');
      }
      await center(el('#chat-lieu .wrap'));
      for(const {code} of config.materials){
        await el('[data-material='+code+']').click();
        const panel=el('.material-panel:visible');
        assert.equal(await panel.locator('a').getAttribute('href'),'mau-noi-that/?wood='+code);
        await panel.locator('img').evaluate(n=>n.decode());
      }
      await p.waitForTimeout(350);await shot('materials');
      if(width>1120){
        await el('.header-tools .consult').click();await p.waitForURL(/tu-van/);
        await p.goBack();await el('[data-room-view=kitchen]').click();
        await el('[data-hotspot=kitchen-island]').click();await el('.hotspot-popover:visible a.primary').click();
        await p.waitForURL(/tu-van\/\?context=item1/);
      }
      await p.close();assert.deepEqual(errors,[]);console.log('PASS',width,height);
    }
  }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
