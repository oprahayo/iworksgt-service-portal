(()=>{'use strict';
const dataEl=document.getElementById('bhSalesData'),chart=document.getElementById('bhSalesChart'),period=document.getElementById('bhChartPeriod'),detail=document.getElementById('bhChartDetail');
const money=n=>'₦'+(Number(n)/100).toLocaleString('en-NG',{minimumFractionDigits:2,maximumFractionDigits:2});
if(dataEl&&chart&&period&&detail){
 const data=JSON.parse(dataEl.textContent);
 const make=(tag,cls,text)=>{const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;};
 function render(){
  const rows=data.slice(-Number(period.value)),max=Math.max(1,...rows.flatMap(r=>[r.invoiced,r.received]));
  chart.replaceChildren();chart.style.setProperty('--months',rows.length);
  detail.textContent='Select or hover over a month to see the amounts.';
  rows.forEach(r=>{
   const b=make('button','bh-month');b.type='button';
   const label=r.label+': Invoiced '+money(r.invoiced)+'; Received '+money(r.received);
   b.setAttribute('aria-label',label);b.title=label;
   const bars=make('span','bh-bars');
   for(const [cls,amount] of [['bh-bar-sales',r.invoiced],['bh-bar-paid',r.received]]){
    const bar=make('span','bh-bar '+cls);bar.style.height=(amount/max*100)+'%';bars.append(bar);
   }
   b.append(bars,make('span','bh-month-label',r.label));
   const show=()=>{detail.textContent=label;chart.querySelectorAll('.bh-month').forEach(x=>x.removeAttribute('data-selected'));b.dataset.selected='true';};
   for(const type of ['pointerenter','focus','click'])b.addEventListener(type,show);
   chart.append(b);
  });
 }
 period.addEventListener('change',render);render();
}
const search=document.getElementById('bhInvoiceSearch'),filter=document.getElementById('bhInvoiceFilter'),empty=document.getElementById('bhInvoiceNoMatch');
if(search&&filter&&empty){
 const rows=[...document.querySelectorAll('[data-invoice-status]')];
 const update=()=>{let count=0;const q=search.value.trim().toLowerCase();rows.forEach(r=>{const visible=r.dataset.invoiceSearch.toLowerCase().includes(q)&&(!filter.value||r.dataset.invoiceStatus===filter.value);r.hidden=!visible;if(visible)count++;});empty.hidden=count!==0;};
 search.addEventListener('input',update);filter.addEventListener('change',update);
}
})();