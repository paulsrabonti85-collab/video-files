(function(){
  const btn=document.getElementById('dmNotificationButton'),panel=document.getElementById('dmNotificationPanel'),list=document.getElementById('dmNotificationList'),badge=document.getElementById('dmNotificationBadge');
  if(!btn||!panel||!list)return;
  const key='dm_notifications_seen_v1'; let seen=0,latest=0,items=[];
  try{seen=parseInt(localStorage.getItem(key)||'0',10)||0;}catch(e){}
  function escapeHtml(s){return String(s||'').replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
  function render(){
    if(!items.length){list.innerHTML='<p class="dm-notification-empty">এখনো কোনো notification নেই।</p>';badge.hidden=true;return;}
    const unread=items.filter(x=>parseInt(x.id,10)>seen).length; badge.textContent=unread>99?'99+':String(unread);badge.hidden=unread===0;
    list.innerHTML=items.map(x=>'<a class="dm-notification-item '+(parseInt(x.id,10)>seen?'is-new':'')+'" href="'+escapeHtml(x.url||'#')+'"><span class="dm-notification-kind">'+escapeHtml(x.kind==='video'?'NEW VIDEO':'ANNOUNCEMENT')+'</span><strong>'+escapeHtml(x.title)+'</strong><p>'+escapeHtml(x.message)+'</p><small>'+escapeHtml(x.created_at)+'</small></a>').join('');
  }
  async function load(){try{const r=await fetch('notifications.php?since=0',{credentials:'same-origin',cache:'no-store'});const j=await r.json();if(j&&j.success){items=j.items||[];latest=parseInt(j.latest_id||0,10)||latest;render();const newest=items[0];if(newest&&parseInt(newest.id,10)>seen){if(seen>0&&'Notification' in window&&Notification.permission==='granted'){try{new Notification(newest.title,{body:newest.message,icon:'assets/favicon.png'});}catch(e){}}}}}catch(e){}}
  btn.addEventListener('click',async function(){panel.hidden=!panel.hidden;if(!panel.hidden){if('Notification' in window&&Notification.permission==='default'){try{await Notification.requestPermission();}catch(e){}} if(latest){seen=latest;try{localStorage.setItem(key,String(seen));}catch(e){} render();} else {await load();seen=latest;try{localStorage.setItem(key,String(seen));}catch(e){}render();}}});
  const close=document.getElementById('dmNotificationClose');if(close)close.addEventListener('click',()=>panel.hidden=true);
  document.addEventListener('click',e=>{if(!panel.hidden&&!panel.contains(e.target)&&!btn.contains(e.target))panel.hidden=true;});
  load();setInterval(load,30000);
})();
