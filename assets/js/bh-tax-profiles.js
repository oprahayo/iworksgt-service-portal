(()=>{'use strict';
const $=id=>document.getElementById(id),dataEl=$('bhTaxData'),dialog=$('bhTaxDialog'),form=$('bhTaxForm');
if(!dataEl||!dialog||!form)return;
const data=JSON.parse(dataEl.textContent);let profiles=data.profiles,focusBefore=null;
const directory=$('bhTaxDirectory'),select=$('bhTaxProfile')||$('bhDefaultTaxProfile'),mode=$('bhTax')||$('bhDefaultTax'),rate=$('bhRate')||$('bhDefaultRate');
const make=(tag,cls,text)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(text!==undefined)el.textContent=text;return el;};
const fmt=p=>(Number(p.rate_bps)/100).toFixed(2);
function apply(p){
 if(!mode||!rate)return;
 mode.value=p.mode;rate.value=fmt(p);
 mode.dispatchEvent(new Event('change',{bubbles:true}));rate.dispatchEvent(new Event('change',{bubbles:true}));
}
function refresh(){
 document.dispatchEvent(new CustomEvent('bh-tax-profiles-updated',{detail:profiles.slice()}));
 if(select){const old=select.value;select.replaceChildren(new Option('Custom / existing rate',''));for(const p of profiles)select.add(new Option(p.name+' · '+fmt(p)+'%'+(p.mode==='inclusive'?' included':' added'),String(p.id)));select.value=profiles.some(p=>String(p.id)===old)?old:'';}
 if(directory){directory.replaceChildren();for(const p of profiles){const row=make('div','bh-list-row flex-wrap'),info=make('span','');info.append(make('strong','',p.name+(p.abbreviation?' ('+p.abbreviation+')':'')),make('small','',fmt(p)+'% · '+(p.mode==='inclusive'?'Included in price':'Added to price')));row.append(info);
 const edit=make('button','btn btn-sm btn-outline-secondary','Edit');edit.type='button';edit.addEventListener('click',()=>open(p));row.append(edit);
 const archive=make('button','btn btn-sm btn-outline-secondary','Archive');archive.type='button';archive.addEventListener('click',async()=>{if(!window.confirm('Archive this tax profile? Existing documents will not change.'))return;archive.disabled=true;const body=new FormData(form);body.set('form_action','tax_profile_archive');body.set('record_id',p.id);try{await request(body);profiles=profiles.filter(x=>String(x.id)!==String(p.id));refresh();}catch(e){window.alert(e.message);archive.disabled=false;}});row.append(archive);directory.append(row);}
 if(!profiles.length)directory.append(make('p','small text-muted mb-0','No saved sales taxes. Add one to reuse its rate.'));
 }
}
function open(p=null){
 focusBefore=document.activeElement;form.reset();form.elements.record_id.value=p?String(p.id):'0';$('bhTaxTitle').textContent=p?'Edit sales tax':'Create sales tax';$('bhTaxError').textContent='';
 if(p){form.elements.name.value=p.name;form.elements.abbreviation.value=p.abbreviation;form.elements.rate.value=fmt(p);form.elements.mode.value=p.mode;}
 dialog.showModal();$('bhTaxName').focus();
}
async function request(body){
 const res=await fetch(data.url,{method:'POST',credentials:'same-origin',body});const out=await res.json();if(!res.ok||!out.ok)throw new Error(out.message||'Could not save tax profile.');return out.record;
}
document.querySelectorAll('[data-bh-tax-new]').forEach(b=>b.addEventListener('click',()=>open()));
$('bhTaxClose').addEventListener('click',()=>dialog.close());
dialog.addEventListener('close',()=>focusBefore?.isConnected&&focusBefore.focus());
select?.addEventListener('change',()=>{const p=profiles.find(x=>String(x.id)===select.value);if(p)apply(p);});
for(const el of [mode,rate])el?.addEventListener('input',()=>{if(select)select.value='';});
form.addEventListener('submit',async e=>{e.preventDefault();const button=form.querySelector('button[type=submit]');button.disabled=true;$('bhTaxError').textContent='';try{const p=await request(new FormData(form));profiles=profiles.filter(x=>String(x.id)!==String(p.id));profiles.push(p);profiles.sort((a,b)=>a.name.localeCompare(b.name));refresh();if(!directory&&select&&form.elements.record_id.value==='0'){select.value=String(p.id);apply(p);}dialog.close();}catch(e){$('bhTaxError').textContent=e.message;}finally{button.disabled=false;}});
refresh();
})();