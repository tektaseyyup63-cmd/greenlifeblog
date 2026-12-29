export default async function run(page, ui) {
    // 1) Desktop
    const desktop = await page.evaluate(() => {
        const img = document.querySelector('.mag-hero-photo');
        const shade = document.querySelector('.mag-hero-shade');
        const h1 = document.querySelector('.mag-hero h1');
        const copy = document.querySelector('.mag-hero-copy');
        const hero = document.querySelector('.mag-hero');
        const story = document.querySelector('.mag-hero-story');
        const src = img && img.currentSrc ? img.currentSrc.slice(0, 80) : null;
        return {
            imgSrc: src,
            imgPos: img ? getComputedStyle(img).objectPosition : null,
            shadeBg: shade ? getComputedStyle(shade).backgroundImage.slice(0, 120) : null,
            h1Color: h1 ? getComputedStyle(h1).color : null,
            h1Shadow: h1 ? getComputedStyle(h1).textShadow : null,
            h1Font: h1 ? getComputedStyle(h1).fontFamily : null,
            h1Size: h1 ? getComputedStyle(h1).fontSize : null,
            copyBg: copy ? getComputedStyle(copy).backgroundColor : null,
            heroBg: hero ? getComputedStyle(hero).backgroundColor : null,
            storyBg: story ? getComputedStyle(story).backgroundColor : null,
            h1Width: h1 ? h1.getBoundingClientRect().width : null,
            copyWidth: copy ? copy.getBoundingClientRect().width : null,
        };
    });

    // 2) Mobile viewport
    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(600);
    const mobile = await page.evaluate(() => {
        const hero = document.querySelector('.mag-hero');
        const h1 = document.querySelector('.mag-hero h1');
        const story = document.querySelector('.mag-hero-story');
        const lede = document.querySelector('.mag-hero-lede');
        const actions = document.querySelector('.mag-hero-actions');
        const r = (el) => el ? Math.round(el.getBoundingClientRect().height) : null;
        return {
            heroH: r(hero),
            h1H: r(h1),
            h1Size: h1 ? getComputedStyle(h1).fontSize : null,
            storyH: r(story),
            storyBottom: story ? Math.round(story.getBoundingClientRect().bottom) : null,
            ledeH: r(lede),
            actionsH: r(actions),
            overflowX: document.documentElement.scrollWidth > window.innerWidth,
        };
    });
    await page.screenshot({ path: 'storage/hero-mobile.png', fullPage: false });
    return { desktop, mobile };
}