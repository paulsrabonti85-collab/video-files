(function(){
  'use strict';
  var KEY='darkmedia_saved_v1';
  var memoryFallback=[];
  function storage(){try{if(window.localStorage)return window.localStorage;}catch(e){}return null;}
  function read(){
    try{var s=storage();var raw=s?s.getItem(KEY):null;var x=raw?JSON.parse(raw):memoryFallback;return Array.isArray(x)?x:[];}catch(e){return memoryFallback.slice();}
  }
  function write(x){
    try{var s=storage();if(s)s.setItem(KEY,JSON.stringify(x));else memoryFallback=x.slice();return true;}catch(e){memoryFallback=x.slice();return true;}
  }
  function has(list,type,id){return list.some(function(v){return String(v.type)===String(type)&&String(v.id)===String(id);});}
  function refreshButtons(){
    var list=read();
    var buttons=document.querySelectorAll('.save-toggle');
    for(var i=0;i<buttons.length;i++){
      var b=buttons[i], yes=has(list,b.getAttribute('data-save-type'),b.getAttribute('data-save-id'));
      b.classList.toggle('is-saved',yes);
      b.setAttribute('aria-pressed',yes?'true':'false');
      b.setAttribute('title',yes?'Saved — click to remove':'Save');
      b.setAttribute('aria-label',yes?'Unsave':'Save');
    }
  }
  window.dmCelebrate=window.dmCelebrate||function(target,label){
    try{
      var r=target&&target.getBoundingClientRect?target.getBoundingClientRect():{left:innerWidth/2,top:innerHeight/2,width:0,height:0};
      var layer=document.createElement('div');layer.className='dm-celebration';
      layer.style.setProperty('--x',(r.left+r.width/2)+'px');layer.style.setProperty('--y',(r.top+r.height/2)+'px');
      ['✦','✧','•','♥','✦','◆'].forEach(function(icon,i){var s=document.createElement('span');s.className='dm-spark spark-'+i;s.textContent=icon;layer.appendChild(s);});
      if(label){var t=document.createElement('div');t.className='dm-celebration-toast';t.textContent=label;layer.appendChild(t);}
      document.body.appendChild(layer);setTimeout(function(){if(layer.parentNode)layer.parentNode.removeChild(layer);},850);
    }catch(e){}
  };
  function toggle(button){
    if(!button||!button.classList.contains('save-toggle'))return;
    var type=button.getAttribute('data-save-type')||'video';
    var id=button.getAttribute('data-save-id')||'';
    if(!id)return;
    var list=read(),already=has(list,type,id);
    if(already){list=list.filter(function(v){return !(String(v.type)===String(type)&&String(v.id)===String(id));});}
    else{list.unshift({type:type,id:id,title:button.getAttribute('data-save-title')||'Untitled',image:button.getAttribute('data-save-image')||'',url:type==='story'?'story.php?id='+encodeURIComponent(id):'post.php?id='+encodeURIComponent(id)});}
    write(list);refreshButtons();
    if(window.dmCelebrate)window.dmCelebrate(button,already?'Saved থেকে সরানো হয়েছে':'Saved হয়েছে');
    render();
  }
  document.addEventListener('click',function(ev){
    var el=ev.target;
    while(el&&el!==document&&!((el.classList||{}).contains&&el.classList.contains('save-toggle')))el=el.parentNode;
    if(el&&el.classList&&el.classList.contains('save-toggle')){ev.preventDefault();ev.stopPropagation();toggle(el);return false;}
    var tab=ev.target;
    while(tab&&tab!==document&&!((tab.classList||{}).contains&&tab.classList.contains('saved-tab')))tab=tab.parentNode;
    if(tab&&tab.classList&&tab.classList.contains('saved-tab')){ev.preventDefault();document.querySelectorAll('.saved-tab').forEach(function(b){b.classList.toggle('active',b===tab);});render(tab.getAttribute('data-saved-tab')||'all');return false;}
    var rem=ev.target;
    while(rem&&rem!==document&&!((rem.classList||{}).contains&&rem.classList.contains('saved-remove')))rem=rem.parentNode;
    if(rem&&rem.classList&&rem.classList.contains('saved-remove')){ev.preventDefault();var a=read().filter(function(v){return !(String(v.type)===String(rem.getAttribute('data-remove-type'))&&String(v.id)===String(rem.getAttribute('data-remove-id')));});write(a);render(getActiveFilter());refreshButtons();return false;}
  },true);
  function getActiveFilter(){var a=document.querySelector('.saved-tab.active');return a?a.getAttribute('data-saved-tab')||'all':'all';}
  function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
  function render(filter){
    var root=document.getElementById('saved-items');if(!root)return;
    var list=read().filter(function(x){return !filter||filter==='all'||x.type===filter;});
    if(!list.length){root.innerHTML='<div class="yt-empty"><strong>No saved items yet</strong><p>ভিডিও বা গল্পের ❤️ বাটনে চাপলে এখানে Saved হবে।</p></div>';return;}
    root.innerHTML=list.map(function(x){var img=x.image?'<img loading="lazy" src="'+esc(x.image)+'" alt="">':'<div class="saved-placeholder">DM</div>';return '<article class="saved-card"><a class="saved-thumb" href="'+esc(x.url)+'">'+img+'</a><div><small>'+(x.type==='story'?'STORY':'VIDEO')+'</small><h2><a href="'+esc(x.url)+'">'+esc(x.title)+'</a></h2><button class="saved-remove" type="button" data-remove-id="'+esc(x.id)+'" data-remove-type="'+esc(x.type)+'">Remove</button></div></article>';}).join('');
  }
  function init(){refreshButtons();render('all');}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
