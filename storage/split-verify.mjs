export default async function run(page, ui) {
    await page.waitForTimeout(1200);
    const el = page.locator('.mag-hero-split');
    await el.screenshot({ path: 'storage/split-crop2.png' });
    await page.screenshot({ path: 'storage/hero-final.png' });
    const m = await page.evaluate(() => {
        const s = document.querySelector('.mag-hero-split');
        const r = s.getBoundingClientRect();
        const cookie = document.querySelector('.cookie-consent');
        const cr = cookie ? cookie.getBoundingClientRect() : null;
        const slogan = document.querySelector('.mag-hero-slogan');
        return {
            splitY: Math.round(r.y),
            splitBottom: Math.round(r.bottom),
            cookieY: cr ? Math.round(cr.y) : null,
            overlap: cr ? r.bottom > cr.y : false,
            sloganVisible: slogan ? getComputedStyle(slogan).display : null,
            sloganRect: slogan ? Math.round(slogan.getBoundingClientRect().width) : null,
        };
    });
    return m;
}