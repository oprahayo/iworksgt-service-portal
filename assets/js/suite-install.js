(()=>{'use strict';
const standalone=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
const button=document.getElementById('iwInstallApp'),help=document.getElementById('iwInstallHelp');
let promptEvent=null,installed=standalone();
function refresh(){if(button)button.toggleAttribute('data-ready',!installed&&!standalone());if(help&&(installed||standalone()))help.hidden=true;}
function instructions(){
 if(!help)return;
 const apple=/iPhone|iPad|iPod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 help.textContent=apple?'Open this portal in Safari. Tap Share, then Add to Home Screen. If shown, enable Open as Web App, then tap Add. Launch iWorks from its new icon.':'Open the browser menu and choose Install app or Add to Home Screen. If an old iWorks shortcut is broken, remove it and add it again.';
 help.hidden=false;
}
refresh();
window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();promptEvent=event;refresh();});
window.addEventListener('appinstalled',()=>{installed=true;promptEvent=null;refresh();});
if(button&&help)button.addEventListener('click',async()=>{
 if(!promptEvent){if(help.hidden)instructions();else help.hidden=true;return;}
 const event=promptEvent;promptEvent=null;button.disabled=true;
 try{await event.prompt();const choice=await event.userChoice;if(choice.outcome==='accepted'){installed=true;}else instructions();}catch(_){instructions();}finally{button.disabled=false;refresh();}
});
// Notification-only worker. Never cache authenticated HTML, invoices or requests.
if('serviceWorker' in navigator&&window.isSecureContext&&(location.hostname==='portal.iworksgt.com'||location.hostname==='localhost'||location.hostname==='127.0.0.1')){
 const register=()=>navigator.serviceWorker.register('/portal-sw.js',{scope:'/'}).catch(()=>{});
 if(document.readyState==='complete')register();else window.addEventListener('load',register,{once:true});
}
})();