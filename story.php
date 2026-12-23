<?php
require 'functions.php';
$id=max(0,(int)($_GET['id']??0));
$s=db()->prepare('SELECT * FROM stories WHERE id=? AND active=1');$s->execute([$id]);$story=$s->fetch();
if(!$story){http_response_code(404);?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css"><body class="yt-body"><?php site_header(); ?><main class="yt-empty"><h1>গল্পটি পাওয়া যায়নি</h1><a href="stories.php">গল্পে ফিরে যান</a></main><?php exit;}
$unlocked=!empty($_SESSION['story_unlocked_once'][$id]);
if($unlocked) unset($_SESSION['story_unlocked_once'][$id]);
$storyEarnNonce=($unlocked&&($su=account_user()))?issue_earn_token('story',$id,(int)$su['id']):'';$storyTelegram=trim((string)setting('story_unlock_telegram_url',''));
$validStoryTelegram=filter_var($storyTelegram,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($storyTelegram,PHP_URL_SCHEME)),['http','https'],true);

// Create a server-side page nonce for this story. It is used exactly like the
// proven Download unlock flow: the ad opens in a new tab and the original
// story page verifies the return through an AJAX request.
$storyPageNonce=bin2hex(random_bytes(24));
$_SESSION['story_pages'][$storyPageNonce]=['story_id'=>$id,'created'=>time()];
foreach((array)($_SESSION['story_pages']??[]) as $n=>$v){if(($v['created']??0)<time()-3600)unset($_SESSION['story_pages'][$n]);}

db()->prepare('UPDATE stories SET views=views+1 WHERE id=?')->execute([$id]);$story['views']=(int)$story['views']+1;
?><!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?=e($story['title'])?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css"></head><body class="yt-body"><main class="yt-main story-reading"><a class="back-link" href="stories.php">← সব গল্প</a><?php if($story['image_path']):?><img class="story-hero" src="<?=e(image_url($story['image_path']))?>" alt="<?=e($story['title'])?>"><?php endif;?><article><div class="section-kicker">DARK MEDIA STORY</div><h1><?=e($story['title'])?></h1><div class="story-meta"><?=number_format((int)$story['views'])?> views · <?=e(date('M j, Y',strtotime($story['created_at'])))?></div><?php if($story['excerpt']):?><p class="story-lead"><?=e($story['excerpt'])?></p><?php endif;?><?php if(!$unlocked):?><div class="story-unlock-modal story-direct-lock" id="storyDirectLock"><div class="story-unlock-backdrop"></div><section class="story-unlock-box" role="dialog" aria-modal="true"><div class="unlock-icon" aria-hidden="true">♧</div><div class="section-kicker">DARK MEDIA READS</div><h2>গল্প <span>Unlock</span> করুন</h2><p class="unlock-description">গল্পটি পড়তে বিজ্ঞাপনের লিংকটি খুলে ফিরে আসুন।</p><?php render_ads('story_unlock'); ?><?php if(setting('story_unlock_url')):?><button class="story-continue" type="button" id="storyUnlockStart">বিজ্ঞাপন দেখে গল্প Unlock করুন <span>→</span></button><?php else:?><p class="unlock-warning">Admin Panel → Ads → Story Unlock Direct Link-এ আগে লিংক দিন।</p><?php endif;?><small class="unlock-footnote" id="storyUnlockStatus">বিজ্ঞাপনের Tab থেকে ফিরে এলে Unlock হবে</small><a class="unlock-back" href="stories.php">পরে পড়ব</a></section></div><?php else:?>
<?php render_ads('story_reading_top'); ?><div class="story-content"><?php $paragraphs=preg_split("/\R{2,}/",(string)$story['content']);foreach($paragraphs as $i=>$para){if($i>0 && $i%3===0)render_ads('story_reading_middle');echo '<p>'.nl2br(e(trim($para))).'</p>';}?></div><?php render_ads('story_reading_bottom'); ?><?php if($unlocked&&$validStoryTelegram):?><div class="story-unlock-telegram"><div class="section-kicker">DARK MEDIA • ACCESS GRANTED</div><h2>গল্প Unlock হয়েছে 🎉</h2><p>Unlock-এর পর আমাদের Telegram Channel-এ Join করতে পারেন।</p><a class="story-continue" href="<?=e($storyTelegram)?>" target="_blank" rel="noopener noreferrer">Join Telegram <span>↗</span></a></div><?php endif;?><?php endif;?><?php if($unlocked&&$storyEarnNonce&&(int)setting('story_earn_points','2')>0):?>
<div class="story-reading-timer" id="storyEarnTimer" data-minutes="<?=max(1,(int)setting('story_read_minutes','2'))?>" role="status" aria-live="polite">
 <div class="story-reading-timer-head"><span>📖 Reading Reward</span><b id="storyTimerPercent">0%</b></div>
 <div class="story-reading-timer-line"><i id="storyTimerBar"></i></div>
 <div class="story-reading-timer-row"><span>পড়েছেন <b id="storyTimerElapsed">00:00</b></span><span>বাকি <b id="storyTimerRemaining"><?=sprintf('%02d:00',max(1,(int)setting('story_read_minutes','2')))?></b></span></div>
 <small id="storyEarnStatus">সময় পূর্ণ হলে <?=number_format((int)setting('story_earn_points','2'))?> Points পাবেন</small>
