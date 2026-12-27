document.querySelectorAll('[data-open]').forEach(button=>{
  button.addEventListener('click',()=>{
    const dialog=document.getElementById(button.dataset.open);
    if(dialog && !dialog.open) dialog.showModal();
  });
});

document.querySelectorAll('[data-close]').forEach(button=>{
  button.addEventListener('click',()=>{
    const dialog=document.getElementById(button.dataset.close);
    if(dialog) dialog.close();
  });
});

document.querySelectorAll('dialog').forEach(dialog=>{
  dialog.addEventListener('click',event=>{
    if(event.target===dialog) dialog.close();
  });
});

document.querySelectorAll('dialog[open]').forEach(dialog=>{
  dialog.close();
  dialog.showModal();
});

const journalEditor=document.querySelector('#journal-composer form.composer');
if(journalEditor){
  journalEditor.classList.add('journal-editor');
  const stamp=document.createElement('div');
  stamp.className='journal-book-stamp';
  stamp.innerHTML='<span>Dear Days</span><span>✿</span><small>A page from your personal journal</small>';
  journalEditor.insertBefore(stamp,journalEditor.querySelector('.composer-heading'));
  const applyJournalStyle=()=>{
    const paper=journalEditor.querySelector('input[name="background"]')?.value||'#fff8c9';
    const ink=journalEditor.querySelector('input[name="text_color"]')?.value||'#4b4358';
    const font=journalEditor.querySelector('select[name="font_family"]')?.value||'Caveat';
    const size=journalEditor.querySelector('input[name="font_size"]')?.value||19;
    journalEditor.style.setProperty('--journal-paper',paper);
    journalEditor.style.setProperty('--journal-ink',ink);
    journalEditor.style.setProperty('--journal-font',font);
    journalEditor.style.setProperty('--journal-size',size+'px');
  };
  journalEditor.querySelectorAll('input,select').forEach(control=>{
    control.addEventListener('input',applyJournalStyle);
    control.addEventListener('change',applyJournalStyle);
  });
  applyJournalStyle();
}

document.querySelectorAll('.show-password').forEach(button=>{
  button.addEventListener('click',()=>{
    const input=button.parentElement.querySelector('input');
    input.type=input.type==='password'?'text':'password';
  });
});

setTimeout(()=>{
  document.querySelectorAll('.flash').forEach(flash=>flash.remove());
},4000);

document.querySelectorAll('[data-category-select]').forEach(select=>{
  const input=document.querySelector('[data-custom-category="'+select.dataset.categorySelect+'"]');
  if(!input) return;
  const sync=()=>input.hidden=select.value!=='__custom';
  select.addEventListener('change',sync);
  sync();
});

document.querySelectorAll('[data-reminder-select]').forEach(select=>{
  const input=document.querySelector('[data-custom-reminder="'+select.dataset.reminderSelect+'"]');
  if(!input) return;
  const sync=()=>input.hidden=select.value!=='custom';
  select.addEventListener('change',sync);
  sync();
});

const customForm=document.querySelector('.custom-layout');
if(customForm){
  const preview=customForm.querySelector('.preview-panel');
  const previewCard=customForm.querySelector('.preview-card');
  const applyCustomization=()=>{
    const mode=customForm.querySelector('input[name="mode"]:checked')?.value||'light';
    const accentValue=customForm.querySelector('input[name="accent"]')?.value||'#7d9b53';
    const backgroundValue=customForm.querySelector('input[name="background"]')?.value||'#fffbea';
    const fontValue=customForm.querySelector('select[name="font_family"]')?.value||'Nunito';
    const fontSize=customForm.querySelector('input[name="font_size"]')?.value||16;
    document.documentElement.dataset.mode=mode;
    document.body.style.setProperty('--accent',accentValue);
    document.body.style.setProperty('--paper',backgroundValue);
    document.body.style.setProperty('--site-font',fontValue);
    if(previewCard){
      previewCard.style.background=`linear-gradient(135deg,${backgroundValue},color-mix(in srgb,${accentValue} 16%,white))`;
      previewCard.style.fontFamily=`"${fontValue}",sans-serif`;
      previewCard.style.fontSize=fontSize+'px';
    }
    if(preview) preview.style.setProperty('--preview-accent',accentValue);
  };
  customForm.querySelectorAll('input,select').forEach(control=>control.addEventListener('input',applyCustomization));
  customForm.querySelectorAll('input,select').forEach(control=>control.addEventListener('change',applyCustomization));
  const themeSelect=customForm.querySelector('select[name="theme"]');
  const themeColors={
    'sunny-meadow':['#7d9b53','#fffbea'],
    'pastel-dreams':['#9e7bb5','#f8f5fb'],
    'vintage-diary':['#a66e55','#f4ead4'],
    'pink-blossom':['#e8899f','#fff1f5'],
    'blue-skies':['#72a8d8','#eef7ff'],
    'matcha-moments':['#82966a','#f2f5e8'],
    'lavender-fields':['#9c84c4','#f5f1ff'],
    'midnight-thoughts':['#aaa2cb','#25243a'],
    'minimalist-notes':['#6f6a78','#ffffff']
  };
  themeSelect?.addEventListener('change',()=>{
    const colors=themeColors[themeSelect.value];
    if(!colors) return;
    const accentInput=customForm.querySelector('input[name="accent"]');
    const backgroundInput=customForm.querySelector('input[name="background"]');
    if(accentInput) accentInput.value=colors[0];
    if(backgroundInput) backgroundInput.value=colors[1];
    applyCustomization();
  });
  applyCustomization();
}
