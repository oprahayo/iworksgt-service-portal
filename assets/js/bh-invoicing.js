(()=>{'use strict';
const dataEl=document.getElementById('bhInvData');if(!dataEl)return;
const data=JSON.parse(dataEl.textContent),$=id=>document.getElementById(id);
const dialog=$('bhQuickDialog'),quick=$('bhQuickForm');let afterSave=null,priorFocus=null;
const money=n=>'₦'+(Number(n)/100).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2});
function openQuick(kind,callback,record=null){
 priorFocus=document.activeElement;afterSave=callback;quick.reset();$('bhQuickError').textContent='';
 $('bhQuickAction').value=(record?'edit_':'add_')+kind;
 $('bhQuickRecord').value=record?String(record.id):'';
 $('bhQuickTitle').textContent=(record?'Edit ':'Add ')+(kind==='customer'?'customer':'product or service');
 $('bhQuickName').maxLength=kind==='customer'?180:200;
 $('bhQuickContacts').hidden=kind!=='customer';$('bhQuickPrice').hidden=kind==='customer';
 $('bhQuickPhone').disabled=kind!=='customer';$('bhQuickEmail').disabled=kind!=='customer';$('bhQuickAddress').disabled=kind!=='customer';$('bhQuickBilling').open=kind==='customer'&&Boolean(record?.billing_address);$('bhQuickAddress').value=record?.billing_address||'';
 $('bhQuickAmount').disabled=kind==='customer';$('bhQuickAmount').required=kind!=='customer';
 $('bhQuickKind').disabled=kind==='customer';$('bhQuickDetail').disabled=kind==='customer';
 if(record){$('bhQuickName').value=record.name;$('bhQuickPhone').value=record.phone||'';$('bhQuickEmail').value=record.email||'';$('bhQuickDetail').value=record.detail||'';$('bhQuickKind').value=record.kind||'service';$('bhQuickAmount').value=record.unit_minor===undefined?'':(Number(record.unit_minor)/100).toFixed(2);}
 dialog.showModal();$('bhQuickName').focus();
}
$('bhQuickClose').addEventListener('click',()=>dialog.close());
dialog.addEventListener('close',()=>{if(priorFocus&&priorFocus.isConnected)priorFocus.focus();});
quick.addEventListener('submit',async e=>{
 e.preventDefault();const button=quick.querySelector('button[type=submit]');button.disabled=true;$('bhQuickError').textContent='';
 try{const response=await fetch(data.url,{method:'POST',credentials:'same-origin',body:new FormData(quick)});const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.message||'Could not save.');const cb=afterSave;dialog.close();if(cb)cb(result.record);}
 catch(err){$('bhQuickError').textContent=err.message||'Could not save.';}finally{button.disabled=false;}
});
const directory=$('bhCustomerDirectory')||$('bhItemDirectory');
if(directory){
 const kind=directory.dataset.kind,records=kind==='customer'?data.customers:data.items,search=$('bhDirectorySearch');
 function show(){
  directory.replaceChildren();const q=(search?.value||'').trim().toLowerCase();
  const matches=records.filter(r=>[r.name,r.phone,r.email,r.detail,r.kind].filter(Boolean).join(' ').toLowerCase().includes(q));
  matches.forEach(r=>{
   const row=document.createElement('div');row.className='bh-list-row';const info=document.createElement('span'),name=document.createElement('strong'),sub=document.createElement('small');name.textContent=r.name;sub.textContent=kind==='customer'?[r.phone,r.email].filter(Boolean).join(' · '):[r.kind,r.detail].filter(Boolean).join(' · ');info.append(name,sub);row.append(info);
   if(kind==='item'){const price=document.createElement('strong');price.textContent=money(r.unit_minor);row.append(price);}
   const edit=document.createElement('button');edit.type='button';edit.className='btn btn-sm btn-outline-secondary';edit.textContent='Edit';edit.addEventListener('click',()=>openQuick(kind,saved=>{const i=records.findIndex(x=>String(x.id)===String(saved.id));if(i>=0)records[i]=saved;show();search?.focus();},r));row.append(edit);directory.append(row);
  });
  if(!matches.length){const p=document.createElement('p');p.className='small text-muted mb-0';p.textContent=q?'No matching records.':'No records saved yet.';directory.append(p);}
 }
 document.querySelectorAll('[data-bh-open]').forEach(b=>b.addEventListener('click',()=>openQuick(kind,r=>{records.push(r);show();})));
 search?.addEventListener('input',show);show();
}
const editor=$('bhEditor');if(!editor)return;
const initial=data.initial||{},customers=data.customers,items=data.items,lines=$('bhLines');let seq=0;
function choose(input,hidden,record,extra){input.value=record.name;hidden.value=String(record.id);input.setCustomValidity('');if(extra)extra(record);input.dispatchEvent(new Event('change',{bubbles:true}));}
function picker(input,hidden,results,records,kind,extra){
 const close=()=>{results.hidden=true;input.setAttribute('aria-expanded','false');};
 input.setAttribute('aria-expanded','false');
 input.setAttribute('aria-haspopup','true');
 results.id=results.id||'bhOptions-'+Math.random().toString(36).slice(2);
 input.setAttribute('aria-controls',results.id);
 results.setAttribute('role','group');results.setAttribute('aria-label',kind==='customer'?'Matching customers':'Matching products and services');
 function display(){
  results.replaceChildren();const q=hidden.value?'':input.value.trim().toLowerCase();
  const options=document.createElement('div');options.className='bh-picker-options';results.append(options);
  const matches=records.filter(r=>[r.name,r.phone,r.email,r.detail,r.kind].filter(Boolean).join(' ').toLowerCase().includes(q)).slice(0,30);
  function opt(label,detail,action,create=false){const b=document.createElement('button');b.type='button';b.textContent=label;if(detail){const s=document.createElement('small');s.textContent=detail;b.append(s);}b.addEventListener('click',()=>{close();action();});if(create){b.className='bh-picker-create';results.append(b);}else options.append(b);}
  matches.forEach(r=>opt(r.name,kind==='item'?[money(r.unit_minor),r.detail].filter(Boolean).join(' · '):[r.phone,r.email].filter(Boolean).join(' · '),()=>choose(input,hidden,r,extra)));
  if(!matches.length){const empty=document.createElement('p');empty.className='bh-picker-empty';empty.textContent='No matching records';options.append(empty);}
  opt(kind==='customer'?'+ Create new customer':'+ Create new product or service','',()=>{const typed=hidden.value?'':input.value;openQuick(kind,r=>{records.push(r);choose(input,hidden,r,extra);close();});$('bhQuickName').value=typed;},true);results.hidden=false;input.setAttribute('aria-expanded','true');
 }
 input.addEventListener('focus',display);
 input.addEventListener('input',()=>{hidden.value='';input.setCustomValidity('');display();});
 input.addEventListener('keydown',e=>{if(e.key==='Escape')close();if(e.key==='ArrowDown'){e.preventDefault();if(results.hidden)display();results.querySelector('button')?.focus();}});
 results.addEventListener('keydown',e=>{const buttons=[...results.querySelectorAll('button')],i=buttons.indexOf(document.activeElement);if(e.key==='Escape'){e.preventDefault();input.focus();close();}else if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();const n=i+(e.key==='ArrowDown'?1:-1);if(n<0)input.focus();else buttons[Math.min(n,buttons.length-1)]?.focus();}});
 input.closest('.bh-picker').addEventListener('focusout',e=>{if(!e.currentTarget.contains(e.relatedTarget))close();});
 document.addEventListener('pointerdown',e=>{if(!input.closest('.bh-picker').contains(e.target))close();});
}
const customerInput=$('bhCustomerSearch'),customerId=$('bhCustomerId');
function showCustomer(record){$('bhCustomerSummary').hidden=!record;$('bhCustomerContact').textContent=record?[record.email,record.phone].filter(Boolean).join(' · '):'';}
const initialCustomer=customers.find(c=>String(c.id)===String(initial.customer_id));if(initialCustomer){choose(customerInput,customerId,initialCustomer);showCustomer(initialCustomer);}
picker(customerInput,customerId,$('bhCustomerResults'),customers,'customer',showCustomer);
customerInput.addEventListener('input',()=>showCustomer(null));
$('bhEditCustomer').addEventListener('click',()=>{const current=customers.find(c=>String(c.id)===customerId.value);if(!current)return;openQuick('customer',r=>{const i=customers.findIndex(c=>String(c.id)===String(r.id));if(i>=0)customers[i]=r;choose(customerInput,customerId,r,showCustomer);},current);});
$('bhChangeCustomer').addEventListener('click',()=>{customerInput.value='';customerId.value='';showCustomer(null);customerInput.focus();customerInput.dispatchEvent(new Event('input',{bubbles:true}));});
function scaled(s,d,max){const v=String(s).trim();if(!new RegExp('^\\d{1,12}(?:\\.\\d{1,'+d+'})?$').test(v))return null;const [a,b='']=v.split('.');const n=BigInt(a)*10n**BigInt(d)+BigInt(b.padEnd(d,'0'));return n<=BigInt(max)?n:null;}
function rounded(n,d){return (n+d/2n)/d;}
let lineProfiles=JSON.parse($('bhTaxData')?.textContent||'{}').profiles||[];
function fillLineProfiles(select){
 const old=select.value;
 select.replaceChildren(new Option('Choose saved tax…',''));
 for(const p of lineProfiles)select.add(new Option(p.name+' · '+(Number(p.rate_bps)/100).toFixed(2)+'%',String(p.id)));
 if(lineProfiles.some(p=>String(p.id)===old))select.value=old;
}
document.addEventListener('bh-tax-profiles-updated',e=>{
 lineProfiles=e.detail;lines.querySelectorAll('[data-line-tax-profile]').forEach(fillLineProfiles);
});
function itemTax(row,mode,bps){
 const m=row.querySelector('[data-line-tax-mode]').value;
 const b=m==='inherit'?bps:m==='none'?0n:scaled(row.querySelector('[data-line-tax-rate]').value,2,10000);
 return {mode:m==='inherit'?mode:m,bps:b,override:m!=='inherit',label:row.querySelector('[data-line-tax-label]').value.trim()};
}
function taxCaption(t){
 if(!t.override)return '';
 if(t.mode==='none')return 'No tax';
 return t.bps===null?'Check item tax':(t.label||'Tax')+' '+(Number(t.bps)/100).toFixed(2).replace(/\.?0+$/,'')+'% ('+(t.mode==='inclusive'?'included':'added')+')';
}
function calculate(){
 const mode=$('bhTax').value,bps=scaled($('bhRate').value,2,10000),dm=$('bhDiscountMode').value;
 const value=dm==='none'?0n:scaled($('bhDiscountValue').value,2,dm==='percent'?10000:50000000000000);
 const rows=[...lines.querySelectorAll('.bh-line')].map(row=>{
  const q=scaled(row.querySelector('[data-qty]').value,3,1000000),p=scaled(row.querySelector('[data-price]').value,2,1000000000);
  return {row,g:q===null||p===null||q===0n?null:rounded(q*p,1000n),tax:itemTax(row,mode,bps)};
 });
 const gross=rows.reduce((s,r)=>s+(r.g??0n),0n);
 const discount=value===null?null:dm==='percent'?rounded(gross*value,10000n):value;
 const validDiscount=discount!==null&&discount<=gross;
 const validTax=bps!==null&&rows.every(r=>r.tax.bps!==null);
 const valid=validDiscount&&validTax;
 const applied=valid?discount:0n;
 let net=0n,tax=0n,total=0n,cumulative=0n,allocated=0n;
 for(const r of rows){
  if(r.g===null)continue;
  cumulative+=r.g;
  const target=gross?rounded(cumulative*applied,gross):0n,d=target-allocated;allocated=target;
  const g=r.g-d,tm=r.tax.mode,tb=r.tax.bps??0n,t=tm==='none'?0n:rounded(g*tb,tm==='inclusive'?10000n+tb:10000n),n=tm==='inclusive'?g-t:g;
  net+=n;tax+=t;total+=n+t;
 }
 return {rows,net,tax,total,discount:applied,valid,validDiscount,validTax,mode,hasItemTax:rows.some(r=>r.tax.override)};
}
function totals(){
 const c=calculate();
 for(const r of c.rows)r.row.querySelector('output').textContent=r.g===null?'—':money(r.g);
 $('bhDiscountValue').disabled=$('bhDiscountMode').value==='none';
 $('bhDiscountValue').setCustomValidity(c.validDiscount?'':'Enter a valid discount no greater than the subtotal.');
 for(const r of c.rows){const rate=r.row.querySelector('[data-line-tax-rate]');rate.setCustomValidity(r.tax.bps===null&&!rate.disabled?'Enter a valid item tax rate from 0 to 100.':'');r.row.querySelector('[data-line-tax-summary]').textContent=taxCaption(r.tax)||'Document default';}
 $('bhDiscountLine').hidden=$('bhDiscountMode').value==='none';
 $('bhDiscountTotal').textContent=c.valid?money(c.discount):'—';
 $('bhDiscountSummary').textContent=c.valid?(c.discount>0n?money(c.discount):''):'Check discount';
 $('bhNet').textContent=c.valid?money(c.net):'—';$('bhTaxTotal').textContent=c.valid?money(c.tax):'—';$('bhTotal').textContent=c.valid?money(c.total):'—';
}
function addLine(record={}){
 if(lines.children.length>=50)return;const idx=seq++,row=document.createElement('div');row.className='bh-line';
 row.innerHTML='<div class="bh-picker"><label>Item</label><input class="form-control" data-description autocomplete="off" placeholder="Search or type description" required><input type="hidden" data-item><div class="bh-results" hidden></div><details class="bh-line-detail"><summary>Item details</summary><textarea class="form-control" rows="2" data-detail maxlength="600" aria-label="Item details" placeholder="Optional description"></textarea></details><div data-custom-wrap hidden><input class="form-control form-control-sm mt-1" data-custom-value maxlength="40" aria-label="Extra item column" placeholder="Extra item value"></div><details class="bh-line-detail bh-line-tax"><summary>Item tax <span data-line-tax-summary></span></summary><select class="form-select form-select-sm mt-1" data-line-tax-profile aria-label="Select saved item tax"></select><select class="form-select form-select-sm mt-1" data-line-tax-mode aria-label="Item tax treatment"><option value="inherit">Use invoice tax</option><option value="none">No tax</option><option value="exclusive">Add tax</option><option value="inclusive">Tax included</option></select><input class="form-control form-control-sm mt-1" data-line-tax-rate inputmode="decimal" aria-label="Item tax rate percent" placeholder="Rate (%)"><input class="form-control form-control-sm mt-1" data-line-tax-label maxlength="80" aria-label="Item tax name" placeholder="Tax name (optional)"></details></div><div><label>Qty</label><input class="form-control" data-qty inputmode="decimal" aria-label="Quantity" required></div><div><label>Price (₦)</label><input class="form-control" data-price inputmode="decimal" aria-label="Unit price" required></div><div class="bh-line-amount"><label>Amount</label><output>₦0.00</output></div><button class="bh-remove" type="button" aria-label="Remove item"><i class="bi bi-x-lg"></i></button>';
 const desc=row.querySelector('[data-description]'),item=row.querySelector('[data-item]'),qty=row.querySelector('[data-qty]'),price=row.querySelector('[data-price]'),detail=row.querySelector('[data-detail]');
 for(const [el,key,val] of [[desc,'description',record.description||''],[detail,'detail',record.detail||''],[item,'item_id',record.item_id||''],[qty,'quantity',record.quantity||'1'],[price,'price',record.price||'0.00']]){el.name='lines['+idx+']['+key+']';el.value=val;}
 const mode=row.querySelector('[data-line-tax-mode]'),rate=row.querySelector('[data-line-tax-rate]'),label=row.querySelector('[data-line-tax-label]'),profile=row.querySelector('[data-line-tax-profile]');
 for(const [el,key,val] of [[mode,'line_tax_mode',record.line_tax_mode||'inherit'],[rate,'line_tax_rate',record.line_tax_rate||'0'],[label,'line_tax_label',record.line_tax_label||'']]){el.name='lines['+idx+']['+key+']';el.value=val;}
 const custom=row.querySelector('[data-custom-value]');custom.name='lines['+idx+'][custom_value]';custom.value=record.custom_value||'';
 function syncCustom(){const title=($('bhDoc-custom_column')?.value||'').trim();row.querySelector('[data-custom-wrap]').hidden=!title;custom.placeholder=title||'Extra item value';custom.setAttribute('aria-label',title||'Extra item value');}
 syncCustom();
 fillLineProfiles(profile);
 function taxFields(){rate.disabled=label.disabled=mode.value==='inherit'||mode.value==='none';rate.hidden=label.hidden=rate.disabled;}
 taxFields();
 mode.addEventListener('change',()=>{profile.value='';taxFields();});
 rate.addEventListener('input',()=>{profile.value='';});label.addEventListener('input',()=>{profile.value='';});
 profile.addEventListener('change',()=>{const p=lineProfiles.find(x=>String(x.id)===profile.value);if(!p)return;mode.value=p.mode;rate.value=(Number(p.rate_bps)/100).toFixed(2);label.value=p.abbreviation||p.name;taxFields();});
 desc.setAttribute('aria-label','Item name');desc.maxLength=300;
 if(detail.value)detail.closest('details').open=true;
 picker(desc,item,row.querySelector('.bh-results'),items,'item',r=>{price.value=(Number(r.unit_minor)/100).toFixed(2);detail.value=r.detail||'';detail.closest('details').open=Boolean(detail.value);totals();});
 row.querySelector('.bh-remove').addEventListener('click',()=>{row.remove();if(!lines.children.length)addLine();totals();editor.dispatchEvent(new Event('change',{bubbles:true}));});
 lines.append(row);totals();
}
(initial.lines?.length?initial.lines:[{}]).forEach(addLine);
$('bhAddLine').addEventListener('click',()=>{addLine();lines.lastElementChild.querySelector('[data-description]').focus();editor.dispatchEvent(new Event('change',{bubbles:true}));});
editor.addEventListener('input',totals);editor.addEventListener('change',totals);
$('bhDoc-custom_column')?.addEventListener('input',e=>{const title=e.target.value.trim();for(const row of lines.querySelectorAll('.bh-line')){const custom=row.querySelector('[data-custom-value]');row.querySelector('[data-custom-wrap]').hidden=!title;custom.placeholder=title||'Extra item value';custom.setAttribute('aria-label',title||'Extra item value');}});
function setDue(){
 const term=$('bhTerm').value,issue=$('bhIssue').value;
 if(term!=='custom'&&issue){const date=new Date(issue+'T12:00:00Z');if(!isNaN(date)){date.setUTCDate(date.getUTCDate()+Number(term));$('bhDue').value=date.toISOString().slice(0,10);}}
 document.querySelectorAll('[data-term]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.term===term)));
 $('bhTermLabel').textContent=term==='custom'?'Custom due date':term==='0'?'Due today':'Due in '+term+' day'+(term==='1'?'':'s');
}
const termMenu=$('bhTermMenu');
document.querySelectorAll('[data-term]').forEach(b=>b.addEventListener('click',()=>{$('bhTerm').value=b.dataset.term;setDue();termMenu.open=false;$('bhTermLabel').focus();editor.dispatchEvent(new Event('change',{bubbles:true}));}));
termMenu.addEventListener('keydown',e=>{if(e.key==='Escape'){termMenu.open=false;$('bhTermLabel').focus();}});
document.addEventListener('pointerdown',e=>{if(!termMenu.contains(e.target))termMenu.open=false;});
$('bhIssue').addEventListener('change',setDue);$('bhDue').addEventListener('change',()=>{$('bhTerm').value='custom';setDue();});setDue();
// Autosave only a previously saved draft. No browser/localStorage copies of customer data.
const savedId=Number(initial.draft_id||0),state=$('bhSaveState'),saveBtn=$('bhSaveBtn');
let dirty=false,busy=false,conflict=Boolean(initial.conflict),timer=null,generation=0,submitting=false;
const saveMenu=$('bhSaveMenu');
if(saveMenu){document.addEventListener('pointerdown',e=>{if(!saveMenu.contains(e.target))saveMenu.open=false;});saveMenu.addEventListener('keydown',e=>{if(e.key==='Escape'){saveMenu.open=false;saveMenu.querySelector('summary').focus();}});}
const reviewLink=$('bhReviewLink');
if(reviewLink)reviewLink.addEventListener('click',e=>{if(dirty||busy||conflict){e.preventDefault();state.textContent='Save changes before reviewing';}});
if(conflict){saveBtn.disabled=true;state.textContent='Changed elsewhere — reopen draft';}
function validDraft(){
 if(!customerId.value||!$('bhIssue').value||!$('bhDue').value||$('bhDue').value<$('bhIssue').value)return false;
 if(scaled($('bhRate').value,2,10000)===null||!calculate().valid)return false;
 return [...lines.querySelectorAll('.bh-line')].every(row=>{
  const q=scaled(row.querySelector('[data-qty]').value,3,1000000),p=scaled(row.querySelector('[data-price]').value,2,1000000000);
  return row.querySelector('[data-description]').value.trim()&&q!==null&&q>0n&&p!==null;
 });
}
function schedule(){clearTimeout(timer);if(savedId&&!conflict&&!busy&&dirty&&validDraft())timer=setTimeout(autoSave,1200);}
function changed(){if(submitting)return;dirty=true;generation++;if(!conflict)state.textContent=savedId?'Unsaved changes':'Unsaved draft';schedule();}
async function autoSave(){
 if(!savedId||conflict||busy||!dirty||!validDraft()||submitting)return;
 const sent=generation;busy=true;saveBtn.disabled=true;state.textContent='Saving…';
 try{
  const body=new FormData(editor);body.set('inline','1');
  const response=await fetch(data.url,{method:'POST',credentials:'same-origin',body});
  const result=await response.json();
  if(response.status===409){conflict=true;state.textContent='Changed elsewhere — reopen draft';return;}
  if(!response.ok||!result.ok||!result.record?.revision)throw new Error('Save failed');
  $('bhRevision').value=result.record.revision;
  if($('bhConvertRevision'))$('bhConvertRevision').value=result.record.revision;
  dirty=generation!==sent;
  state.textContent=dirty?'Unsaved changes':'Saved draft';
 }catch(e){state.textContent='Not saved — try Save draft';return;}
 finally{busy=false;saveBtn.disabled=conflict;}
 if(dirty)schedule();
}
editor.addEventListener('input',changed);editor.addEventListener('change',changed);
editor.addEventListener('submit',e=>{
 if(busy||conflict){e.preventDefault();return;}
 if(!customerId.value){e.preventDefault();customerInput.setCustomValidity('Select or add a customer.');customerInput.reportValidity();return;}
 if(!validDraft()){e.preventDefault();state.textContent='Check dates, items and amounts';return;}
 clearTimeout(timer);submitting=true;dirty=false;
});
$('bhConvertEstimate')?.addEventListener('submit',e=>{if(dirty||busy||conflict){e.preventDefault();state.textContent='Save changes before converting';}});
window.addEventListener('beforeunload',e=>{if(!submitting&&(dirty||busy)){e.preventDefault();e.returnValue='';}});
if(initial.draft_id&&document.querySelector('.bh-inv .alert-danger')){dirty=true;if(!conflict)state.textContent='Review unsaved changes';}
// Live preview uses text nodes only; financial calculation mirrors integer server rounding.
const preview=$('bhPreviewPanel'),paper=$('bhPaper'),editPanel=$('bhEditPanel'),previewBtn=$('bhPreviewBtn');
const brand=data.brand||{};
const layout=['professional','merchandise','minimal','executive','studio','classic','letterhead','compact'].includes(brand.template)?brand.template:'professional';
const add=(parent,tag,cls,value)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(value!==undefined)el.textContent=String(value);parent.append(el);return el;};
function renderPreview(){
 const doc=key=>($('bhDoc-'+key)?.value||'').trim();
 paper.replaceChildren();paper.dataset.template=layout;
 paper.style.setProperty('--bh-accent',/^#[0-9a-f]{6}$/i.test(brand.color||'')?brand.color:'#EA580C');
 const header=add(paper,'header','bh-paper-header');const identity=add(header,'div','bh-paper-identity');
 if(typeof brand.logo==='string'&&brand.logo.length<=800000&&/^[A-Za-z0-9+/]+={0,2}$/.test(brand.logo)){const logo=add(identity,'img','bh-paper-logo');logo.src='data:image/png;base64,'+brand.logo;logo.alt='';logo.style.maxWidth='170px';logo.style.maxHeight='65px';logo.style.objectFit='contain';logo.style.objectPosition='left';}
 add(identity,'span','bh-paper-brand',brand.name||'Your business');add(identity,'small','','NGN · Nigerian naira');for(const k of ['business_address','business_contact','tax_number'])if(doc(k))add(identity,'small','', (k==='tax_number'?'Tax ID: ':'')+doc(k));
 const heading=add(header,'div','bh-paper-heading');add(heading,'strong','',doc(data.estimate?'estimate_title':'invoice_title')||(data.estimate?'ESTIMATE':'INVOICE'));if(doc('subtitle'))add(heading,'small','',doc('subtitle'));add(heading,'small','','DRAFT');
 const meta=add(paper,'div','bh-paper-meta');const bill=add(meta,'div','');add(bill,'small','','BILL TO');
 const selected=customers.find(c=>String(c.id)===customerId.value);
 add(bill,'strong','',selected?.name||'Select customer');
 if(selected?.email)add(bill,'span','',selected.email);if(selected?.phone)add(bill,'span','',selected.phone);if(selected?.billing_address)add(bill,'span','',selected.billing_address);
 const dates=add(meta,'div','bh-paper-dates');add(dates,'small','',data.estimate?'ESTIMATE DATE':'INVOICE DATE');add(dates,'span','',$('bhIssue').value||'—');add(dates,'small','',data.estimate?'VALID UNTIL':'DUE DATE');add(dates,'span','',$('bhDue').value||'—');
 const table=add(paper,'table','bh-paper-table'),thead=add(table,'thead',''),tr=add(thead,'tr','');
 const extraColumn=doc('custom_column');if(extraColumn)table.classList.add('bh-paper-extra');add(tr,'th','',doc('column_description')||'Description');if(extraColumn)add(tr,'th','',extraColumn);[['column_quantity','Qty'],['column_price','Unit price'],['column_amount','Amount']].forEach(([key,label])=>add(tr,'th','',doc(key)||label));
 const tbody=add(table,'tbody','');const calculated=calculate();
 const mode=$('bhTax').value,bps=scaled($('bhRate').value,2,10000)||0n;
 for(const row of lines.querySelectorAll('.bh-line')){
  const desc=row.querySelector('[data-description]').value,qText=row.querySelector('[data-qty]').value,q=scaled(qText,3,1000000),p=scaled(row.querySelector('[data-price]').value,2,1000000000),caption=taxCaption(itemTax(row,mode,bps));
  const r=add(tbody,'tr','');const cell=add(r,'td','');add(cell,'strong','',desc||'Item');const extra=row.querySelector('[data-detail]').value.trim();if(extra)add(cell,'div','bh-paper-detail',extra);if(caption)add(cell,'div','bh-paper-detail',caption);if(extraColumn)add(r,'td','',row.querySelector('[data-custom-value]').value);add(r,'td','',qText||'—');add(r,'td','',p===null?'—':money(p));
  if(q===null||p===null||q===0n){add(r,'td','','—');continue;}
  add(r,'td','',money(rounded(q*p,1000n)));
 }
 const sum=add(paper,'div','bh-paper-sum');
 const sumRow=(label,value,cls='')=>{const r=add(sum,'div',cls);add(r,'span','',label);add(r,'strong','',money(value));};
 if(!calculated.valid){add(sum,'p','','Check tax rates and discount before saving.');}
 else{
  if(calculated.discount>0n)sumRow('Discount applied',-calculated.discount);
  sumRow('Subtotal before tax',calculated.net);if(calculated.hasItemTax)sumRow('Item taxes',calculated.tax);else if(mode!=='none')sumRow('Tax ('+$('bhRate').value+'%'+(mode==='inclusive'?', included':'')+')',calculated.tax);
  sumRow(data.estimate?'Estimated total':'Total payable',calculated.total,'bh-paper-total');
 }
 if(!data.estimate&&doc('payment_instructions')){const n=add(paper,'div','bh-paper-notes');add(n,'small','','PAYMENT INSTRUCTIONS');add(n,'p','',doc('payment_instructions'));}
 const notes=$('bhNotes').value.trim();if(notes){const n=add(paper,'div','bh-paper-notes');add(n,'small','','NOTES');add(n,'p','',notes);}
 if(doc('footer')){const n=add(paper,'div','bh-paper-notes');add(n,'p','',doc('footer'));}
 add(paper,'footer','bh-paper-foot','Draft · for preview only');
}
previewBtn.setAttribute('aria-controls','bhPreviewPanel');previewBtn.setAttribute('aria-pressed','false');
function setPreview(open){
 if(open)renderPreview();
 editPanel.hidden=open;preview.hidden=!open;
 previewBtn.textContent=open?(data.estimate?'Edit estimate':'Edit invoice'):'Preview';
 previewBtn.setAttribute('aria-pressed',String(open));
 // Keep the original form mounted and all field values intact; no navigation or reload.
 if(open)preview.scrollIntoView({block:'nearest'});
}
previewBtn.addEventListener('click',()=>setPreview(preview.hidden));
editor.addEventListener('invalid',e=>{if(!preview.hidden)setPreview(false);if(e.target.id==='bhDiscountValue')$('bhDiscountPanel').open=true;if(e.target.matches('[data-line-tax-rate]'))e.target.closest('details').open=true;},true);
})();