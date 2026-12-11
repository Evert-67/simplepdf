(() => {
    'use strict';
    document.addEventListener('click', async event => {
        const button=event.target.closest('button[data-simplepdf-form]');
        if (!button || button.disabled) return;
        const status=button.parentElement.querySelector('[role="status"]');
        const setStatus=text=>{if(status)status.textContent=text;};
        let downloadUrl;
        try {
            const config=JSON.parse(button.dataset.simplepdfForm);
            const form=document.getElementById(config.form);
            if (!(form instanceof HTMLFormElement)) throw new Error('The configured form was not found.');
            if (!form.reportValidity()) return;
            const values={};
            for (const [name,field] of Object.entries(config.fields)) {
                const controls=Array.from(form.elements).filter(el=>!el.disabled && (el.name===name || el.name===name+'[]') && !['password','file','submit','button','reset'].includes(el.type));
                if (field.type==='checkbox') values[name]=controls.some(el=>el.type==='checkbox'&&el.checked)?'1':'0';
                else {
                    const selected=controls.flatMap(el=>{
                        if (['radio','checkbox'].includes(el.type) && !el.checked) return [];
                        if (el instanceof HTMLSelectElement) return Array.from(el.selectedOptions).filter(o=>!o.disabled).map(o=>o.value);
                        return [el.value];
                    });
                    if (field.type!=='list' && selected.length>1) throw new Error('Multiple values for '+name+'. Configure this field as list.');
                    values[name]=field.type==='list'?selected:(selected[0]||'');
                }
            }
            const body=new URLSearchParams({action:'simplepdf_form_pdf',template:String(config.template),source:String(config.source),nonce:config.nonce,fields:JSON.stringify(values)});
            button.disabled=true;setStatus(' Creating PDF…');
            const response=await fetch(config.url,{method:'POST',credentials:'same-origin',body});
            if (!response.ok || !(response.headers.get('content-type')||'').includes('application/pdf')) {
                let message='PDF export failed. Reload the page or check the template and your access.';
                if ((response.headers.get('content-type')||'').includes('application/json')) {const error=await response.json();message=error.data?.message||message;}
                throw new Error(message);
            }
            const blob=await response.blob();downloadUrl=URL.createObjectURL(blob);
            const disposition=response.headers.get('content-disposition')||'';
            const match=disposition.match(/filename="([^"]+)"/i);
            const link=document.createElement('a');link.href=downloadUrl;link.download=(match?match[1]:'document.pdf').replace(/[\\/]/g,'-');link.textContent='Download PDF';
            if(status){status.replaceChildren(document.createTextNode(' PDF ready. '),link);}link.click();
            setTimeout(()=>URL.revokeObjectURL(downloadUrl),300000);
        } catch(error) {setStatus(' '+error.message);}
        finally {button.disabled=false;}
    });
})();
