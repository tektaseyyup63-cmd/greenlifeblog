export default async function run(page, ui) {
    await page.waitForTimeout(1200);
    const metrics = await page.evaluate(() => {
        const rect = (s) => { const el = document.querySelector(s); if (!el) return null; const r = el.getBoundingClientRect(); return { x: Math.round(r.x), y: Math.round(r.y), w: Math.round(r.width), h: Math.round(r.height), bottom: Math.round(r.bottom) }; };
        const copy = rect('.mag-hero-copy');
        const split = rect('.mag-hero-split');
        const cue = rect('.mag-scroll-cue');
        const story = rect('.mag-hero-story');
        const slogan = rect('.mag-hero-slogan');
        const overlap = copy && split ? !(copy.x + copy.w <= split.x || split.x + split.w <= copy.x || copy.y + copy.h <= split.y || split.y + split.h <= copy.y) : null;
        const cueOverlap = split && cue ? !(cue.x + cue.w <= split.x || split.x + split.w <= cue.x || cue.y + cue.h <= split.y || split.y + split.h <= cue.y) : null;
        return { copy, split, cue, story, slogan, copySplitOverlap: overlap, cueSplitOverlap: cueOverlap, storyVisible: story ? story.h : null, sloganW: slogan ? slogan.w : null };
    });
    await page.screenshot({ path: 'storage/hero-grid.png' });
    return metrics;
}