export default async function run(page, ui) {
  await page.goto('http://127.0.0.1:8000/giris');
  await page.fill('input[name=email]', 'yonetici@greenlife.test');
  const pwd = process.env.GL_PWD;
  await page.fill('input[name=password]', pwd);
  await page.locator('button[type=submit]').first().click();
  await page.waitForLoadState('networkidle');
  await page.goto('http://127.0.0.1:8000/yonetim');
  await page.waitForTimeout(1200);
  return { url: page.url(), title: await page.title() };
}
