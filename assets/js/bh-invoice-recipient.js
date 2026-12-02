(()=>{'use strict';
const status=document.getElementById('bhRecipientStatus'),paper=document.getElementById('bhRecipientPaper');
if(!status||!paper)return;
// The fragment is not transmitted in HTTP URLs or ordinary access logs.
const token=location.hash.slice(1);
if(!/^[a-f0-9]{64}$/.test(token)){status.textContent='This invoice link is incomplete. Ask the business for a new link.';return;}
fetch('business-invoice-share.php',{method:'POST',credentials:'omit',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({token})})
.then(async response=>{
 if(!response.ok){status.textContent='This invoice link is invalid, expired or has been revoked. Ask the business for a new link.';return;}
 const html=await response.text();
 // This is a fixed same-origin template, all invoice fields escaped server-side.
 paper.innerHTML=html;status.hidden=true;
}).catch(()=>{status.textContent='Could not open this invoice. Try again.';});
})();