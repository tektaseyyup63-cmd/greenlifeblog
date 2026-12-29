export default async function run(page, ui) {
    await page.waitForTimeout(1500);
    const data = await page.evaluate(() => {
        const q = (s) => document.querySelector(s);
        const t = (el) => el ? el.textContent.trim().slice(0, 60) : null;
        const box = q('.mag-hero-split');
        const slogan = q('.mag-hero-slogan');
        const story = q('.mag-hero-story');
        const cs = slogan ? getComputedStyle(slogan) : null;
        const br = box ? box.getBoundingClientRect() : null;
        const sr = slogan ? slogan.getBoundingClientRect() : null;
        const cr = q('.cookie-consent') ? q('.cookie-consent').getBoundingClientRect() : null;
        return {
            splitExists: !!box,
            splitRect: br ? { x: br.x, y: br.y, w: br.width, h: br.height } : null,
            splitDisplay: box ? getComputedStyle(box).display : null,
            splitCols: box ? getComputedStyle(box).gridTemplateColumns : null,
            sloganExists: !!slogan,
            sloganText: t(slogan),
            sloganDisplay: cs ? cs.display : null,
            sloganRect: sr ? { x: sr.x, y: sr.y, w: sr.width, h: sr.height } : null,
            sloganFont: cs ? cs.fontSize : null,
            storyExists: !!story,
            storyText: t(story),
            cookieHiddenAttr: q('.cookie-consent') ? q('.cookie-consent').hidden : null,
            cookieDisplay: q('.cookie-consent') ? getComputedStyle(q('.cookie-consent')).display : null,
            cookieRect: cr ? { y: cr.y, h: cr.height } : null,
            heroImgOpacity: q('.mag-hero-photo') ? getComputedStyle(q('.mag-hero-photo')).opacity : null,
            heroImgClass: q('.mag-hero-photo') ? q('.mag-hero-photo').className : null,
            imgFailCount: document.querySelectorAll('img.image-unavailable').length,
            imgTotal: document.querySelectorAll('img').length,
        };
    });
    return data;
}