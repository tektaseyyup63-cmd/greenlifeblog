export default async function run(page, ui) {
    await page.waitForTimeout(800);
    const el = page.locator('.mag-hero-split');
    await el.screenshot({ path: 'storage/split-crop.png' });
    const info = await el.evaluate((node) => {
        const s = node.querySelector('.mag-hero-slogan');
        const cs = getComputedStyle(s);
        const range = document.createRange();
        const p = node.querySelector('.mag-slogan-text');
        range.selectNodeContents(p);
        const rects = [...range.getClientRects()].map(r => ({ x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height) }));
        return { textRects: rects, sloganColor: getComputedStyle(p).color, sloganBg: getComputedStyle(node).backgroundColor, nodeW: node.getBoundingClientRect().width };
    });
    return info;
}