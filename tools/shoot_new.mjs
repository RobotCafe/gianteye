// Screenshot the new WordPress site for comparison with reference/screenshots.
import { chromium } from 'playwright';
const BASE = process.env.SITE || 'https://olivedrab-yak-488417.hostingersite.com';
const PAGES = ['/', '/portfolio-collections/installations/', '/portfolio-collections/public-light-sculptures/geode/',
  '/portfolio-collections/digital-art/vj-work/', '/about/', '/cv/', '/blog/', '/post/warm-wedge/', '/post/hornby-island-herring-fest/'];
const browser = await chromium.launch();
for (const [name, vp] of [['desktop', { width: 1440, height: 900 }], ['mobile', { width: 390, height: 844 }]]) {
  const ctx = await browser.newContext({ viewport: vp, deviceScaleFactor: 1 });
  for (const p of PAGES) {
    const page = await ctx.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(String(e)));
    page.on('response', r => { if (r.status() >= 400) errors.push(r.status() + ' ' + r.url()); });
    await page.goto(BASE + p, { waitUntil: 'load', timeout: 60000 });
    await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 700) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 150)); } window.scrollTo(0, 0); });
    await page.waitForTimeout(1500);
    const f = `reference/new/${name}_${(p.replace(/\//g, '_').replace(/^_|_$/g, '') || 'home')}.png`;
    await page.screenshot({ path: f, fullPage: true });
    const info = await page.evaluate(() => ({ h: document.body.scrollHeight, imgs: document.images.length, broken: [...document.images].filter(i => i.complete && i.naturalWidth === 0).length, iframes: document.querySelectorAll('iframe').length, video: !!document.querySelector('video') }));
    console.log(name, p, JSON.stringify(info), errors.length ? 'ERRORS: ' + errors.slice(0, 4).join(' | ') : '');
    await page.close();
  }
  await ctx.close();
}
await browser.close();
