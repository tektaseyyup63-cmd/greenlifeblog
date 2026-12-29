export default async function run(page, ui) {
    await page.waitForTimeout(1000);
    return await page.evaluate(() => {
        const s = document.querySelector('.mag-hero-split').getBoundingClientRect();
        const c = document.querySelector('.cookie-consent').getBoundingClientRect();
        return { splitTop: Math.round(s.top), splitBottom: Math.round(s.bottom), splitH: Math.round(s.height), cookieTop: Math.round(c.top), overlapPx: Math.round(s.bottom - c.top) };
    });
}