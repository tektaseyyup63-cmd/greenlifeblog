export default async function run(page, ui) {
    await page.waitForTimeout(800);
    return await page.evaluate(() => {
        const h1 = document.querySelector('.mag-hero h1');
        const cs = getComputedStyle(h1);
        const hero = document.querySelector('.mag-hero');
        const hc = getComputedStyle(hero);
        const em = h1.querySelector('em');
        return {
            h1Color: cs.color,
            h1WebkitColor: cs.webkitTextFillColor,
            heredInput: hc.color,
            emColor: em ? getComputedStyle(em).color : null,
            h1Text: h1.textContent.trim().slice(0, 60),
            hasEm: !!em,
            bg: hc.backgroundImage.slice(0, 80) || hc.backgroundColor,
            shade: (() => { const s = document.querySelector('.mag-hero-shade'); return s ? getComputedStyle(s).backgroundImage.slice(0, 100) : null; })(),
            h1FontSize: cs.fontSize,
        };
    });
}