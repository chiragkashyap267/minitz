(() => {
 let busy=false;
 const update=count=>{
  document.querySelectorAll('[data-cancel-count]').forEach(el=>{el.textContent=String(count);el.hidden=count===0;el.setAttribute('aria-label',`${count} pending cancellation requests`);});
  document.querySelectorAll('[data-cancel-indicator]').forEach(el=>{el.hidden=count===0;});
 };
 const check=async()=>{
  if(busy||document.hidden)return;busy=true;
  try{const response=await fetch('/admin/notifications',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))return;
   const data=await response.json();if(Number.isSafeInteger(data.pending_cancellations)&&data.pending_cancellations>=0)update(data.pending_cancellations);
  }catch{}finally{busy=false;}
 };
 window.setInterval(check,30000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
