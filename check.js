
(function(){
 'use strict';
 function initDetailPlay(){
  var button=document.getElementById('detailPlayButton');
  if(!button||button.dataset.playReady==='1')return;
  button.dataset.playReady='1';
  var hasVideo=true;
  var poster=document.getElementById('detailPoster');
  var player=document.getElementById('detailVideoPlayer');
  function clickEffect(){
   button.classList.remove('detail-play-button-clicked');
   void button.offsetWidth;
   button.classList.add('detail-play-button-clicked');
   window.setTimeout(function(){button.classList.remove('detail-play-button-clicked');},650);
  }
  button.addEventListener('click',function(){
   clickEffect();
   if(!hasVideo){
    var watch=document.getElementById('watch');
    if(watch){watch.click();return;}
    var unlock=document.getElementById('unlockBox');
    if(unlock){unlock.hidden=false;document.body.classList.add('modal-open');}
    return;
   }
   if(!player||button.dataset.started==='1')return;
   button.dataset.started='1';
   button.setAttribute('aria-label','Video playing');
   if(poster){poster.hidden=true;poster.style.display='none';}
   player.hidden=false;
   player.style.display='block';
   var video=player.querySelector('video');
   var frame=player.querySelector('iframe');
   if(video){
    video.setAttribute('playsinline','');
    video.controls=true;
    var promise=video.play();
    if(promise&&typeof promise.catch==='function')promise.catch(function(){video.controls=true;});
   }else if(frame){
    frame.setAttribute('allow','autoplay; encrypted-media; picture-in-picture; fullscreen');
    frame.setAttribute('allowfullscreen','');
    var src=frame.getAttribute('data-src');
    if(src)frame.src=src;
   }
   button.hidden=true;
  });
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initDetailPlay,{once:true});else initDetailPlay();
})();
