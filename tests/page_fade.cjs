const assert = require('node:assert/strict');
const path = require('node:path');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.resolve('.browser-check/webkit');
const { chromium, webkit, firefox } = require('../.browser-check/qa/node_modules/playwright');

(async () => {
  for (const engine of [chromium, webkit, firefox]) {
    const browser = await engine.launch(engine === chromium ? { channel: 'chrome' } : {});
    try {
      for (const width of [390, 1366]) {
        const page = await browser.newPage({ viewport: { width, height: 844 }, reducedMotion: 'no-preference' });
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        await page.goto('http://localhost:8080/mau-noi-that/');
        await page.evaluate(() => {
          window.headerBefore = document.querySelector('.site-header');
          window.fades = [];
          const animate = Element.prototype.animate;
          Element.prototype.animate = function (...args) {
            const animation = animate.apply(this, args);
            if (this.matches('main')) window.fades.push(animation.effect.getTiming().duration);
            return animation;
          };
        });
        await page.locator('.card-image').first().click();
        await page.waitForFunction(() => document.body.dataset.page === 'product');
        assert.deepEqual(await page.evaluate(() => window.fades), [210]);
        assert(await page.evaluate(() => window.headerBefore === document.querySelector('.site-header')));
        await page.goBack();
        await page.waitForSelector('.card-image');
        assert.deepEqual(await page.evaluate(() => window.fades), [210, 210]);
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goForward();
        await page.waitForFunction(() => document.body.dataset.page === 'product');
        assert.deepEqual(await page.evaluate(() => window.fades), [210, 210]);
        assert.equal(await page.locator('main').evaluate(el => getComputedStyle(el).opacity), '1');
        assert.deepEqual(errors, []);
        console.log(engine.name(), width, 'fade, header, Back, reduced motion and Forward OK');
        await page.close();
      }
    } finally { await browser.close(); }
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
