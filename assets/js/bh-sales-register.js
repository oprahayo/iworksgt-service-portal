(()=>{'use strict';
for(const root of document.querySelectorAll('[data-bh-register]')){
 const rows=Array.from(root.querySelectorAll('[data-register-row]')),body=root.querySelector('[data-register-body]'),fields=Array.from(root.querySelectorAll('[data-filter]')),groups=Array.from(root.querySelectorAll('button[data-group]')),empty=root.querySelector('[data-register-empty]'),count=root.querySelector('[data-register-count]'),reset=root.querySelector('[data-filter-reset]'),sort=root.querySelector('[data-sort-date]');
 let group=root.dataset.default||'all',descending=true;
 function update(){const f=Object.fromEntries(fields.map(x=>[x.dataset.filter,x.value]));let n=0;const q=f.query.trim().toLowerCase();for(const r of rows){const d=r.dataset;const match=(group==='all'||d.group===group)&&(!f.customer||d.customer===f.customer)&&(!f.status||d.status===f.status)&&(!f.from||d.date>=f.from)&&(!f.to||d.date<=f.to)&&(!q||d.search.toLowerCase().includes(q));r.hidden=!match;if(match)n++;else for(const menu of r.querySelectorAll('details[open]'))menu.open=false;}const active=fields.filter(x=>x.value.trim()).length;root.querySelector('[data-filter-count]').textContent=String(active);reset.hidden=!active;empty.hidden=n!==0;count.textContent=n+' '+(n===1?'record':'records');for(const b of groups)b.setAttribute('aria-pressed',String(b.dataset.group===group));}
 function sortRows(){const sign=descending?-1:1;rows.sort((a,b)=>sign*a.dataset.date.localeCompare(b.dataset.date));for(const r of rows)body.append(r);sort.querySelector('i').className='bi '+(descending?'bi-arrow-down':'bi-arrow-up');sort.closest('th').setAttribute('aria-sort',descending?'descending':'ascending');}
 for(const f of fields)f.addEventListener(f.type==='search'?'input':'change',update);
 for(const b of groups)b.addEventListener('click',()=>{group=b.dataset.group;update();});
 reset.addEventListener('click',()=>{for(const f of fields)f.value='';update();});
 sort.addEventListener('click',()=>{descending=!descending;sortRows();});
 for(const m of root.querySelectorAll('.bh-register-menu'))m.addEventListener('toggle',()=>{if(m.open)for(const o of root.querySelectorAll('.bh-register-menu[open]'))if(o!==m)o.open=false;});
 document.addEventListener('pointerdown',e=>{for(const m of root.querySelectorAll('.bh-register-menu[open]'))if(!m.contains(e.target))m.open=false;});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')for(const m of root.querySelectorAll('.bh-register-menu[open]')){m.open=false;m.querySelector('summary').focus();}});
 sortRows();update();
}
})();