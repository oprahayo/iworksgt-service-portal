<?php
// Only a server-issued marker for this authenticated customer can show this.
$iwWelcomeUser = current_user();
$iwWelcome = ($iwWelcomeUser['role'] ?? '') === 'client'
    && !empty($iwWelcomeUser['email_verified_at'])
    && (int) ($_SESSION['iw_new_client_welcome'] ?? 0) > 0
    && (int) $_SESSION['iw_new_client_welcome'] === (int) $iwWelcomeUser['id'];
if ($iwWelcome):
    unset($_SESSION['iw_new_client_welcome']);
?>
<div class="iw-welcome" id="iwFirstWelcome" role="status">
  <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
  <div><strong>Welcome to iWorks<?= !empty($iwWelcomeUser['first_name']) ? ', '.e((string)$iwWelcomeUser['first_name']) : '' ?>!</strong><p>Your account is ready. Choose a service below to get started.</p></div>
  <button type="button" aria-label="Dismiss welcome" id="iwDismissWelcome"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
</div>
<script>
(function(){
  const welcome=document.getElementById('iwFirstWelcome');
  const dismiss=document.getElementById('iwDismissWelcome');
  if(!welcome||!dismiss)return;
  let confetti=null;
  function clear(){if(confetti){confetti.remove();confetti=null;}}
  dismiss.addEventListener('click',function(){clear();welcome.remove();});
  if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
  const colors=['#f58220','#ffb56b','#d34e0b','#ffc857','#27313c','#fce0bd'];
  confetti=document.createElement('div');confetti.className='iw-confetti';confetti.setAttribute('aria-hidden','true');
  const count=window.innerWidth<600?42:72;
  for(let n=0;n<count;n++){
    const bit=document.createElement('i');
    const props={'--x':Math.random()*100+'%','--w':(4+Math.random()*5)+'px','--h':(10+Math.random()*12)+'px','--c':colors[n%colors.length],'--t':(1.6+Math.random()*.9)+'s','--d':Math.random()*.3+'s','--dx':(Math.random()*150-75)+'px','--r':(360+Math.random()*540)+'deg'};
    Object.keys(props).forEach(key=>bit.style.setProperty(key,props[key]));
    confetti.appendChild(bit);
  }
  document.body.appendChild(confetti);
  window.setTimeout(clear,3000);
})();
</script>
<?php endif; ?>
