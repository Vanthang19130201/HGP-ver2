const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH = require('node:path').resolve('.browser-check/webkit');
const {chromium,webkit} = require('../.browser-check/qa/node_modules/playwright');
const base = 'http://127.0.0.1:8182/admin/';
(async () => {
  for (const engine of [chromium,webkit]) {
  const browser = await engine.launch(engine === chromium ? {executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'} : {});
  try {
    const page = await browser.newPage({viewport:{width:390,height:844},hasTouch:true});
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));
    await page.route(base+'?*', route => {
      const req = route.request();
      assert.equal(req.method(),'GET');
      const input = JSON.stringify([new URL(req.url()).search.slice(1),'','editor']);
      let body = execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input,encoding:'utf8'});
      assert.ok(body.startsWith('<!doctype html>'));
      // Two synthetic gallery rows, independent of the local upload library.
      body = body.replace('<form method="post" class="editor">', '$&<fieldset data-gallery id="fixture"><legend>QA</legend>' +
        [11,12].map(id => '<div class="choice"><label><input type="checkbox" name="gallery[]" value="'+id+'" checked>QA '+id+'</label></div>').join('') + '</fieldset>');
      body = body.replace('Không đính kèm</option>', 'Không đính kèm</option><option value="90123">QA</option>');
      return route.fulfill({body,contentType:'text/html; charset=utf-8'});
    });
    await page.goto(base+'?page=content&kind=article&new=1');
    page.setDefaultTimeout(5000);
    const click = name => page.getByRole('button',{name,exact:true}).first().click();
    await page.fill('[name=title]','QA');
    await page.locator('#fixture .choice').first().getByText('↓ Xuống').click();
    assert.deepEqual(await page.evaluate(() => new FormData(document.querySelector('form.editor')).getAll('gallery[]')),['12','11']);
    await page.fill('[name=body]','Một\n**Đậm** <img>\nHai\n*Chữ*');
    await click('Soạn từng mục');
    await page.locator('.ed-section select').first().selectOption('90123');
    await page.locator('.ed-section').first().getByText('↓ Xuống').click();
    await click('Xem trước bài viết');
    assert.equal(await page.textContent('.ed-preview strong'),'Đậm');
    assert.equal(await page.locator('.ed-preview img').count(),0);
    await page.keyboard.press('Escape');
    await click('Sửa theo dòng');
    assert.deepEqual(await page.evaluate(() => new FormData(document.querySelector('form.editor')).getAll('ed_media[]')),['','90123']);
    await click('Soạn từng mục');
    await page.selectOption('[name=original_cover]','ban-tra');
    assert.ok((await page.getAttribute('[data-original]','src')).endsWith('/ban-tra.webp'));
    await page.evaluate(() => document.querySelector('form.editor').addEventListener('submit', e => {
      e.preventDefault();
      window.fixtureBody = new FormData(e.target).get('body');
    }));
    await click('Lưu thay đổi');
    assert.equal(await page.evaluate(() => window.fixtureBody),'Hai\n*Chữ*\nMột\n**Đậm** <img>');
    for (const kind of ['project','product','service']) {
      await page.goto(base+'?page=content&kind='+kind+'&new=1');
      assert.ok(await page.locator('.ed-links').isVisible());
      await page.fill('[name=title]','QA <script>');
      await page.fill('[name=body]','Nội dung thử');
      await page.selectOption('[name=original_cover]','ban-tra');
      if (kind === 'service') {
        await page.fill('[name=ed_process]','Lên ý tưởng\nThi công');
        await page.fill('[name=ed_faq]','Hỏi | Trả lời');
      }
      if (kind === 'project') await page.selectOption('[name=ed_before]','bep-dao');
      if (kind === 'product') await page.fill('[name=ed_sku]','QA-001');
      await click('Xem trước nội dung');
      assert.equal(await page.textContent('.ed-preview h2'),'QA <script>');
      assert.equal(await page.locator('.ed-preview script').count(),0);
      assert.equal(await page.locator('.ed-preview img').count(),kind==='project'?2:1);
      if (kind === 'service') {
        assert.equal(await page.textContent('.ed-preview summary'),'Hỏi');
        assert.equal(await page.locator('.ed-preview ol li').count(),2);
      }
      if (kind === 'product') assert.ok((await page.textContent('.ed-preview')).includes('QA-001'));
      await page.locator('.ed-dialog button').tap();
      assert.ok(await page.locator('.ed-dialog').isHidden());
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth+1),kind);
    }
    assert.deepEqual(errors,[]);
    console.log(engine.name()+' mobile editor fixture OK');
  } finally {await browser.close();}
  }
})().catch(e=>{console.error(e); process.exitCode=1;});
