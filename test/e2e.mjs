// Works the module in a real Silverstripe CMS with a real browser. See .github/workflows/tests.yml.
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { checkDesk, saveTemplateDraft } from "../automatio-php/testing/desk-check.mjs";
import { execFileSync } from "node:child_process";

const base = "http://127.0.0.1:8080";
const browser = await chromium.launch();

async function signIn(email, password) {
  const page = await (await browser.newContext({ viewport: { width: 1360, height: 900 } })).newPage();
  page.on("pageerror", (error) => console.log("page error:", error.message.slice(0, 300)));
  await page.goto(`${base}/Security/login?BackURL=/admin/pages`);
  await page.locator('input[name="Email"]').fill(email);
  await page.locator('input[name="Password"]').fill(password);
  await page.locator('input[type="submit"], button[type="submit"]').first().click();
  await page.waitForURL((url) => url.pathname.startsWith("/admin"));
  return page;
}

let page;
try {
  page = await signIn("boss@example.com", "Test-password-1");
  // Through the menu, the way an editor gets there: the CMS loads the section without a page load.
  await page.locator(".cms-menu").getByRole("link", { name: "Research" }).click();
  await page.locator(".automatio-desk__text").waitFor();
  const saved = await checkDesk(page, { shot: "shots/panel.png" });
  // Silverstripe runs shortcodes when it shows a page. One from an answer stays text.
  await saveTemplateDraft(page);
  const shown = execFileSync("php", ["test/rendered.php", "/tmp/site"], { encoding: "utf8" });
  assert.match(shown, /sitetree_link,id=1\]/, `A shortcode ran: ${shown}`);
  assert.match(saved.message, /Saved as a draft/);
  await page.goto(`${base}/admin/automatio`);
  await page.locator(".automatio-desk__text").waitFor();
  assert.equal(await page.locator(".automatio-desk__text").count(), 1);

  await page.goto(saved.url);
  await page.locator('input[name="Title"]').waitFor();
  assert.equal(await page.locator('input[name="Title"]').inputValue(), "Heat pumps in short");
  await page.waitForTimeout(2500);
  assert.match(await page.locator('textarea[name="Content"]').inputValue(), /<strong>heat<\/strong>/);
  await page.screenshot({ path: "shots/draft.png" });
  const visitor = await (await browser.newContext()).request.get(`${base}/heat-pumps-in-short`);
  assert.equal(visitor.status(), 404, "The draft is public");

  // Without the permission: no menu entry and no answer. Without the token of the session: no answer.
  const reader = await signIn("reader@example.com", "Test-password-1");
  await reader.locator(".cms-menu").waitFor();
  assert.equal(await reader.locator(".cms-menu").getByRole("link", { name: "Research" }).count(), 0);
  const token = await reader.evaluate(() => window.ss.config.SecurityID);
  const refused = await reader.request.post(`${base}/admin/automatio/desk`, { form: { do: "read", text: "https://example.com", SecurityID: token } });
  assert.ok(!(await refused.text()).includes("for examples"), `${refused.status()} ${await refused.text()}`);
  const forged = await page.request.post(`${base}/admin/automatio/desk`, { form: { do: "read", text: "https://example.com" } });
  assert.equal(forged.status(), 400);
  const own = await page.request.post(`${base}/admin/automatio/desk`, { form: { do: "read", text: "https://example.com", SecurityID: await page.evaluate(() => window.ss.config.SecurityID) } });
  assert.match(await own.text(), /for examples/);
  console.log("The module works in the Silverstripe CMS.");
} catch (error) {
  await page?.screenshot({ path: "shots/error.png" });
  throw error;
} finally {
  await browser.close();
}
