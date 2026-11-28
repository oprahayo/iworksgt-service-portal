
(function(){
 const root=document.getElementById('iwMobilePush');if(!root)return;
 const button=root.querySelector('button'),test=root.querySelector('[data-push-test]'),status=root.querySelector('[role=status]');let config,reg;
 const endpoint='/push-subscription.php';
 const report=msg=>{status.textContent=msg;};
 async function request(action,sub){
   const body=new URLSearchParams({csrf_token:root.dataset.csrf,action});
   if(sub)body.set('subscription',JSON.stringify(sub));
   const r=await fetch(endpoint,{method:'POST',credentials:'same-origin',body,cache:'no-store'});
   const d=await r.json();if(!r.ok||!d.success)throw new Error(d.message||'Could not update alerts');
 }
 async function init(){
   try{
     const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store'});config=await response.json();
     if(!response.ok||!config.success)return;
     if(!config.available&&!config.registered)return;
     root.hidden=false;
     if(!('serviceWorker' in navigator)||!('PushManager' in window)||!('Notification' in window)){
       report('On iPhone, use Safari → Share → Add to Home Screen, then open iWorks from the Home Screen. On other devices use a supported browser.');return;
     }
     if(!config.available){button.textContent='Disable alerts on this device';button.disabled=false;return;}
     reg=await navigator.serviceWorker.register('/portal-sw.js',{scope:'/'});
     await navigator.serviceWorker.ready;
     test.hidden=!(config.can_test&&config.registered);button.disabled=false;button.textContent=config.registered?'Disable phone alerts':'Enable phone alerts';
     report(config.registered?'Phone alerts enabled for this sign-in.':'Receive updates even when the portal is closed, subject to your phone settings.');
   }catch(_){report('Background alerts are temporarily unavailable. Your inbox and email still work.');}
 }
 button.addEventListener('click',async()=>{
   button.disabled=true;
   try{
     if(config.registered){
       await request('disable');
       const active=reg||await navigator.serviceWorker.getRegistration('/');
       const sub=active&&await active.pushManager.getSubscription();if(sub)await sub.unsubscribe();
       config.registered=false;test.hidden=true;button.textContent='Enable phone alerts';report('Phone alerts disabled for this sign-in.');return;
     }
     if(!config.available||!reg)return;
     const permission=await Notification.requestPermission();
     if(permission!=='granted'){report('Permission not granted. Check your browser or phone notification settings.');return;}
     const encoded=config.public_key.replace(/-/g,'+').replace(/_/g,'/');
     const key=Uint8Array.from(atob(encoded+'='.repeat((4-encoded.length%4)%4)),c=>c.charCodeAt(0));
     let sub=await reg.pushManager.getSubscription();
     const isNew=!sub;if(!sub)sub=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key});
     try{await request('subscribe',sub.toJSON());}catch(e){if(isNew)await sub.unsubscribe().catch(()=>{});throw e;}
     config.registered=true;test.hidden=!config.can_test;button.textContent='Disable phone alerts';report('Phone alerts enabled. New updates will appear on this device.');
     try{localStorage.removeItem('iw-foreground-alerts-'+root.dataset.user);}catch(_){}
   }catch(e){report(e.message||'Could not update alerts.');}finally{button.disabled=false;}
 });
 test.addEventListener('click',async()=>{test.disabled=true;try{await request('test');report('Test queued. Close the portal and check your phone notifications.');}catch(e){report(e.message);}finally{test.disabled=false;}});
 init();
})();
