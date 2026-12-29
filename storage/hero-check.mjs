export default async function run(page, ui) {
    // Hero görselinin yüklenmesini bekle
    await page.waitForFunction(() => {
        const img = document.querySelector('img.mag-hero-photo');
        return img && img.complete && img.naturalWidth > 0;
    }, { timeout: 45000 }).catch(() => {});

    const info = await page.evaluate(() => {
        const img = document.querySelector('img.mag-hero-photo');
        const hero = document.querySelector('.mag-hero');
        const copy = document.querySelector('.mag-hero-copy');
        const story = document.querySelector('.mag-hero-story');
        const h1 = document.querySelector('.mag-hero h1');
        const r = (el) => el ? el.getBoundingClientRect() : null;
        const heroR = r(hero),
            copyR = r(copy),
            storyR = r(story),
            h1R = r(h1);
        return {
            viewport: { w: window.innerWidth, h: window.innerHeight },
            imgLoaded: img ? img.complete : false,
            imgNatural: img ? `${img.naturalWidth}x${img.naturalHeight}` : null,
            imgCurrentSrc: img ? img.currentSrc.slice(0, 100) : null,
            heroRect: heroR ? { top: heroR.top, height: heroR.height, width: heroR.width } : null,
            copyRect: copyR ? { x: copyR.x, y: copyR.y, w: copyR.width, h: copyR.height } : null,
            storyRect: storyR ? { x: storyR.x, y: storyR.y, w: storyR.width, h: storyR.height } : null,
            h1Rect: h1R ? { x: h1R.x, y: h1R.y, w: h1R.width, h: h1R.height } : null,
            h1FontSize: h1 ? getComputedStyle(h1).fontSize : null,
            h1Text: h1 ? h1.textContent.trim() : null,
            scrollCueVisible: !!document.querySelector('.mag-scroll-cue'),
            heroHeightRatio: heroR ? +(heroR.height / window.innerHeight).toFixed(2) : null,
        };
    });
    return info;
}