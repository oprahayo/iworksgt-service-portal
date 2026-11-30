
/* Notification-only worker: no request interception or private page caching. */
self.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('push',event=>{
 event.waitUntil(self.registration.showNotification('iWorks Global',{
  body:'You have a new portal update. Open iWorks to view it.',
  icon:'/assets/branding/iworks-favicon-180.png',tag:'iworks-portal-update',
  data:{path:'/index.php?page=notifications'}
 }));
});
self.addEventListener('notificationclick',event=>{
 event.notification.close();
 const target=new URL('/index.php?page=notifications',self.location.origin).href;
 event.waitUntil((async()=>{
   const windows=await self.clients.matchAll({type:'window',includeUncontrolled:true});
   const existing=windows.find(w=>w.url===target);
   if(existing)return existing.focus();
   return self.clients.openWindow(target);
 })());
});
