/* global wp */
(() => {
    const choose=document.getElementById('sp-choose-logo');
    if (!choose) return;
    const value=document.getElementById('sp-logo-id'), preview=document.getElementById('sp-logo-preview');
    choose.addEventListener('click',()=>{
        const picker=wp.media({title:'Choose PDF logo',library:{type:['image/png','image/jpeg','image/gif']},multiple:false});
        picker.on('select',()=>{
            const item=picker.state().get('selection').first().toJSON();
            value.value=item.id;const img=document.createElement('img');img.src=item.url;img.alt=item.alt||'';img.style.maxWidth='180px';img.style.maxHeight='100px';preview.replaceChildren(img);
        });picker.open();
    });
    document.getElementById('sp-remove-logo').addEventListener('click',()=>{value.value='0';preview.textContent='The website logo will be used after saving.';});
})();
