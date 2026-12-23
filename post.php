<?php
require 'functions.php';
ensure_media_video_url_column();
$id=(int)($_GET['id']??0);
$s=db()->prepare('SELECT * FROM media WHERE id=? AND active=1');$s->execute([$id]);$p=$s->fetch();
if(!$p){http_response_code(404);exit('Post not found');}
// A logged-in user's distinct video visit can count toward active Watch missions
// after at least 15 seconds with this page visible. This project displays a video
// unlock flow rather than an embedded player, so this measures engaged video-page visits.
$missionWatchNonce='';
$missionWatchUser=account_user();
if($missionWatchUser){
    $missionWatchNonce=bin2hex(random_bytes(24));
    if(!isset($_SESSION['dm_mission_watch_tokens'])||!is_array($_SESSION['dm_mission_watch_tokens']))$_SESSION['dm_mission_watch_tokens']=[];
    $_SESSION['dm_mission_watch_tokens'][$missionWatchNonce]=['video_id'=>$id,'user_id'=>(int)$missionWatchUser['id'],'created'=>time()];
    foreach($_SESSION['dm_mission_watch_tokens'] as $tk=>$tv){if(($tv['created']??0)<time()-3600)unset($_SESSION['dm_mission_watch_tokens'][$tk]);}
}
db()->prepare('UPDATE media SET views=views+1 WHERE id=?')->execute([$id]);$p['views']=(int)($p['views']??0)+1;
$videoLikeCount=video_like_count($id); $videoLiked=video_liked_by_current_visitor($id); $sharePoints=max(1,min(10000,(int)setting('share_reward_points','2')));
$downloadPageNonce=bin2hex(random_bytes(24));
$_SESSION['download_pages'][$downloadPageNonce]=['post_id'=>$id,'created'=>time()];
foreach($_SESSION['download_pages'] as $n=>$v){if(($v['created']??0)<time()-3600)unset($_SESSION['download_pages'][$n]);}
$downloadUnlockState=$_SESSION['download_unlocked'][$id]??null;
$downloadUnlocked=false;
// A fresh post-page load starts a new unlock window; this also makes browser refresh/navigation expire the previous download unlock server-side.
unset($_SESSION['download_unlocked'][$id]);
$s=db()->prepare('SELECT * FROM media WHERE active=1 AND id<>? ORDER BY id DESC LIMIT 8');$s->execute([$id]);$related=$s->fetchAll();
$unlocked=isset($_GET['unlocked'])&&hash_equals($_SESSION['unlock_once'][$id]??'',(string)($_GET['token']??''));if($unlocked)unset($_SESSION['unlock_once'][$id]);
$postUnlockAdUrl=trim((string)setting('post_unlock_ad_url',''));$postUnlockTelegramUrl=trim((string)setting('post_unlock_telegram_url',''));$validPostAdUrl=filter_var($postUnlockAdUrl,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($postUnlockAdUrl,PHP_URL_SCHEME)),['http','https'],true);$validTelegramJoinUrl=filter_var($postUnlockTelegramUrl,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($postUnlockTelegramUrl,PHP_URL_SCHEME)),['http','https'],true);$telegramJoinUrl=$postUnlockTelegramUrl;$secretChannels=[];$secretMasterEnabled=setting('secret_channel_enabled','0')==='1';$secretAdUrl=trim((string)setting('secret_channel_ad_url',''));$validSecretUrl=static function($v){return $v!==''&&filter_var($v,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($v,PHP_URL_SCHEME)),['http','https'],true);};if($secretMasterEnabled&&$validSecretUrl($secretAdUrl)){for($i=1;$i<=3;$i++){$cu=trim((string)setting('secret_channel_'.$i.'_url',''));if(setting('secret_channel_'.$i.'_enabled','0')==='1'&&$validSecretUrl($cu))$secretChannels[]=['id'=>$i,'url'=>$cu];}}$secretPageNonce=bin2hex(random_bytes(24));$_SESSION['secret_channel_pages'][$secretPageNonce]=['post_id'=>$id,'created'=>time()];foreach($_SESSION['secret_channel_pages'] as $n=>$v){if(($v['created']??0)<time()-3600)unset($_SESSION['secret_channel_pages'][$n]);}
$videoSource=media_video_source($p['video_url']??'');
$embedSrc='';
if(!empty($p['embed_code']) && preg_match('~<iframe\b[^>]*\bsrc=[\"\'](https?://[^\"\']+)[\"\']~i',(string)$p['embed_code'],$em)){
  $candidate=html_entity_decode($em[1],ENT_QUOTES|ENT_HTML5,'UTF-8');
  $parts=parse_url($candidate);$host=strtolower((string)($parts['host']??''));
  $allowed=(bool)preg_match('/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be|vimeo\.com|dailymotion\.com)$/',$host);
  if($allowed && in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true))$embedSrc=$candidate;
}
// A valid embed is a playable source even when the Video URL field is empty.
if($embedSrc)$videoSource=['type'=>'iframe','src'=>$embedSrc];
$earnNonce=$missionWatchUser?issue_earn_token('video',$id,(int)$missionWatchUser['id']):''; ?>
<!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($p['title'])?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css"><style>:root{--accent:<?=preg_match('/^#[0-9a-fA-F]{6}$/',setting('primary_color','#8878ff'))?e(setting('primary_color')):'#8878ff'?>}</style><?=setting('header_ad_code')?></head><body class="yt-body">
<?php site_header(true); render_ads('post_header'); ?><main class="wrap post-wrap"><a class="back-link" href="./">← সব পোস্ট</a><?php render_ads('post_before_content'); ?>
<article class="detail"><div class="detail-media" id="detailMedia"><img id="detailPoster" src="<?=e(image_url($p['image_path']))?>" alt="<?=e($p['title'])?>"><button class="detail-play-button detail-play-button-active" id="detailPlayButton" type="button" aria-label="<?= $videoSource ? 'Play video' : 'Unlock video' ?>" title="<?= $videoSource ? 'Play video' : 'Unlock video' ?>">▶</button><?php if($videoSource):?><div class="detail-video-player" id="detailVideoPlayer" hidden><?php if($videoSource['type']==='file'):?><video controls playsinline preload="metadata"><source src="<?=e($videoSource['src'])?>">Your browser does not support HTML5 video.</video><?php else:?><iframe data-src="<?=e($videoSource['src'])?>" title="<?=e($p['title'])?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe><?php endif;?></div><?php endif;?><?php if($p['duration']):?><span class="detail-duration"><?=e($p['duration'])?></span><?php endif;?><span class="quality-pill"><?=e($p['quality']??'720p')?></span></div><div class="detail-info"><span class="eyebrow">VIDEO DETAILS</span><h1><?=e($p['title'])?></h1><div class="video-meta large"><span>◉ <?=number_format((int)$p['views'])?> views</span><?php if($p['duration']):?><span>◷ <?=e($p['duration'])?></span><?php endif;?><span><?=e($p['quality']??'720p')?></span></div><div class="post-engagement" aria-label="Video actions"><button class="post-engagement-btn like-video-btn <?=$videoLiked?'liked':''?>" id="videoLikeButton" type="button" data-video-id="<?=$id?>" data-csrf="<?=e(csrf())?>" aria-label="Like video" title="Like"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10v10H4V10h3zm3 10h6.4a2 2 0 0 0 1.9-1.4l2.1-6A2 2 0 0 0 18.5 10H15l.5-3.2A2.4 2.4 0 0 0 13.1 4L10 10v10z"/></svg></button><span class="post-like-count" id="videoLikeCount"><?=number_format($videoLikeCount)?></span><button class="post-engagement-btn" id="videoShareButton" type="button" aria-label="Share video" title="Share"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="m8.3 10.8 7.4-4.2M8.3 13.2l7.4 4.2"/></svg></button></div><p><?=nl2br(e($p['description']))?></p><div class="post-actions"><?php if($downloadUnlocked): ?><a class="btn alt download-action" id="downloadAction" href="download.php?id=<?=$id?>&amp;token=<?=e($downloadPageNonce)?>">⬇ <?=e(setting('download_size_label','Download'))?></a><?php else: ?><button class="btn alt download-action" id="downloadAction" type="button" data-download-token="<?=e($downloadPageNonce)?>">⬇ Download</button><?php endif; ?><?php if($unlocked):?><span class="btn video-unlocked-status" aria-live="polite">✓ Video Unlocked</span><?php endif;?> <button class="btn alt premium-access-button" id="premiumAccessButton" type="button" aria-label="Premium Access">👑 Premium</button></div></div></article>
<script>
(function(){
 'use strict';
 function initDetailPlay(){
  var button=document.getElementById('detailPlayButton');
  if(!button||button.dataset.playReady==='1')return;
  button.dataset.playReady='1';
  var hasVideo=<?= $videoSource ? 'true' : 'false' ?>;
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
</script>
<?php if($missionWatchUser && $videoSource && (int)setting('video_earn_points','5')>0):?><div class="story-reading-timer" id="videoEarnTimer" data-seconds="<?=max(1,(int)setting('video_watch_seconds','60'))?>" role="status"><div class="story-reading-timer-head"><span>▶ Video Reward</span><b id="videoTimerPercent">0%</b></div><div class="story-reading-timer-line"><i id="videoTimerBar"></i></div><div class="story-reading-timer-row"><span>দেখেছেন <b id="videoTimerElapsed">00:00</b></span><span>বাকি <b id="videoTimerRemaining"><?=sprintf('%02d:%02d',floor(max(1,(int)setting('video_watch_seconds','60'))/60),max(1,(int)setting('video_watch_seconds','60'))%60)?></b></span></div><small id="videoEarnStatus">Play বাটনে ক্লিক করলে Timer শুরু হবে</small></div><script>(function(){var box=document.getElementById('videoEarnTimer'),nonce=<?=json_encode($earnNonce)?>,required=+(box.dataset.seconds||60),elapsed=0,last=Date.now(),started=false,prepared=false,returning=false;function $(id){return document.getElementById(id)}function fmt(n){n=Math.max(0,Math.floor(n));return String(Math.floor(n/60)).padStart(2,'0')+':'+String(n%60).padStart(2,'0')}function start(){if(started)return;started=true;fetch('earn-start.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({nonce:nonce})});last=Date.now();var status=$('videoEarnStatus');if(status)status.textContent='▶ Timer চলছে — ভিডিওটি দেখুন';}document.addEventListener('click',function(event){var target=event.target;if(target&&target.closest&&target.closest('#detailPlayButton')){if(<?= $videoSource ? 'true':'false' ?>)start();}},{capture:true});function showPointsAdded(points){var old=document.querySelector('.story-unlock-modal[data-earn-pending=\"1\"]');if(old)old.remove();var m=document.createElement('div');m.className='story-unlock-modal';m.style.display='flex';m.setAttribute('data-earn-success','1');m.innerHTML='<div class=\"story-unlock-backdrop\"></div><section class=\"story-unlock-box\" role=\"dialog\" aria-modal=\"true\"><div class=\"unlock-icon\">✓</div><h2>Points Added!</h2><p class=\"unlock-description\">'+points+' Points আপনার Account-এ সফলভাবে যোগ হয়েছে।</p><a class=\"story-continue\" href=\"referral.php\" style=\"display:block;text-align:center;text-decoration:none\">Check Balance →</a></section>';document.body.appendChild(m);}function popup(points){var m=document.createElement('div');m.className='story-unlock-modal';m.setAttribute('data-earn-pending','1');m.style.display='flex';m.innerHTML='<div class=\"story-unlock-backdrop\"></div><section class=\"story-unlock-box\"><div class=\"unlock-icon\">🎉</div><h2>অভিনন্দন!</h2><p class=\"unlock-description\">আপনি '+points+' Points অর্জন করেছেন। Point Unlock চাপলেই Points আপনার Account-এ যোগ হবে এবং বিজ্ঞাপনের লিংক খুলবে।</p><button class=\"story-continue\" id=earnUnlockAd>Point Unlock করুন →</button></section>';document.body.appendChild(m);var btn=m.querySelector('#earnUnlockAd');btn.onclick=async function(){if(btn.disabled)return;var adtab=window.open('about:blank','_blank');if(!adtab){alert('Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}btn.disabled=true;btn.textContent='Points যোগ হচ্ছে…';try{var r=await fetch('earn-claim.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({nonce:nonce})});var j=await r.json();if(!j.success){try{adtab.close();}catch(e){}btn.disabled=false;btn.textContent='Point Unlock করুন →';alert('Reward: '+j.error);return;}prepared=true;box.classList.add('is-complete');$('videoEarnStatus').textContent='🎉 '+j.points+' Points আপনার Wallet-এ যোগ হয়েছে!';var pendingModal=document.querySelector('.story-unlock-modal[data-earn-pending="1"]');if(pendingModal)pendingModal.remove();try{adtab.close();}catch(e){}window.location.assign(j.ad_url);}catch(err){try{adtab.close();}catch(e){}btn.disabled=false;btn.textContent='Point Unlock করুন →';alert('নেটওয়ার্ক সমস্যার কারণে Points যোগ করা যায়নি। আবার চেষ্টা করুন।');}};}function tick(){var now=Date.now(),d=Math.min(1.5,Math.max(0,(now-last)/1000));last=now;if(started&&!document.hidden&&document.hasFocus()&&elapsed<required)elapsed=Math.min(required,elapsed+d);var left=required-elapsed,p=elapsed/required*100;$('videoTimerElapsed').textContent=fmt(elapsed);$('videoTimerRemaining').textContent=fmt(left);$('videoTimerPercent').textContent=Math.floor(p)+'%';$('videoTimerBar').style.width=p+'%';if(elapsed>=required&&!prepared){prepared=true;$('videoEarnStatus').textContent='🎉 সময় পূর্ণ! Point Unlock করুন।';popup(<?= (int)setting('video_earn_points','5')?>);}}setInterval(tick,1000);})();</script><?php endif;?>
<?php render_ads('post_after_content'); render_ads('related_before'); ?>
<section class="related"><div class="section-heading"><div><span class="eyebrow">KEEP EXPLORING</span><h2>Related Videos</h2></div></div><div class="grid related-grid"><?php foreach($related as $r):?><article class="card"><div class="related-thumb-wrap"><a class="thumb" href="post.php?id=<?=(int)$r['id']?>"><img loading="lazy" src="<?=e(image_url($r['image_path']))?>" alt="<?=e($r['title'])?>"><i>▶</i><?php if($r['duration']):?><span class="duration"><?=e($r['duration'])?></span><?php endif;?></a><button class="related-save save-toggle" type="button" data-save-type="video" data-save-id="<?=(int)$r['id']?>" data-save-title="<?=e($r['title'])?>" data-save-image="<?=e(image_url($r['image_path']))?>" aria-label="Save video">♡</button></div><div class="inside"><h2><?=e($r['title'])?></h2><div class="video-meta"><span>◉ <?=number_format((int)($r['views']??0))?></span><span><?=e($r['quality']??'720p')?></span></div><a class="btn wide" href="post.php?id=<?=(int)$r['id']?>">ভিডিও দেখুন</a></div></article><?php endforeach;?></div></section>
<?php render_ads('related_after'); ?>
<?php if(!account_user()):?><a class="dm-guest-earn" href="referral.php" aria-label="Point Earn"><span class="dm-guest-earn-icon">✦</span><span>Point Earn</span></a><?php endif;?></main><?php site_footer(); mobile_nav('home'); floating_telegram(); ?>
<div class="story-unlock-modal share-reward-modal" id="shareRewardBox" hidden><div class="story-unlock-backdrop" data-share-close></div><section class="story-unlock-box" role="dialog" aria-modal="true" aria-labelledby="shareRewardTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-share-close>×</button><div class="unlock-icon">↗</div><div class="section-kicker">DARK MEDIA • SHARE & EARN</div><h2 id="shareRewardTitle">Share করে <span>Point Earn করুন</span></h2><p class="unlock-description">ভিডিওটি Share করুন। সফল Share-এর পর <?=number_format($sharePoints)?> Points আপনার Referral account-এ যোগ হবে। একই ভিডিও থেকে একবারই Share Reward পাওয়া যাবে।</p><div class="unlock-perks"><span class="unlock-perk-icon">✦</span><div><strong>Premium Channel Claim করুন</strong><small>আরও Points সংগ্রহ করে প্রতিটি Premium Channel আলাদাভাবে কিনুন।</small></div></div><div class="form-grid"><button class="story-continue" id="shareEarnButton" type="button">Share করুন + Point Earn করুন <span>↗</span></button><a class="story-continue" href="referral.php">Premium Channel Claim করুন <span>→</span></a></div><small class="unlock-footnote" id="shareRewardStatus">Share করলে reward আপনার Referral section-এর Points balance-এ যোগ হবে।</small></section></div><div class="story-unlock-modal premium-access-modal" id="premiumAccessBox" hidden><div class="story-unlock-backdrop" data-premium-close></div><section class="story-unlock-box" role="dialog" aria-modal="true" aria-labelledby="premiumAccessTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-premium-close>×</button><div class="unlock-icon">👑</div><div class="section-kicker">DARK MEDIA • PREMIUM ACCESS</div><h2 id="premiumAccessTitle">Premium <span>Unlock করুন</span></h2><p class="unlock-description">Premium section-এ যেতে প্রথমে একটি বিজ্ঞাপনের লিংক খুলুন। বিজ্ঞাপন থেকে Back করে এই পেজে ফিরলে Premium access-এর পরের ধাপে যেতে পারবেন।</p><div class="unlock-perks"><span class="unlock-perk-icon">✦</span><div><strong>Premium Access</strong><small>Ad দেখে ফিরে এলে Celebration Popup দেখানো হবে</small></div></div><?php $premiumAccessAdUrl=trim((string)setting('premium_access_ad_url','')); $premiumAccessAdValid=filter_var($premiumAccessAdUrl,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($premiumAccessAdUrl,PHP_URL_SCHEME)),['http','https'],true); ?><button class="story-continue" id="premiumAccessStart" type="button" <?=(!$premiumAccessAdValid?'disabled':'')?>>Premium Unlock করুন <span>→</span></button><?php if(!$premiumAccessAdValid):?><p class="unlock-warning">Admin Panel → Referral & Points → Premium Access Unlock Ad Link-এ একটি বৈধ URL সেট করুন।</p><?php endif;?><small class="unlock-footnote">Ad থেকে ফিরে এলে Premium celebration popup আসবে। Browser Refresh করলে আবার Premium Unlock করতে হবে।</small></section></div>
<div class="story-unlock-modal premium-access-modal" id="premiumAccessSuccess" hidden><div class="story-unlock-backdrop" data-premium-success-close></div><section class="story-unlock-box video-success-box" role="dialog" aria-modal="true" aria-labelledby="premiumAccessSuccessTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-premium-success-close>×</button><div class="unlock-icon video-success-icon">🎉</div><div class="section-kicker">DARK MEDIA • PREMIUM ACCESS</div><h2 id="premiumAccessSuccessTitle">Premium <span>Unlocked!</span></h2><p class="unlock-description">অভিনন্দন! Premium Access-এর প্রথম ধাপ সফল হয়েছে। এখন Referral section-এ গিয়ে Account তৈরি/Login করে Referral Points সংগ্রহ করুন এবং প্রতিটি Premium Channel আলাদাভাবে কিনুন।</p><a class="story-continue" href="referral.php">Premium নিন <span>→</span></a><small class="unlock-footnote">Browser Refresh করলে এই temporary Premium unlock আবার করতে হবে।</small><button class="unlock-back" type="button" data-premium-success-close>Continue</button></section></div>
<div class="story-unlock-modal download-unlock-modal" id="downloadUnlockBox" hidden><div class="story-unlock-backdrop" data-download-close></div><section class="story-unlock-box" role="dialog" aria-modal="true" aria-labelledby="downloadUnlockTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-download-close>×</button><div class="unlock-icon" aria-hidden="true">⬇</div><div class="section-kicker">DARK MEDIA DOWNLOAD</div><h2 id="downloadUnlockTitle">Download করুন</h2><p class="unlock-description">ডাউনলোড করার জন্য প্রথমে Unlock করুন।</p><?php $downloadAd=trim((string)setting('download_unlock_ad_url','')); $downloadLink=trim((string)setting('download_global_url','')); $downloadValid=filter_var($downloadAd,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($downloadAd,PHP_URL_SCHEME)),['http','https'],true); ?><button class="story-continue" id="downloadUnlockStart" type="button" <?=(!$downloadValid?'disabled':'')?>>বিজ্ঞাপন দেখে Download Unlock করুন <span>→</span></button><?php if(!$downloadValid):?><p class="unlock-warning">Admin Panel → Ads → Global Download Unlock Ad Link-এ একটি বৈধ URL সেট করুন।</p><?php endif;?><small class="unlock-footnote">Back করে এই পেজে ফিরলে Unlock হবে। Ad network সত্যিই বিজ্ঞাপন দেখিয়েছে কি না এই সাইট নিজে নিশ্চিত করতে পারে না। Refresh করলে Unlock আবার মুছে যাবে।</small></section></div>
<div class="story-unlock-modal video-success-modal download-success-modal" id="downloadSuccessBox" hidden><div class="story-unlock-backdrop" data-download-success-close></div><section class="story-unlock-box video-success-box" role="dialog" aria-modal="true" aria-labelledby="downloadSuccessTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-download-success-close>×</button><div class="unlock-icon video-success-icon" aria-hidden="true">✓</div><div class="section-kicker">DARK MEDIA • DOWNLOAD UNLOCKED</div><h2 id="downloadSuccessTitle">ভিডিওটি <span>ডাউনলোড করুন</span></h2><p class="unlock-description">অভিনন্দন! বিজ্ঞাপন দেখে আপনার Download Unlock হয়েছে। নিচের বাটনে চাপলে আপনার দেওয়া Global Download Link-এ নিয়ে যাওয়া হবে।</p><div class="unlock-perks"><span class="unlock-perk-icon">⬇</span><div><strong>Download প্রস্তুত</strong><small>আপনার Download access এখন সক্রিয়</small></div></div><a class="story-continue video-download-now" id="downloadSuccessAction" href="download.php?id=<?=$id?>&amp;token=<?=e($downloadPageNonce)?>">ভিডিওটি ডাউনলোড করুন <span>↓</span></a><small class="unlock-footnote">Refresh করলে Download Unlock আবার মুছে যাবে।</small><button class="unlock-back" type="button" data-download-success-close>Continue</button></section></div>
<div class="story-unlock-modal video-unlock-modal" id="unlockBox" hidden><div class="story-unlock-backdrop" data-video-unlock-close></div><section class="story-unlock-box" role="dialog" aria-modal="true" aria-labelledby="videoUnlockTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-video-unlock-close>×</button><div class="unlock-icon" aria-hidden="true">▶</div><div class="section-kicker">DARK MEDIA WATCH</div><h2 id="videoUnlockTitle">ভিডিও <span>Unlock</span> করুন</h2><p class="unlock-description">আপনার পছন্দের ভিডিও দেখতে একটি বিজ্ঞাপনের লিংক খুলুন। বিজ্ঞাপন দেখে ফিরে এলে ভিডিও Unlock হবে এবং Secret Telegram Join করার সুযোগ পাবেন।</p><div class="unlock-perks"><span class="unlock-perk-icon">✦</span><div><strong>সম্পূর্ণ ভিডিও দেখুন</strong><small>Unlock হলে সম্পূর্ণ ভিডিও দেখতে পাবেন</small></div></div><?php if($validPostAdUrl):?><a class="story-continue" id="videoUnlockStart" href="ad-gate.php?id=<?=$id?>" target="_blank" rel="noopener noreferrer">বিজ্ঞাপন দেখে ভিডিও Unlock করুন <span>→</span></a><?php else:?><p class="unlock-warning">Admin Panel → Post/Story Unlock Settings থেকে Post Unlock Ad Link সেট করুন।</p><?php endif;?><small class="unlock-footnote">বিজ্ঞাপন পেজ থেকে ফিরে এলে ভিডিও Unlock হবে</small><a class="unlock-back" href="ad-return.php?id=<?=$id?>&amp;auto=1">ফিরে এসে স্বয়ংক্রিয়ভাবে না খুললে এখানে চাপুন</a><a class="unlock-back" href="#" data-video-unlock-close>পরে দেখব</a></section></div>
<?php if($unlocked): ?>
<div class="story-unlock-modal video-success-modal" id="videoSuccessBox">
 <div class="story-unlock-backdrop" data-video-success-close></div>
 <section class="story-unlock-box video-success-box" role="dialog" aria-modal="true" aria-labelledby="videoSuccessTitle">
  <button class="story-unlock-close" type="button" aria-label="Close" data-video-success-close>×</button>
  <div class="unlock-icon video-success-icon" aria-hidden="true">✓</div>
  <div class="section-kicker">DARK MEDIA • ACCESS GRANTED</div>
  <h2 id="videoSuccessTitle">Your Video <span>Unlocked</span></h2>
  <p class="unlock-description">অভিনন্দন! আপনার ভিডিও সফলভাবে Unlock হয়েছে। এখন নিচের বাটনে চাপ দিয়ে আমাদের Secret Telegram Channel-এ Join করুন।</p>
  <div class="unlock-perks"><span class="unlock-perk-icon">✦</span><div><strong>ভিডিও Access সফল হয়েছে</strong><small>আপনার Unlock সম্পন্ন হয়েছে</small></div></div>
  <?php if($validTelegramJoinUrl): ?>
   <a class="story-continue video-telegram-join" href="<?=e($telegramJoinUrl)?>" target="_blank" rel="noopener noreferrer">Join Secret Telegram <span>↗</span></a>
  <?php else: ?>
   <p class="unlock-warning">Admin Panel → Post/Story Unlock Settings থেকে Post Unlock Telegram Link সেট করুন।</p>
  <?php endif; ?>
  <small class="unlock-footnote">আপনার ভিডিও Unlock হয়েছে। Telegram-এ Join করা ঐচ্ছিক।</small>
  <button class="unlock-back video-success-dismiss" type="button" data-video-success-close>Continue to website</button>
 </section>
</div>
<?php endif; ?>

<?php if($secretMasterEnabled): ?>
<div class="story-unlock-modal secret-channel-modal" id="secretChannelBox" hidden><div class="story-unlock-backdrop" data-secret-close></div><section class="story-unlock-box secret-channel-box" role="dialog" aria-modal="true" aria-labelledby="secretChannelTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-secret-close>×</button><div class="unlock-icon" aria-hidden="true">✦</div><div class="section-kicker">DARK MEDIA • EXCLUSIVE</div><h2 id="secretChannelTitle">Secret Channel <span>খুলুন</span></h2><p class="unlock-description">একটি বিজ্ঞাপন দেখে ফিরে এসে Secret Telegram Channel unlock করতে পারবেন। Premium Channel আলাদাভাবে Points দিয়ে কিনতে Referral section ব্যবহার করুন।</p><?php if($secretChannels): ?><button type="button" class="story-continue" id="secretChannelUnlock">বিজ্ঞাপন দেখে Unlock করুন <span>→</span></button><a class="unlock-back" href="referral.php">Points দিয়ে Premium Channel কিনতে Referral section-এ যান →</a><?php else: ?><p class="unlock-warning">Admin Panel → Telegram Settings থেকে Master Switch চালু করে Shared Advertisement URL এবং অন্তত একটি Telegram Channel সেট করুন।</p><?php endif; ?><small class="unlock-footnote">বিজ্ঞাপনের Tab থেকে এই পেজে ফিরে এলে Celebration Popup দেখানো হবে। Points-based Premium access Account-এর সাথে Database-এ সংরক্ষিত থাকে।</small></section></div>
<div class="story-unlock-modal secret-channel-success" id="secretChannelSuccess" hidden><div class="story-unlock-backdrop" data-secret-success-close></div><section class="story-unlock-box video-success-box" role="dialog" aria-modal="true" aria-labelledby="secretSuccessTitle"><button class="story-unlock-close" type="button" aria-label="Close" data-secret-success-close>×</button><div class="unlock-icon video-success-icon">🎉</div><div class="section-kicker">DARK MEDIA • ACCESS GRANTED</div><h2 id="secretSuccessTitle">Congratulations! <span>Unlocked</span></h2><p class="unlock-description" id="secretSuccessDescription">অভিনন্দন! Secret Channel সফলভাবে Unlock হয়েছে। এখন পছন্দের Telegram Channel-এ Join করুন।</p><div class="secret-channel-list secret-success-joins"><?php foreach($secretChannels as $channel): ?><a class="story-continue video-telegram-join" href="<?=e($channel['url'])?>" target="_blank" rel="noopener noreferrer">Join Secret Channel <?=$channel['id']?> <span>↗</span></a><?php endforeach; ?></div><small class="unlock-footnote">Browser Refresh করলে আবার বিজ্ঞাপন দেখে Unlock করতে হবে।</small><button class="unlock-back" type="button" data-secret-success-close>Continue</button></section></div>
<?php endif; ?>

<script>
(function(){
 var btn=document.getElementById('downloadAction'),box=document.getElementById('downloadUnlockBox'),successBox=document.getElementById('downloadSuccessBox'),start=document.getElementById('downloadUnlockStart'),pending=false,busy=false,nonce=<?=json_encode($downloadPageNonce)?>;
 function open(){if(box){box.hidden=false;document.body.classList.add('modal-open')}}
 function close(){if(box)box.hidden=true;if(successBox)successBox.hidden=true;document.body.classList.remove('modal-open')}
 function showSuccess(){if(box)box.hidden=true;if(successBox){successBox.hidden=false;document.body.classList.add('modal-open');}}
 if(btn&&btn.tagName==='A')btn.addEventListener('click',function(){if(window.dmCelebrate)window.dmCelebrate(btn,'Starting download...');});
 if(btn&&btn.tagName==='BUTTON')btn.addEventListener('click',function(){if(window.dmCelebrate)window.dmCelebrate(btn,'Download ready');open();});
 document.querySelectorAll('[data-download-close]').forEach(function(x){x.addEventListener('click',close)});
 document.querySelectorAll('[data-download-success-close]').forEach(function(x){x.addEventListener('click',function(){if(successBox)successBox.hidden=true;document.body.classList.remove('modal-open')})});
 if(start){start.addEventListener('click',function(){if(busy)return;if(window.dmCelebrate)window.dmCelebrate(start,'Opening ad...');busy=true;var w=window.open('download-ad-gate.php?nonce='+encodeURIComponent(nonce)+'&id=<?= (int)$id ?>','_blank');if(!w){busy=false;alert('নতুন Tab খোলা যায়নি। Browser-এর Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}pending=true;start.disabled=true;start.textContent='বিজ্ঞাপন খুলেছে · ফিরে আসুন';busy=false;});}
 async function verify(){if(!pending||busy)return;busy=true;try{var r=await fetch('download-return.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({nonce:nonce}),credentials:'same-origin',cache:'no-store'});var j=await r.json();if(j&&j.success){pending=false;var a=document.createElement('a');a.className=btn.className;a.id='downloadAction';a.href='download.php?id=<?= (int)$id ?>&token='+encodeURIComponent(nonce);a.innerHTML='⬇ '+<?=json_encode((string)setting('download_size_label','Download'))?>;a.addEventListener('click',function(){if(window.dmCelebrate)window.dmCelebrate(a,'Starting download...');});if(btn&&btn.parentNode)btn.replaceWith(a);btn=a;showSuccess();}else if(j&&j.error==='expired'){pending=false;if(start){start.disabled=false;start.innerHTML='বিজ্ঞাপন দেখে Download Unlock করুন <span>→</span>';}}}catch(e){/* Keep pending so the next focus/visibility event can retry. */}finally{busy=false}}
 window.addEventListener('focus',verify);
 window.addEventListener('pageshow',verify);
 document.addEventListener('visibilitychange',function(){if(!document.hidden)verify()});
})();
</script>
<script>
(function(){
 var u=document.getElementById('unlockBox'),w=document.getElementById('watch');
 var pendingKey='dm_video_ad_pending_<?= (int)$id ?>',wasHidden=false,returning=false;
 function openUnlock(){if(!u)return;u.hidden=false;document.body.classList.add('modal-open');}
 function closeUnlock(){if(!u)return;u.hidden=true;document.body.classList.remove('modal-open');}
 var successBox=document.getElementById('videoSuccessBox');
 if(successBox){document.body.classList.add('modal-open');document.querySelectorAll('[data-video-success-close]').forEach(function(x){x.addEventListener('click',function(){successBox.hidden=true;document.body.classList.remove('modal-open');});});}
 if(w)w.addEventListener('click',function(){if(window.dmCelebrate)window.dmCelebrate(w,'Unlock video');openUnlock();});
 document.querySelectorAll('[data-video-unlock-close]').forEach(function(x){x.addEventListener('click',function(ev){ev.preventDefault();closeUnlock();});});
 document.addEventListener('keydown',function(ev){if(ev.key==='Escape'&&u&&!u.hidden)closeUnlock();if(ev.key==='Escape'&&successBox&&!successBox.hidden){successBox.hidden=true;document.body.classList.remove('modal-open');}});
 var adStart=document.getElementById('videoUnlockStart');
 if(adStart){adStart.addEventListener('click',function(){try{sessionStorage.setItem(pendingKey,'1');}catch(e){};});}
 function handleReturn(){if(returning)return;var pending=false;try{pending=sessionStorage.getItem(pendingKey)==='1';}catch(e){}if(!pending)return;returning=true;try{sessionStorage.removeItem(pendingKey);}catch(e){}window.location.href='ad-return.php?id=<?= (int)$id ?>&auto=1';}
 document.addEventListener('visibilitychange',function(){if(document.hidden){wasHidden=true;}else if(wasHidden){wasHidden=false;handleReturn();}});
 window.addEventListener('pageshow',function(){if(wasHidden&&!document.hidden)handleReturn();});

 window.addEventListener('pageshow',function(){if(wasHidden&&!document.hidden)handleReturn();});
 var secretBox=document.getElementById('secretChannelBox'),secretSuccess=document.getElementById('secretChannelSuccess'),secretOpen=document.getElementById('secretChannelOpen'),secretUnlock=document.getElementById('secretChannelUnlock');
 var secretNonce='<?=e($secretPageNonce)?>',secretPending=false,secretBusy=false,secretWasHidden=false;
 function showSecret(){if(!secretBox)return;secretBox.hidden=false;document.body.classList.add('modal-open');}
 function hideSecret(){if(!secretBox)return;secretBox.hidden=true;document.body.classList.remove('modal-open');}
 function hideSecretSuccess(){if(!secretSuccess)return;secretSuccess.hidden=true;document.body.classList.remove('modal-open');}
 if(secretOpen)secretOpen.addEventListener('click',function(){if(window.dmCelebrate)window.dmCelebrate(secretOpen,'Secret Channel');showSecret();});
 document.querySelectorAll('[data-secret-close]').forEach(function(el){el.addEventListener('click',hideSecret);});
 document.querySelectorAll('[data-secret-success-close]').forEach(function(el){el.addEventListener('click',hideSecretSuccess);});
 if(secretUnlock)secretUnlock.addEventListener('click',function(){if(secretBusy||secretPending)return;if(window.dmCelebrate)window.dmCelebrate(secretUnlock,'Unlocking...');secretPending=true;secretBusy=true;var win=window.open('secret-channel-gate.php?nonce='+encodeURIComponent(secretNonce),'_blank');if(!win){secretPending=false;secretBusy=false;alert('নতুন Tab খোলা যায়নি। Browser-এর Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}secretUnlock.disabled=true;secretUnlock.textContent='বিজ্ঞাপন খুলেছে · ফিরে আসুন';secretBusy=false;});
 async function verifySecretReturn(){if(!secretPending||secretBusy)return;secretBusy=true;try{var response=await fetch('secret-channel-return.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({nonce:secretNonce}),credentials:'same-origin',cache:'no-store'});var result=await response.json();if(result&&result.success){secretPending=false;secretBox.hidden=true;secretSuccess.hidden=false;document.body.classList.add('modal-open');}else if(result&&result.error){secretPending=false;if(secretUnlock){secretUnlock.disabled=false;secretUnlock.textContent='Secret Channel Unlock করুন →';}}}catch(e){/* Keep pending state for retry on next focus event. */}finally{secretBusy=false;}}
 document.addEventListener('visibilitychange',function(){if(document.hidden){secretWasHidden=true;}else if(secretWasHidden){secretWasHidden=false;verifySecretReturn();}});
 window.addEventListener('focus',function(){if(secretWasHidden){secretWasHidden=false;verifySecretReturn();}});
 window.addEventListener('pageshow',function(){if(secretWasHidden&&!document.hidden){secretWasHidden=false;verifySecretReturn();}});

})();
</script>
<script>
(function(){
  const btn=document.getElementById('premiumAccessButton');
  const box=document.getElementById('premiumAccessBox');
  const success=document.getElementById('premiumAccessSuccess');
  const start=document.getElementById('premiumAccessStart');
  if(!btn||!box||!start)return;
  let popupWin=null,busy=false,poll=null;
  function openBox(){box.hidden=false;document.body.classList.add('modal-open');}
  function closeBox(){box.hidden=true;document.body.classList.remove('modal-open');}
  function openSuccess(){success.hidden=false;document.body.classList.add('modal-open');}
  function closeSuccess(){success.hidden=true;document.body.classList.remove('modal-open');}
  document.querySelectorAll('[data-premium-close]').forEach(function(x){x.addEventListener('click',closeBox)});
  document.querySelectorAll('[data-premium-success-close]').forEach(function(x){x.addEventListener('click',closeSuccess)});
  btn.addEventListener('click',openBox);
  start.addEventListener('click',function(){
    if(busy)return;
    busy=true;
    popupWin=window.open('premium-access-gate.php','_blank');
    if(!popupWin){busy=false;alert('নতুন Tab খোলা যায়নি। Browser-এর Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}
    start.disabled=true;start.textContent='বিজ্ঞাপন খুলেছে · ফিরে আসুন';
    let elapsed=0;
    poll=setInterval(async function(){
      elapsed+=1000;
      if(elapsed>180000){clearInterval(poll);busy=false;start.disabled=false;start.textContent='Premium Unlock করুন →';return;}
      try{
        const r=await fetch('premium-access-return.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:'{}',credentials:'same-origin',cache:'no-store'});
        const j=await r.json();
        if(j&&j.success){clearInterval(poll);busy=false;closeBox();openSuccess();if(window.dmCelebrate)window.dmCelebrate(btn,'Premium Unlocked!');}
      }catch(e){}
    },1000);
  });
  window.addEventListener('beforeunload',function(){if(poll)clearInterval(poll)});
})();
</script>
<script>
(function(){
 const like=document.getElementById('videoLikeButton'),count=document.getElementById('videoLikeCount'),share=document.getElementById('videoShareButton'),box=document.getElementById('shareRewardBox'),earn=document.getElementById('shareEarnButton'),status=document.getElementById('shareRewardStatus');
 if(like){like.addEventListener('click',async function(){like.disabled=true;try{const f=new FormData();f.append('video_id',like.dataset.videoId);f.append('csrf',like.dataset.csrf);const r=await fetch('like.php',{method:'POST',body:f,credentials:'same-origin',cache:'no-store'});const j=await r.json();if(j.success){like.classList.toggle('liked',!!j.liked);if(count)count.textContent=Number(j.count||0).toLocaleString();}}catch(e){}finally{like.disabled=false;}});}
 if(share&&box){share.addEventListener('click',function(){box.hidden=false;document.body.classList.add('modal-open');});document.querySelectorAll('[data-share-close]').forEach(x=>x.addEventListener('click',function(){box.hidden=true;document.body.classList.remove('modal-open');}));}
 if(earn){earn.addEventListener('click',async function(){earn.disabled=true;status.textContent='Share window খোলা হচ্ছে…';const url=window.location.href;const title=<?=json_encode((string)$p['title'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;try{let shared=false;if(navigator.share){await navigator.share({title:title,text:title,url:url});shared=true;}else if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(url);shared=true;}else{window.prompt('এই লিংকটি Copy করুন:',url);shared=true;}if(shared){const f=new FormData();f.append('video_id','<?=$id?>');f.append('csrf',<?=json_encode(csrf())?>);const r=await fetch('share.php',{method:'POST',body:f,credentials:'same-origin',cache:'no-store'});const j=await r.json();if(j.success&&j.awarded){status.textContent='🎉 <?=number_format($sharePoints)?> Points আপনার Referral account-এ যোগ হয়েছে।';}else if(j.success&&!j.awarded){status.textContent='এই ভিডিওর Share Reward আপনি আগেই পেয়েছেন।';}else if(j.error==='LOGIN_REQUIRED'){status.textContent='Points পেতে আগে Referral section থেকে Sign Up/Login করুন।';}else{status.textContent='Share হয়েছে, কিন্তু reward যোগ করা যায়নি।';}}}catch(e){status.textContent='Share বাতিল করা হয়েছে। আবার চেষ্টা করুন।'}finally{earn.disabled=false;}});}
})();
</script>
<script src="assets/saved.js" defer></script><?=setting('body_ad_code')?><?=setting('social_bar_code')?><?php legacy_popunder_script(); device_ad_script(); ?>
<?php if($missionWatchNonce!==''): ?>
<script>
(function(){
 var token=<?=json_encode($missionWatchNonce)?>,activeSeconds=0,sent=false,last=Date.now();
 function tick(){var now=Date.now(),delta=Math.min(2,Math.max(0,(now-last)/1000));last=now;if(!document.hidden&&document.hasFocus())activeSeconds+=delta;if(activeSeconds>=15&&!sent){sent=true;fetch('mission-progress.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',cache:'no-store',body:JSON.stringify({token:token})}).catch(function(){sent=false;});}}
 setInterval(tick,1000);
})();
</script>
<?php endif; ?>
</body></html>
