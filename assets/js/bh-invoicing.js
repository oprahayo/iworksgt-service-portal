(()=>{'use strict';
const dataEl=document.getElementById('bhInvData');if(!dataEl)return;
const data=JSON.parse(dataEl.textContent),$=id=>document.getElementById(id);
const dialog=$('bhQuickDialog'),quick=$('bhQuickForm');let afterSave=null,priorFocus=null;
const money=n=>'₦'+(Number(n)/100).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2});
function openQuick(kind,callback){
 priorFocus=document.activeElement;afterSave=callback;quick.reset();$('bhQuickError').textContent='';
 $('bhQuickAction').value=kind==='customer'?'add_customer':'add_item';
 $('bhQuickTitle').textContent=kind==='customer'?'Add customer':'Add item';
 $('bhQuickContacts').hidden=kind!=='customer';$('bhQuickPrice').hidden=kind==='customer';
 $('bhQuickPhone').disabled=kind!=='customer';$('bhQuickEmail').disabled=kind!=='customer';
 $('bhQuickAmount').disabled=kind==='customer';$('bhQuickAmount').required=kind!=='customer';
 dialog.showModal();$('bhQuickName').focus();
}
$('bhQuickClose').addEventListener('click',()=>dialog.close());
dialog.addEventListener('close',()=>{if(priorFocus&&priorFocus.isConnected)priorFocus.focus();});
quick.addEventListener('submit',async e=>{
 e.preventDefault();const button=quick.querySelector('button[type=submit]');button.disabled=true;$('bhQuickError').textContent='';
 try{const response=await fetch(data.url,{method:'POST',credentials:'same-origin',body:new FormData(quick)});const result=await response.json();if(!response.ok||!result.ok)throw new Error(result.message||'Could not save.');const cb=afterSave;dialog.close();if(cb)cb(result.record);}
 catch(err){$('bhQuickError').textContent=err.message||'Could not save.';}finally{button.disabled=false;}
});
document.querySelectorAll('[data-bh-open=customer]').forEach(b=>b.addEventListener('click',()=>openQuick('customer',()=>location.reload())));
const editor=$('bhEditor');if(!editor)return;
const initial=data.initial||{},customers=data.customers,items=data.items,lines=$('bhLines');let seq=0;
function choose(input,hidden,record,extra){input.value=record.name;hidden.value=String(record.id);input.setCustomValidity('');if(extra)extra(record);input.dispatchEvent(new Event('change',{bubbles:true}));}
function picker(input,hidden,results,records,kind,extra){
 function display(){
  results.replaceChildren();const q=input.value.trim().toLowerCase();
  const matches=records.filter(r=>[r.name,r.phone,r.email].filter(Boolean).join(' ').toLowerCase().includes(q)).slice(0,30);
  function opt(label,detail,action){const b=document.createElement('button');b.type='button';b.textContent=label;if(detail){const s=document.createElement('small');s.textContent=detail;b.append(s);}b.addEventListener('click',()=>{results.hidden=true;action();});results.append(b);}
  matches.forEach(r=>opt(r.name,kind==='item'?money(r.unit_minor):[r.phone,r.email].filter(Boolean).join(' · '),()=>choose(input,hidden,r,extra)));
  opt('+ Add '+kind,'',()=>{const typed=input.value;openQuick(kind,r=>{records.push(r);choose(input,hidden,r,extra);results.hidden=true;});$('bhQuickName').value=typed;});results.hidden=false;
 }
 input.addEventListener('focus',display);
 input.addEventListener('input',()=>{hidden.value='';input.setCustomValidity('');display();});
 input.addEventListener('keydown',e=>{if(e.key==='Escape')results.hidden=true;if(e.key==='ArrowDown'&&!results.hidden){e.preventDefault();results.querySelector('button')?.focus();}});
 input.closest('.bh-picker').addEventListener('focusout',e=>{if(!e.currentTarget.contains(e.relatedTarget))results.hidden=true;});
 document.addEventListener('pointerdown',e=>{if(!input.closest('.bh-picker').contains(e.target))results.hidden=true;});
}
const customerInput=$('bhCustomerSearch'),customerId=$('bhCustomerId');
const initialCustomer=customers.find(c=>String(c.id)===String(initial.customer_id));if(initialCustomer)choose(customerInput,customerId,initialCustomer);
picker(customerInput,customerId,$('bhCustomerResults'),customers,'customer');
function scaled(s,d,max){const v=String(s).trim();if(!new RegExp('^\\d{1,12}(?:\\.\\d{1,'+d+'})?$').test(v))return null;const [a,b='']=v.split('.');const n=BigInt(a)*10n**BigInt(d)+BigInt(b.padEnd(d,'0'));return n<=BigInt(max)?n:null;}
function rounded(n,d){return (n+d/2n)/d;}
function totals(){
 let net=0n,tax=0n,total=0n;const mode=$('bhTax').value,bps=scaled($('bhRate').value,2,10000)||0n;
 for(const row of lines.querySelectorAll('.bh-line')){
  const q=scaled(row.querySelector('[data-qty]').value,3,1000000),p=scaled(row.querySelector('[data-price]').value,2,1000000000);
  if(q===null||p===null||q===0n){row.querySelector('output').textContent='—';continue;}
  const g=rounded(q*p,1000n),t=mode==='none'?0n:rounded(g*bps,mode==='inclusive'?10000n+bps:10000n),n=mode==='inclusive'?g-t:g;
  net+=n;tax+=t;total+=n+t;row.querySelector('output').textContent=money(n+t);
 }
 $('bhNet').textContent=money(net);$('bhTaxTotal').textContent=money(tax);$('bhTotal').textContent=money(total);
}
function addLine(record={}){
 if(lines.children.length>=50)return;const idx=seq++,row=document.createElement('div');row.className='bh-line';
 row.innerHTML='<div class="bh-picker"><label>Item</label><input class="form-control" data-description autocomplete="off" placeholder="Search or type description" required><input type="hidden" data-item><div class="bh-results" hidden></div></div><div><label>Qty</label><input class="form-control" data-qty inputmode="decimal" aria-label="Quantity" required></div><div><label>Price (₦)</label><input class="form-control" data-price inputmode="decimal" aria-label="Unit price" required></div><div class="bh-line-amount"><label>Amount</label><output>₦0.00</output></div><button class="bh-remove" type="button" aria-label="Remove item"><i class="bi bi-x-lg"></i></button>';
 const desc=row.querySelector('[data-description]'),item=row.querySelector('[data-item]'),qty=row.querySelector('[data-qty]'),price=row.querySelector('[data-price]');
 for(const [el,key,val] of [[desc,'description',record.description||''],[item,'item_id',record.item_id||''],[qty,'quantity',record.quantity||'1'],[price,'price',record.price||'0.00']]){el.name='lines['+idx+']['+key+']';el.value=val;}
 desc.setAttribute('aria-label','Item description');desc.maxLength=300;
 picker(desc,item,row.querySelector('.bh-results'),items,'item',r=>{price.value=(Number(r.unit_minor)/100).toFixed(2);totals();});
 row.querySelector('.bh-remove').addEventListener('click',()=>{row.remove();if(!lines.children.length)addLine();totals();editor.dispatchEvent(new Event('change',{bubbles:true}));});
 lines.append(row);totals();
}
(initial.lines?.length?initial.lines:[{}]).forEach(addLine);
$('bhAddLine').addEventListener('click',()=>{addLine();lines.lastElementChild.querySelector('[data-description]').focus();editor.dispatchEvent(new Event('change',{bubbles:true}));});
editor.addEventListener('input',totals);editor.addEventListener('change',totals);
function setDue(){
 const term=$('bhTerm').value,issue=$('bhIssue').value;
 if(term!=='custom'&&issue){const date=new Date(issue+'T12:00:00Z');if(!isNaN(date)){date.setUTCDate(date.getUTCDate()+Number(term));$('bhDue').value=date.toISOString().slice(0,10);}}
 document.querySelectorAll('[data-term]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.term===term)));
}
document.querySelectorAll('[data-term]').forEach(b=>b.addEventListener('click',()=>{$('bhTerm').value=b.dataset.term;setDue();editor.dispatchEvent(new Event('change',{bubbles:true}));}));
$('bhIssue').addEventListener('change',setDue);$('bhDue').addEventListener('change',()=>{$('bhTerm').value='custom';setDue();});setDue();
// Autosave only a previously saved draft. No browser/localStorage copies of customer data.
const savedId=Number(initial.draft_id||0),state=$('bhSaveState'),saveBtn=$('bhSaveBtn');
let dirty=false,busy=false,conflict=Boolean(initial.conflict),timer=null,generation=0,submitting=false;
const reviewLink=$('bhReviewLink');
if(reviewLink)reviewLink.addEventListener('click',e=>{if(dirty||busy||conflict){e.preventDefault();state.textContent='Save changes before reviewing';}});
if(conflict){saveBtn.disabled=true;state.textContent='Changed elsewhere — reopen draft';}
function validDraft(){
 if(!customerId.value||!$('bhIssue').value||!$('bhDue').value||$('bhDue').value<$('bhIssue').value)return false;
 if(scaled($('bhRate').value,2,10000)===null)return false;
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
window.addEventListener('beforeunload',e=>{if(!submitting&&(dirty||busy)){e.preventDefault();e.returnValue='';}});
if(initial.draft_id&&document.querySelector('.bh-inv .alert-danger')){dirty=true;if(!conflict)state.textContent='Review unsaved changes';}
// Live preview uses text nodes only; financial calculation mirrors integer server rounding.
const preview=$('bhPreviewDialog'),paper=$('bhPaper'),template=$('bhPreviewTemplate');
const brand=data.brand||{};
template.value=['professional','merchandise','minimal'].includes(brand.template)?brand.template:'professional';
const add=(parent,tag,cls,value)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(value!==undefined)el.textContent=String(value);parent.append(el);return el;};
function renderPreview(){
 paper.replaceChildren();paper.dataset.template=template.value;
 paper.style.setProperty('--bh-accent',/^#[0-9a-f]{6}$/i.test(brand.color||'')?brand.color:'#EA580C');
 const header=add(paper,'header','bh-paper-header');const identity=add(header,'div','bh-paper-identity');
 if(typeof brand.logo==='string'&&brand.logo.length<=800000&&/^[A-Za-z0-9+/]+={0,2}$/.test(brand.logo)){const logo=add(identity,'img','bh-paper-logo');logo.src='data:image/png;base64,'+brand.logo;logo.alt='';logo.style.maxWidth='170px';logo.style.maxHeight='65px';logo.style.objectFit='contain';logo.style.objectPosition='left';}
 add(identity,'span','bh-paper-brand',brand.name||'Your business');add(identity,'small','','NGN · Nigerian naira');
 const heading=add(header,'div','bh-paper-heading');add(heading,'strong','','INVOICE');add(heading,'small','','DRAFT');
 const meta=add(paper,'div','bh-paper-meta');const bill=add(meta,'div','');add(bill,'small','','BILL TO');
 const selected=customers.find(c=>String(c.id)===customerId.value);
 add(bill,'strong','',selected?.name||'Select customer');
 if(selected?.email)add(bill,'span','',selected.email);if(selected?.phone)add(bill,'span','',selected.phone);
 const dates=add(meta,'div','bh-paper-dates');add(dates,'small','','INVOICE DATE');add(dates,'span','',$('bhIssue').value||'—');add(dates,'small','','DUE DATE');add(dates,'span','',$('bhDue').value||'—');
 const table=add(paper,'table','bh-paper-table'),thead=add(table,'thead',''),tr=add(thead,'tr','');
 ['Description','Qty','Unit price','Amount'].forEach(label=>add(tr,'th','',label));
 const tbody=add(table,'tbody','');let net=0n,tax=0n,total=0n;
 const mode=$('bhTax').value,bps=scaled($('bhRate').value,2,10000)||0n;
 for(const row of lines.querySelectorAll('.bh-line')){
  const desc=row.querySelector('[data-description]').value,qText=row.querySelector('[data-qty]').value,q=scaled(qText,3,1000000),p=scaled(row.querySelector('[data-price]').value,2,1000000000);
  const r=add(tbody,'tr','');add(r,'td','',desc||'Item');add(r,'td','',qText||'—');add(r,'td','',p===null?'—':money(p));
  if(q===null||p===null||q===0n){add(r,'td','','—');continue;}
  const g=rounded(q*p,1000n),t=mode==='none'?0n:rounded(g*bps,mode==='inclusive'?10000n+bps:10000n),n=mode==='inclusive'?g-t:g;
  net+=n;tax+=t;total+=n+t;add(r,'td','',money(g));
 }
 const sum=add(paper,'div','bh-paper-sum');
 const sumRow=(label,value,cls='')=>{const r=add(sum,'div',cls);add(r,'span','',label);add(r,'strong','',money(value));};
 sumRow('Subtotal before tax',net);if(mode!=='none')sumRow('Tax ('+$('bhRate').value+'%'+(mode==='inclusive'?', included':'')+')',tax);
 sumRow('Total payable',total,'bh-paper-total');
 const notes=$('bhNotes').value.trim();if(notes){const n=add(paper,'div','bh-paper-notes');add(n,'small','','NOTES');add(n,'p','',notes);}
 add(paper,'footer','bh-paper-foot','Draft · for preview only');
}
$('bhPreviewBtn').addEventListener('click',()=>{renderPreview();preview.showModal();});
template.addEventListener('change',renderPreview);
$('bhPreviewClose').addEventListener('click',()=>preview.close());
$('bhPreviewEdit').addEventListener('click',()=>preview.close());
preview.addEventListener('close',()=>$('bhPreviewBtn').focus());
})();