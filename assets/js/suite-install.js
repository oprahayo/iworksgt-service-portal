(()=>{'use strict';
const button=document.getElementById('iwInstallApp'),help=document.getElementById('iwInstallHelp');
if(!button||!help)return;
const standalone=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
let promptEvent=null;
function refresh(){button.toggleAttribute('data-ready',!standalone());if(standalone())help.hidden=true;}
refresh();
window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();promptEvent=event;refresh();});
window.addEventListener('appinstalled',()=>{promptEvent=null;button.removeAttribute('data-ready');help.hidden=true;});
button.addEventListener('click',async()=>{
 if(promptEvent){const event=promptEvent;promptEvent=null;try{await event.prompt();await event.userChoice;}catch(_){}refresh();return;}
 help.textContent=/iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)?'In Safari, tap Share, then Add to Home Screen. Open iWorks from your Home Screen.':'Open your browser menu and choose Install app or Add to Home Screen, if available.';
 help.hidden=!help.hidden;
});
// Reuse the existing notification-only worker. Never cache private portal pages.
if('serviceWorker' in navigator&&window.isSecureContext){
 window.addEventListener('load',()=>navigator.serviceWorker.register('/portal-sw.js',{scope:'/'}).catch(()=>{}),{once:true});
}
})();