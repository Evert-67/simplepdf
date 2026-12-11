const {test,expect}=require('@playwright/test');
const {execFileSync}=require('node:child_process');
const fs=require('node:fs');
const base='http://127.0.0.1:8080';
const fixture=()=>JSON.parse(fs.readFileSync('/tmp/simplepdf-browser.json','utf8'));
test('CodeMirror lines align, and edited HTML/CSS persist',async({page})=>{
    await page.goto(base+'/wp-login.php');
    await page.locator('#user_login').fill('testadmin');
    await page.locator('#user_pass').fill('local-ci-only');
    await page.locator('#wp-submit').click();
    await page.goto(base+'/wp-admin/post.php?post='+fixture().template+'&action=edit');
    await expect(page.locator('.CodeMirror')).toHaveCount(2);
    const html='<h1>EDITOR_SAVED</h1>\n<p>Line two</p>\n<p>Line three</p>\n<p>[form_fields]</p>';
    await page.evaluate(html=>{
        document.querySelector('#sp-html-code').nextElementSibling.CodeMirror.setValue(html);
        document.querySelector('#sp-css-code').nextElementSibling.CodeMirror.setValue('h1 { color: navy; }\np { font-size: 10pt; }');
    },html);
    const positions=await page.evaluate(()=>Array.from(document.querySelectorAll('#simplepdf-studio .CodeMirror')).flatMap(root=>{
        const cm=root.CodeMirror;
        return Array.from(root.querySelectorAll('.CodeMirror-gutter-wrapper .CodeMirror-linenumber')).map(number=>{
            const line=Number(number.textContent)-1;
            return Math.abs(cm.charCoords({line,ch:0},'page').top-(number.getBoundingClientRect().top+window.scrollY));
        });
    }));
    console.log('CodeMirror line alignment deltas',positions);
    await page.screenshot({path:'/tmp/simplepdf-editor-fixed.png',fullPage:true});
    expect(positions.length).toBeGreaterThan(4);
    positions.forEach(delta=>expect(delta).toBeLessThan(2));
    await page.locator('#publish').click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.locator('#message')).toBeVisible();
    expect(await page.locator('#sp-html-code').inputValue()).toBe(html);
    expect(await page.locator('#sp-css-code').inputValue()).toContain('font-size: 10pt');
    await page.screenshot({path:'/tmp/simplepdf-editor-fixed.png',fullPage:true});
});
test('public form captures current values into a real PDF without submitting form',async({page})=>{
    await page.goto(base+'/?page_id='+fixture().source);
    await page.locator('[name="customer"]').fill('Zoë CURRENT_VALUE');
    await page.locator('[name="accepted"]').check();
    await page.locator('[name="options[]"]').selectOption(['First','Second']);
    const download=page.waitForEvent('download');
    await page.locator('.simplepdf-form-button').click();
    await (await download).saveAs('/tmp/simplepdf-browser-form.pdf');
    const text=execFileSync('pdftotext',['/tmp/simplepdf-browser-form.pdf','-'],{encoding:'utf8'});
    expect(text).toContain('CURRENT_VALUE');expect(text).toContain('Zoë');expect(text).toContain('Yes');expect(text).toContain('First, Second');
    expect(page.url()).toContain('page_id=');
    expect(await page.locator('[name="customer"]').inputValue()).toBe('Zoë CURRENT_VALUE');
});