</div>
<script>
(function(){
 var box=document.getElementById('storyEarnTimer'),nonce=<?=json_encode($storyEarnNonce)?>;if(!box)return;
 var required=Math.max(1,parseInt(box.dataset.minutes||'2',10))*60,elapsed=0,last=Date.now(),prepared=false,returning=false;
 function $(id){return document.getElementById(id)}function fmt(n){n=Math.max(0,Math.floor(n));return String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0')}
 fetch('earn-start.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({nonce:nonce})});
 function showPointsAdded(points){var old=document.querySelector('.story-unlock-modal[data-earn-pending=\"1\"]');if(old)old.remove();var m=document.createElement('div');m.className='story-unlock-modal';m.style.display='flex';m.setAttribute('data-earn-success','1');m.innerHTML='<div class=\"story-unlock-backdrop\"></div><section class=\"story-unlock-box\" role=\"dialog\" aria-modal=\"true\"><div class=\"unlock-icon\">✓</div><h2>Points Added!</h2><p class=\"unlock-description\">'+points+' Points আপনার Account-এ সফলভাবে যোগ হয়েছে।</p><a class=\"story-continue\" href=\"referral.php\" style=\"display:block;text-align:center;text-decoration:none\">Check Balance →</a></section>';document.body.appendChild(m);}function popup(points){var m=document.createElement('div');m.className='story-unlock-modal';m.setAttribute('data-earn-pending','1');m.style.display='flex';m.innerHTML='<div class=\"story-unlock-backdrop\"></div><section class=\"story-unlock-box\"><div class=\"unlock-icon\">🎉</div><h2>অভিনন্দন!</h2><p class=\"unlock-description\">আপনি '+points+' Points অর্জন করেছেন। Point Unlock চাপলেই Points আপনার Account-এ যোগ হবে এবং বিজ্ঞাপনের লিংক খুলবে।</p><button class=\"story-continue\" id=storyEarnUnlock>Point Unlock করুন →</button></section>';document.body.appendChild(m);var btn=m.querySelector('#storyEarnUnlock');btn.onclick=async function(){if(btn.disabled)return;btn.disabled=true;btn.textContent='Points যোগ হচ্ছে…';try{var r=await fetch('earn-claim.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',cache:'no-store',body:JSON.stringify({nonce:nonce})});var j=await r.json();if(!r.ok||!j||!j.success){btn.disabled=false;btn.textContent='Point Unlock করুন →';alert('Reward: '+((j&&j.error)?j.error:'CLAIM_FAILED'));return;}var adUrl=new URL(String(j.ad_url||''),window.location.href);if(!['http:','https:'].includes(adUrl.protocol)){btn.disabled=false;btn.textContent='Point Unlock করুন →';alert('AD_LINK_NOT_CONFIGURED');return;}prepared=true;box.classList.add('is-complete');$('storyEarnStatus').textContent='🎉 '+j.points+' Points আপনার Wallet-এ যোগ হয়েছে!';var pendingModal=document.querySelector('.story-unlock-modal[data-earn-pending="1"]');if(pendingModal)pendingModal.remove();// Do not open/close a blank tab: browsers may block it and stop the flow.// Keep normal navigation history so Back returns to this page without the popup.window.location.assign(adUrl.href);}catch(err){btn.disabled=false;btn.textContent='Point Unlock করুন →';alert('নেটওয়ার্ক সমস্যার কারণে Points যোগ করা যায়নি। আবার চেষ্টা করুন।');}};}function tick(){var now=Date.now(),delta=Math.min(1.5,Math.max(0,(now-last)/1000));last=now;if(!document.hidden&&document.hasFocus()&&!prepared)elapsed=Math.min(required,elapsed+delta);var left=required-elapsed,pct=Math.min(100,elapsed/required*100);$('storyTimerElapsed').textContent=fmt(elapsed);$('storyTimerRemaining').textContent=fmt(left);$('storyTimerPercent').textContent=Math.floor(pct)+'%';$('storyTimerBar').style.width=pct+'%';if(elapsed>=required&&!prepared){prepared=true;popup(<?= (int)setting('story_earn_points','2')?>);}}
 window.addEventListener('beforeunload',function(e){if(!prepared&&elapsed<required){e.preventDefault();e.returnValue='আপনি চলে গেলে এই Story Reward পাবেন না।';}});history.pushState({dmEarnGuard:true},'',location.href);window.addEventListener('popstate',function(){if(!prepared&&elapsed<required){var leave=confirm('আপনি Back করলে এই Story-এর Points পাবেন না। আপনি কি যেতে চান?');if(leave){location.href='stories.php';}else{history.pushState({dmEarnGuard:true},'',location.href);}}});setInterval(tick,1000);tick();
})();
</script>
<?php endif;?>
<button class="story-save save-toggle" type="button" data-save-type="story" data-save-id="<?=(int)$story['id']?>" data-save-title="<?=e($story['title'])?>" data-save-image="<?=e($story['image_path']?image_url($story['image_path']):'')?>">♡</button></article><?php if(!account_user()):?><a class="dm-guest-earn" href="referral.php" aria-label="Point Earn"><span class="dm-guest-earn-icon">✦</span><span>Point Earn</span></a><?php endif;?></main><?php site_footer();mobile_nav('golpo');floating_telegram();?><?=device_ad_script()?>
<script>
(function(){
 var start=document.getElementById('storyUnlockStart'),status=document.getElementById('storyUnlockStatus');
 var nonce=<?=json_encode($storyPageNonce)?>,pending=false,busy=false;
 if(!start)return;
 function setStatus(t){if(status)status.textContent=t;}
 start.addEventListener('click',function(){
   if(busy||pending)return;
   var w=window.open('story-ad-gate.php?nonce='+encodeURIComponent(nonce)+'&id=<?= (int)$id ?>','_blank');
   if(!w){alert('নতুন Tab খোলা যায়নি। Browser-এর Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}
   pending=true;start.disabled=true;start.textContent='বিজ্ঞাপন খুলেছে · ফিরে আসুন';setStatus('বিজ্ঞাপনের Tab থেকে এই পেজে ফিরে আসুন…');
 });
 async function verify(){
   if(!pending||busy)return;busy=true;
   try{
     var r=await fetch('story-return.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({nonce:nonce}),credentials:'same-origin',cache:'no-store'});
     var j=await r.json();
     if(j&&j.success){pending=false;setStatus('Unlock সফল হয়েছে…');window.location.reload();}
     else if(j&&j.error==='expired'){pending=false;start.disabled=false;start.textContent='বিজ্ঞাপন দেখে গল্প Unlock করুন →';setStatus('Unlock session expired. আবার বিজ্ঞাপনটি খুলুন।');}
   }catch(e){setStatus('ফিরে আসার পর আবার একটু অপেক্ষা করুন…');}
   finally{busy=false;}
 }
 window.addEventListener('focus',verify);window.addEventListener('pageshow',verify);document.addEventListener('visibilitychange',function(){if(!document.hidden)verify();});
})();
</script><script src="assets/saved.js" defer></script></body></html>
