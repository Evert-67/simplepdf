const {test, expect} = require('@playwright/test');
const path = require('path');
const base = path.resolve(__dirname, '../simplepdf');
async function open(page, data = {}) {
  await page.setContent(`<form id="post"><div id="simplepdf-studio">
    <button type="button" data-sp-tab="visual">Visual</button><button type="button" data-sp-tab="html">HTML</button><button type="button" data-sp-tab="css">CSS</button>
    <p id="sp-status"></p><section id="sp-visual" hidden><button type="button" id="sp-media">Image</button><div id="sp-canvas"></div></section>
    <section id="sp-html"><textarea id="sp-html-code"></textarea></section><section id="sp-css" hidden><textarea id="sp-css-code"></textarea></section>
    <input id="sp-mode"><textarea id="sp-project" hidden></textarea><script type="application/json" id="sp-config">{"globalCss":"h1{color:rgb(120, 0, 0)} .shared{font-size:19px}"}</script>
    </div><button id="save" type="submit">Save</button></form>`);
  await page.evaluate(d => {
    for (const [id,value] of Object.entries({'sp-html-code':d.html || '<h1>[post_title]</h1><p class="shared">Zoë &amp; Jan</p>', 'sp-css-code':d.css || 'h1{color:rgb(0, 70, 120)}', 'sp-project':d.project || '', 'sp-mode':d.mode || 'visual'})) document.getElementById(id).value=value;
    document.getElementById('post').addEventListener('submit',e=>e.preventDefault());
  }, data);
  await page.addStyleTag({path:path.join(__dirname,'node_modules/grapesjs/dist/css/grapes.min.css')});
  await page.addScriptTag({path:path.join(__dirname,'node_modules/grapesjs/dist/grapes.min.js')});
  await page.addScriptTag({path:path.join(base,'assets/studio.js')});
}
async function saved(page) {
  await page.locator('#save').click();
  return page.evaluate(()=>({html:document.getElementById('sp-html-code').value,css:document.getElementById('sp-css-code').value,project:document.getElementById('sp-project').value,mode:document.getElementById('sp-mode').value}));
}
test('visual project, shared style, local overrides and manual CSS survive save/reopen', async ({page}) => {
  const errors=[], requests=[];page.on('pageerror', e=>errors.push(e.message));
  page.on('request', r=>{if (/^https?:/.test(r.url())) requests.push(r.url());});
  await open(page);
  await expect(page.locator('#sp-visual')).toBeVisible();
  const canvas=page.frameLocator('.gjs-frame');
  await expect(canvas.locator('h1')).toHaveCSS('color','rgb(0, 70, 120)');
  await expect(canvas.locator('.shared')).toHaveCSS('font-size','19px');
  await page.evaluate(()=>grapesjs.editors[0].addComponents('<table><tr><td>Edited design</td></tr></table>'));
  const first=await saved(page);
  expect(first.mode).toBe('visual');expect(JSON.parse(first.project).pages).toHaveLength(1);
  expect(first.html).toContain('[post_title]');expect(first.html).toContain('Edited design');
  expect(first.css).not.toContain('19px'); // Shared style is never baked into the template.
  await page.reload();await open(page,first);
  await expect(page.frameLocator('.gjs-frame').locator('td')).toHaveText('Edited design');
  const second=await saved(page);
  expect(second.html).toBe(first.html);expect(JSON.parse(second.project)).toEqual(JSON.parse(first.project));
  await page.locator('[data-sp-tab="css"]').click();
  await page.locator('#sp-css-code').fill('h1{color:green}');
  const manual=await saved(page);
  expect(manual.mode).toBe('code');expect(manual.project).toBe('');expect(manual.css).toBe('h1{color:green}');
  page.on('dialog',d=>d.accept());
  await page.locator('[data-sp-tab="visual"]').click();
  await expect(page.frameLocator('.gjs-frame').locator('h1')).toHaveCSS('color','rgb(0, 128, 0)');
  expect((await saved(page)).project).not.toBe('');
  expect(errors).toEqual([]);expect(requests).toEqual([]);
});
test('existing HTML stays unchanged in code mode; invalid project falls back without data loss', async ({page})=>{
  const source='<style>p{color:blue}</style><p>[post_content]</p>';
  await open(page,{mode:'code',html:source});
  expect((await saved(page)).html).toBe(source);
  await page.reload();await open(page,{mode:'visual',html:source,project:'{broken'});
  await expect(page.locator('#sp-status')).toContainText('could not open');
  expect((await saved(page)).html).toBe(source);
});
