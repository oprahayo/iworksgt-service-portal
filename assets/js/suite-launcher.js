(()=>{'use strict';
const splash=document.getElementById('iwAppSplash');
if(splash){
 const app=splash.dataset.app||'', key='iw-app-splash-v2:'+splash.dataset.scope;
 let previous='';try{previous=sessionStorage.getItem(key)||'';sessionStorage.setItem(key,app);}catch(_){previous=app;}
 if(app&&app!==previous&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){
  splash.hidden=false;const finish=()=>{splash.hidden=true;};splash.addEventListener('animationend',finish,{once:true});window.setTimeout(finish,850);
 }
 window.addEventListener('pageshow',e=>{if(e.persisted)splash.hidden=true;});
}
const localNav=document.querySelector('[data-iw-invoice-navigation]');
if(localNav){const desktop=window.matchMedia('(min-width: 768px)');const sync=()=>{localNav.open=desktop.matches;};sync();desktop.addEventListener('change',sync);}
const root=document.getElementById('iwSuite');if(!root)return;
const trigger=root.querySelector('summary'),panel=root.querySelector('.iw-suite-panel'),edit=root.querySelector('.iw-suite-edit'),favorites=root.querySelector('[data-suite-group=favorites]'),more=root.querySelector('[data-suite-group=more]'),empty=root.querySelector('.iw-suite-empty');
const mobile=document.querySelector('[data-iw-open-apps]');
if(mobile)mobile.addEventListener('click',e=>{e.preventDefault();root.open=!root.open;if(root.open){position();panel.querySelector('.iw-suite-close').focus({preventScroll:true});}});
const tiles=Array.from(root.querySelectorAll('[data-app]'));const valid=new Set(tiles.map(t=>t.dataset.app));
const key='iw-suite-favorites-v1:'+root.dataset.scope;
let selected=new Set(tiles.filter(t=>t.dataset.default==='1').map(t=>t.dataset.app));
try{const saved=JSON.parse(localStorage.getItem(key));if(Array.isArray(saved))selected=new Set(saved.filter(v=>typeof v==='string').map(v=>['customers','products','statements','estimates','reminders','branding','recurring'].includes(v)?'invoice':v==='launch'?'new':v).filter(v=>valid.has(v)));}catch(e){}
function render(){
 for(const tile of tiles){const active=selected.has(tile.dataset.app),pin=tile.querySelector('.iw-suite-pin'),name=tile.querySelector('.iw-suite-label').textContent;const group=active?favorites:more;group.append(tile);pin.setAttribute('aria-pressed',String(active));pin.setAttribute('aria-label',(active?'Remove ':'Add ')+name+(active?' from favorites':' to favorites'));pin.firstElementChild.className='bi '+(active?'bi-star-fill':'bi-star');}
 empty.hidden=selected.size!==0;
 const noMore=more.childElementCount===0;more.hidden=noMore;root.querySelector('.iw-suite-all-title').hidden=noMore;
}
function editing(on){root.toggleAttribute('data-editing',on);edit.setAttribute('aria-pressed',String(on));edit.querySelector('span').textContent=on?'Done':'Edit';for(const tile of tiles)tile.querySelector('.iw-suite-pin').hidden=!on;}
function position(){if(!root.open)return;const rect=trigger.getBoundingClientRect();const top=Math.max(8,rect.bottom+8);panel.style.setProperty('--iw-suite-top',top+'px');panel.style.setProperty('--iw-suite-right',Math.max(10,Math.min(innerWidth-rect.right,innerWidth-panel.offsetWidth-10))+'px');panel.style.setProperty('--iw-suite-height',Math.max(100,innerHeight-top-12)+'px');}
function close(focus=false){root.open=false;editing(false);if(focus)trigger.focus();}
for(const tile of tiles){const pin=tile.querySelector('.iw-suite-pin');pin.addEventListener('click',()=>{const id=tile.dataset.app;if(selected.has(id))selected.delete(id);else selected.add(id);try{localStorage.setItem(key,JSON.stringify([...selected]));}catch(e){}render();pin.focus();});}
edit.addEventListener('click',()=>editing(!root.hasAttribute('data-editing')));
root.querySelector('.iw-suite-close').addEventListener('click',()=>close(true));
root.addEventListener('toggle',()=>{if(mobile)mobile.setAttribute('aria-expanded',String(root.open));if(root.open){position();for(const d of document.querySelectorAll('details[data-iw-account-menu][open]'))d.open=false;}else editing(false);});
document.addEventListener('pointerdown',e=>{if(root.open&&!root.contains(e.target)&&!(mobile&&mobile.contains(e.target)))close();});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&root.open){e.preventDefault();close(true);}});
window.addEventListener('resize',position,{passive:true});
window.addEventListener('scroll',position,{passive:true});
render();
})();
