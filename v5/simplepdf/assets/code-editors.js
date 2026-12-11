/* global wp */
(() => {
    'use strict';
    if (!window.wp || !wp.codeEditor) return;
    Object.entries(window.simplepdfCodeEditors || {}).forEach(([id, settings]) => {
        const field = document.getElementById(id);
        if (!field) return;
        const instance = wp.codeEditor.initialize(field, settings);
        if (!instance || !instance.codemirror) return;
        const editor = instance.codemirror;
        editor.on('change', () => editor.save());
        if (field.form) field.form.addEventListener('submit', () => editor.save(), true);
    });
})();
