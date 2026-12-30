// Drives wp-admin and the shop in Chromium, then reads the result back from Micaforge.
import assert from "node:assert/strict";
import { request } from "node:http";
import { chromium } from "playwright-core";

const { PORT, PRODUCT, MICAFORGE_URL, SITE_ID, INGEST_KEY, API_KEY, SHOTS, SHARED_LINK } = process.env;
const site = `http://www.example.test:${PORT}`;
const browser = await chromium.launch({
  executablePath: process.env.CHROMIUM || undefined,
  // Micaforge files an automated browser as a bot, so this one must look like a person's.
  args: ["--host-resolver-rules=MAP www.example.test 127.0.0.1", "--disable-blink-features=AutomationControlled"],
});

const stats = async (path) => {
  const res = await fetch(`${MICAFORGE_URL}/api/${path}${path.includes("?") ? "&" : "?"}site=${SITE_ID}&range=24h`, {
    headers: { authorization: `Bearer ${API_KEY}` },
  });
  assert.equal(res.status, 200, path);
  return (await res.json()).data;
};
/** Ask until `test` passes: the collector writes in batches. */
const eventually = async (what, read, test) => {
  let last;
  for (let i = 0; i < 30; i++) {
    last = await read();
    if (test(last)) return console.log(`ok  ${what}`);
    await new Promise((r) => setTimeout(r, 500));
  }
  assert.fail(`${what}: ${JSON.stringify(last).slice(0, 600)}`);
};
/** A GET with its own Host header and user agent. */
const fetchAs = (path, agent, headers = {}) =>
  new Promise((resolve, reject) =>
    request({ host: "127.0.0.1", port: PORT, path, headers: { host: `www.example.test:${PORT}`, "user-agent": agent, ...headers } }, (res) => {
      let body = "";
      res.on("data", (d) => (body += d)).on("end", () => resolve({ status: res.statusCode, body }));
    }).on("error", reject).end(),
  );

try {
  // Without a site ID the plugin prints nothing.
  assert.doesNotMatch((await fetchAs("/", "Mozilla/5.0 Chrome/140.0")).body, /mf\.js/);

  const admin = await (await browser.newContext({ viewport: { width: 1440, height: 1000 }, reducedMotion: "reduce" })).newPage();
  await admin.goto(`${site}/wp-login.php`);
  await admin.fill("#user_login", "admin");
  await admin.fill("#user_pass", "admin");
  await admin.click("#wp-submit");
  await admin.goto(`${site}/wp-admin/options-general.php?page=micaforge`);
  if (SHOTS) await admin.screenshot({ path: `${SHOTS}/wp-empty.png`, fullPage: true });
  const save = async (values) => {
    for (const [name, value] of Object.entries(values)) {
      const field = admin.locator(`#micaforge-${name}`);
      if (typeof value === "boolean") await field.setChecked(value);
      else if (name === "address_header") await field.selectOption(value);
      else await field.fill(value);
    }
    await admin.click("form[action='options.php'] #submit");
    await admin.waitForSelector(".notice-success, .updated");
  };
  await save({ site_id: SITE_ID, host: `${MICAFORGE_URL}/`, ingest_key: "wrong", address_header: "real_ip", exclude: "/private/**" });
  await admin.click("text=Check the connection");
  await admin.waitForSelector(".notice-error");
  await save({ ingest_key: INGEST_KEY });
  await admin.click("text=Check the connection");
  await admin.waitForSelector(".notice-success");
  console.log("ok  the connection check tells a wrong key from a right one");
  await save({ forms: true });
  assert.ok(!(await admin.content()).includes("Connected."), "an old result stands next to new settings");
  assert.equal(await admin.locator("#micaforge-ingest_key").inputValue(), "", "the form must not show the key");
  assert.ok(!(await admin.content()).includes(INGEST_KEY), "the key is in the page");
  if (SHOTS) {
    await admin.screenshot({ path: `${SHOTS}/wp-settings.png`, fullPage: true });
    await admin.setViewportSize({ width: 390, height: 844 });
    await admin.screenshot({ path: `${SHOTS}/wp-settings-390.png`, fullPage: true });
    await admin.setViewportSize({ width: 1440, height: 1000 });
  }

  if (SHARED_LINK) {
    await save({ shared_link: SHARED_LINK });
    await admin.goto(`${site}/wp-admin/index.php?page=micaforge-dashboard`);
    await admin.frameLocator("iframe").locator("text=/visitors/i").first().waitFor({ timeout: 30000 });
    if (SHOTS) await admin.screenshot({ path: `${SHOTS}/wp-dashboard.png` });
    console.log("ok  the shared dashboard shows in wp-admin");
  }

  // A signed-in author is not counted.
  await admin.goto(site);
  assert.equal(await admin.locator("#micaforge-js").count(), 0);

  const userAgent = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36";
  const page = await (await browser.newContext({ userAgent })).newPage();
  await page.goto(`${site}/hello-world/`);
  const tag = await page.locator("#micaforge-js").evaluate((el) => ({ ...el.dataset, defer: el.defer, src: el.src }));
  delete tag.wpStrategy; // WordPress adds it.
  assert.deepEqual(tag, { 404: "true", site: SITE_ID, forms: "true", exclude: "/private/**", defer: true, src: `${MICAFORGE_URL}/mf.js` });
  console.log("ok  the tag has its settings");

  // Two loads of the thank-you page are one order.
  const purchases = async () => (await stats("stats/events")).rows.find((r) => JSON.stringify(r).includes('"purchase"'))?.count ?? 0;
  const purchasesBefore = await purchases();
  await page.goto(`${site}/?add-to-cart=${PRODUCT}`);
  await page.goto(`${site}/checkout/`);
  await page.fill("#email", "buyer@example.test");
  await page.selectOption("#billing-country", "DE");
  for (const [name, value] of Object.entries({ first_name: "A", last_name: "B", address_1: "Street 1", postcode: "10115", city: "Berlin" })) await page.fill(`#billing-${name}`, value);
  await page.click(".wc-block-components-checkout-place-order-button");
  await page.waitForURL(/order-received/, { timeout: 30000 });
  await page.waitForLoadState("networkidle");
  await page.reload();
  await page.waitForLoadState("networkidle");
  await eventually("one purchase for two loads of the page", purchases, (n) => n === purchasesBefore + 1);
  await eventually("page views", () => stats("stats/pages"), (d) => JSON.stringify(d).includes("/hello-world"));

  const gpt = "Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)";
  const before = (await stats("agents/overview?audience=agent")).fetches ?? 0;
  assert.equal((await fetchAs("/hello-world/?a=1", gpt, { "x-real-ip": "203.0.113.9" })).status, 200);
  assert.equal((await fetchAs("/missing-for-gptbot/", gpt)).status, 404);
  await fetchAs("/hello-world/", "Mozilla/5.0 (X11; Linux x86_64) Chrome/140.0 Safari/537.36");
  await eventually("GPTBot fetches with their status", () => stats("agents/breakdown?audience=agent&dimension=pathname"), (d) => JSON.stringify(d).includes("/missing-for-gptbot"));
  await eventually("only the crawler's fetches", () => stats("agents/overview?audience=agent"), (d) => (d.fetches ?? 0) === before + 2);
} finally {
  await browser.close();
}
