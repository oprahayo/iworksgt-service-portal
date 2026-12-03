(()=>{'use strict';
const byId=id=>document.getElementById(id);
const picker=byId('bhTemplatePicker'),color=byId('bhColor'),dialog=byId('bhTemplateDialog'),sample=byId('bhTemplateSample');
if(!picker||!color||!dialog||!sample)return;
const form=picker.closest('form'),open=byId('bhTemplatePreviewOpen');
const hex=byId('bhColorHex'),custom=byId('bhCustomColor'),chip=byId('bhColorChip');
const valid=value=>/^#[0-9a-f]{6}$/i.test(value);
const fallbacks={invoice_title:'INVOICE',column_description:'Description',column_quantity:'Qty',column_price:'Unit price',column_amount:'Amount'};
function sync(){
 const chosen=picker.querySelector('input:checked');
 sample.dataset.template=chosen?.value||'professional';
 const shade=/^#[0-9a-f]{6}$/i.test(color.value)?color.value:'#EA580C';
 picker.style.setProperty('--bh-accent',shade);sample.style.setProperty('--bh-accent',shade);
 let label='Custom color';
 for(const b of form.querySelectorAll('[data-brand-color]')){const active=b.dataset.brandColor.toUpperCase()===shade.toUpperCase();b.setAttribute('aria-pressed',String(active));if(active)label=b.getAttribute('aria-label');}
 byId('bhColorName').textContent=label+' · '+shade.toUpperCase();
 if(chip)chip.style.setProperty('--swatch',shade);
 for(const el of sample.querySelectorAll('[data-preview-field]')){
  const key=el.dataset.previewField,value=byId('bhDoc-'+key)?.value.trim()||fallbacks[key]||'';
  el.textContent=key==='tax_number'&&value?'Tax ID: '+value:value;el.hidden=!value;
 }
}
for(const b of form.querySelectorAll('[data-brand-color]'))b.addEventListener('click',()=>{color.value=b.dataset.brandColor;if(hex)hex.value='';sync();});
if(hex){hex.addEventListener('input',()=>{if(valid(hex.value))color.value=hex.value.toUpperCase();sync();});hex.addEventListener('invalid',()=>{if(custom)custom.open=true;});}

form.addEventListener('input',sync);form.addEventListener('change',sync);
byId('bhTemplateReset').addEventListener('click',()=>{color.value='#EA580C';if(hex)hex.value='';sync();});
open.addEventListener('click',()=>{sync();if(!dialog.open)dialog.showModal();});
for(const id of ['bhTemplateDone','bhTemplateClose'])byId(id).addEventListener('click',()=>dialog.close());
dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
dialog.addEventListener('close',()=>open.focus());sync();
})();