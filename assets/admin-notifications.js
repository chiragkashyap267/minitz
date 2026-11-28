(() => {
 let busy=false;
 const update=count=>{
  document.querySelectorAll('[data-cancel-count]').forEach(el=>{el.textContent=String(count);el.hidden=count===0;el.setAttribute('aria-label',`${count} pending cancellation requests`);});
  document.querySelectorAll('[data-cancel-indicator]').forEach(el=>{el.hidden=count===0;});
 };
 const check=async()=>{
  if(busy||document.hidden)return;busy=true;
  try{const ids=[...new Set([...document.querySelectorAll('[data-admin-order-status]')].map(el=>el.dataset.adminOrderStatus))].slice(0,30);
   const query=ids.length?'?'+new URLSearchParams({order_ids:ids.join(',')}):'';
   const response=await fetch('/admin/notifications'+query,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
   if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))return;
   const data=await response.json();if(Number.isSafeInteger(data.pending_cancellations)&&data.pending_cancellations>=0)update(data.pending_cancellations);
   if(Array.isArray(data.orders))data.orders.forEach(order=>{if(!Number.isSafeInteger(order.id))return;const status=document.querySelector(`[data-admin-order-status="${order.id}"]`),details=document.querySelector(`[data-admin-refund-details="${order.id}"]`);if(status&&typeof order.html==='string')status.innerHTML=order.html;if(details&&typeof order.refund_html==='string')details.innerHTML=order.refund_html;});
  }catch{}finally{busy=false;}
 };
 check();
 window.setInterval(check,30000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)check();});
})();
