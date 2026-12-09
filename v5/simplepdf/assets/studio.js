/* global grapesjs, wp */
(() => {
  'use strict';
  const root = document.getElementById('simplepdf-studio');
  if (!root) return;
  const html = document.getElementById('sp-html-code');
  const css = document.getElementById('sp-css-code');
  const project = document.getElementById('sp-project');
  const mode = document.getElementById('sp-mode');
  const status = document.getElementById('sp-status');
  const config = JSON.parse(document.getElementById('sp-config').textContent);
  let editor, stale = false, active = 'html';
  const initialMode = mode.value;
  const sync = () => {
    if (!editor || stale || mode.value !== 'visual') return;
    html.value = editor.getHtml();
    css.value = editor.getCss({keepUnusedStyles:true});
    project.value = JSON.stringify(editor.getProjectData());
  };
  const addGlobalStyle = () => {
    const doc = editor.Canvas.getDocument();
    if (!doc) return;
    let style = doc.getElementById('simplepdf-house-style');
    if (!style) {
      style = doc.createElement('style'); style.id = 'simplepdf-house-style';
      doc.head.prepend(style);
    }
    style.textContent = 'body{font-family:"DejaVu Sans",sans-serif;}' + config.globalCss;
  };
  const initialize = () => {
    if (editor) editor.destroy();
    editor = grapesjs.init({
      container:'#sp-canvas', height:'650px', width:'auto', storageManager:false,
      telemetry:false, allowScripts:false, noticeOnUnload:false,
      parser:{optionsHtml:{allowScripts:false,allowUnsafeAttr:false}},
      assetManager:{upload:false},
      deviceManager:{devices:[{name:'A4 content',width:'170mm'}]},
      styleManager:{sectors:[
        {name:'Text',open:true,buildProps:['font-family','font-size','font-weight','color','text-align','line-height']},
        {name:'Spacing and size',open:false,buildProps:['width','height','margin','padding']},
        {name:'Appearance',open:false,buildProps:['background-color','border','border-radius']}
      ]},
      blockManager:{blocks:[
        {id:'heading',label:'Heading',content:'<h2>Heading</h2>'},
        {id:'text',label:'Text',content:'<p>Enter your text here.</p>'},
        {id:'image',label:'Image',content:{type:'image'}},
        {id:'columns',label:'Two columns',content:'<table style="width:100%;border-collapse:collapse"><tbody><tr><td style="width:50%;vertical-align:top;padding:8px"><p>Left column</p></td><td style="width:50%;vertical-align:top;padding:8px"><p>Right column</p></td></tr></tbody></table>'},
        {id:'table',label:'Table',content:'<table style="width:100%;border-collapse:collapse"><thead><tr><th style="border:1px solid #ccc;padding:6px">Item</th><th style="border:1px solid #ccc;padding:6px">Value</th></tr></thead><tbody><tr><td style="border:1px solid #ccc;padding:6px">Example</td><td style="border:1px solid #ccc;padding:6px">1</td></tr></tbody></table>'},
        {id:'title',label:'Source title',content:'<h1>[post_title]</h1>'},
        {id:'content',label:'Source content',content:'<div>[post_content]</div>'},
        {id:'site',label:'Site name',content:'<p>[site_name]</p>'},
        {id:'break',label:'Page break',content:'<div style="page-break-before:always"><p>New page</p></div>'}
      ]}
    });
    editor.on('canvas:frame:load', addGlobalStyle);
    if (project.value && !stale) editor.loadProjectData(JSON.parse(project.value));
    else { editor.setComponents(html.value); editor.addStyle(css.value); }
    stale = false;
    mode.value = 'visual';
    editor.on('update', () => { status.textContent = 'Design changed. Save the template to keep your changes.'; });
    addGlobalStyle();
    editor.Panels.getButton('views','open-blocks')?.set('active',true);
  };
  const show = (tab, startup = false) => {
    if (tab === 'visual') {
      if ((!editor || stale) && mode.value === 'code' && !startup && !window.confirm('Import this HTML and CSS into the visual editor? Markup may be normalised. The saved template remains unchanged until you save.')) return;
      try { if (!editor || stale) initialize(); }
      catch (error) { mode.value = 'code'; status.textContent = 'The visual editor could not open this design. Your HTML and CSS are preserved; use code mode.'; return; }
    } else if (active === 'visual') sync();
    active = tab;
    for (const name of ['visual','html','css']) {
      document.getElementById('sp-' + name).hidden = name !== tab;
      const button = root.querySelector('[data-sp-tab="' + name + '"]');
      button.setAttribute('aria-selected', String(name === tab));
      button.classList.toggle('button-primary', name === tab);
    }
    if (tab === 'visual') editor.refresh();
  };
  root.querySelectorAll('[data-sp-tab]').forEach(button => button.addEventListener('click', () => show(button.dataset.spTab)));
  [html,css].forEach(field => field.addEventListener('input', () => {
    stale = true; mode.value = 'code'; project.value = '';
    status.textContent = 'Code changed. Saving keeps this HTML/CSS; opening Visual rebuilds the design from it.';
  }));
  // Capture before WordPress submit listeners, including Save & Test and keyboard submission.
  document.getElementById('post').addEventListener('submit', () => sync(), true);
  document.getElementById('sp-media').addEventListener('click', () => {
    if (!editor || !wp.media) return;
    const picker = wp.media({title:'Choose PDF image',library:{type:['image/jpeg','image/png','image/gif']},multiple:false});
    picker.on('select', () => {
      const attachment = picker.state().get('selection').first().toJSON();
      const selected = editor.getSelected();
      if (selected && selected.is('image')) selected.set('src',attachment.url);
      else editor.addComponents({type:'image',src:attachment.url,attributes:{alt:attachment.alt || ''},style:{'max-width':'100%'}});
    });
    picker.open();
  });
  show(initialMode === 'visual' ? 'visual' : 'html', true);
})();
