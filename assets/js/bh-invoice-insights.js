(()=>{'use strict';
const dataEl=document.getElementById('bhSalesData'),chart=document.getElementById('bhSalesChart'),period=document.getElementById('bhChartPeriod'),detail=document.getElementById('bhChartDetail');
const money=n=>'₦'+(Number(n)/100).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2});
if(dataEl&&chart&&period&&detail){
 const data=JSON.parse(dataEl.textContent);
 const make=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
 const tooltip=make('div','bh-chart-tooltip');tooltip.hidden=true;tooltip.setAttribute('aria-hidden','true');
 document.body.append(tooltip);
 let selected=null,pinned=false;
 function hide(){tooltip.hidden=true;selected=null;pinned=false;chart.querySelectorAll('.bh-month').forEach(x=>x.removeAttribute('data-selected'));}
 function position(){
  if(!selected||tooltip.hidden)return;
  const r=selected.getBoundingClientRect(),t=tooltip.getBoundingClientRect(),margin=8;
  const w=document.documentElement.clientWidth,h=document.documentElement.clientHeight;
  if(r.bottom<0||r.top>h||r.right<0||r.left>w){hide();return;}
  const x=Math.max(margin,Math.min(w-t.width-margin,r.right+8<=w-t.width-margin?r.right+8:r.left-t.width-8));
  const y=Math.max(margin,Math.min(h-t.height-margin,r.top+12));
  tooltip.style.left=x+'px';tooltip.style.top=y+'px';
 }
 function show(b,r){
  selected=b;chart.querySelectorAll('.bh-month').forEach(x=>x.removeAttribute('data-selected'));b.dataset.selected='true';
  const label=r.label+': Invoiced '+money(r.invoiced)+'; Received '+money(r.received);
  detail.textContent=label;
  tooltip.replaceChildren(make('strong','bh-tooltip-month',r.label));
  for(const [cls,name,amount] of [['bh-key-sales','Invoiced',r.invoiced],['bh-key-paid','Received',r.received]]){
   const line=make('div','bh-tooltip-row'),key=make('span','bh-key '+cls),text=make('span','',name),val=make('strong','',money(amount));
   line.append(key,text,val);tooltip.append(line);
  }
  tooltip.hidden=false;position();
 }
 function render(){
  hide();
  const rows=data.slice(-Number(period.value)),max=Math.max(1,...rows.flatMap(r=>[r.invoiced,r.received]));
  chart.replaceChildren();chart.style.setProperty('--months',rows.length);
  detail.textContent='Hover or tap a month to view exact amounts.';
  rows.forEach((r,i)=>{
   const b=make('button','bh-month');b.type='button';
   b.setAttribute('aria-label',r.label+': Invoiced '+money(r.invoiced)+'; Received '+money(r.received));
   const bars=make('span','bh-bars');
   for(const [cls,amount] of [['bh-bar-sales',r.invoiced],['bh-bar-paid',r.received]]){
    const bar=make('span','bh-bar '+cls);bar.style.height=(amount/max*100)+'%';bars.append(bar);
   }
   b.append(bars,make('span','bh-month-label',r.label));
   b.addEventListener('pointerenter',e=>{if(e.pointerType==='mouse'&&!pinned)show(b,r);});
   b.addEventListener('pointerleave',()=>{if(!pinned&&document.activeElement!==b&&selected===b)hide();});
   b.addEventListener('focus',()=>show(b,r));
   b.addEventListener('blur',()=>{if(!pinned&&selected===b)hide();});
   b.addEventListener('click',()=>{if(pinned&&selected===b){hide();return;}pinned=true;show(b,r);});
   b.addEventListener('keydown',e=>{if(e.key==='Escape'){hide();return;}if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();pinned=false;chart.children[Math.max(0,Math.min(rows.length-1,i+(e.key==='ArrowRight'?1:-1)))]?.focus();}});
   chart.append(b);
  });
 }
 document.addEventListener('pointerdown',e=>{if(!chart.contains(e.target))hide();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')hide();});
 window.addEventListener('resize',position);
 window.addEventListener('scroll',position,{capture:true,passive:true});
 period.addEventListener('change',render);render();
}
const search=document.getElementById('bhInvoiceSearch'),filter=document.getElementById('bhInvoiceFilter'),empty=document.getElementById('bhInvoiceNoMatch');
if(search&&filter&&empty){
 const rows=[...document.querySelectorAll('[data-invoice-status]')];
 const update=()=>{let count=0;const q=search.value.trim().toLowerCase();rows.forEach(r=>{const visible=r.dataset.invoiceSearch.toLowerCase().includes(q)&&(!filter.value||r.dataset.invoiceStatus===filter.value);r.hidden=!visible;if(visible)count++;});empty.hidden=count!==0;};
 search.addEventListener('input',update);filter.addEventListener('change',update);
}
})();