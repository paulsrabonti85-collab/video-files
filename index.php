<?php
require 'functions.php';
$q=trim($_GET['q']??'');
$sort=$_GET['sort']??'latest';
$order=$sort==='popular'?'views DESC, id DESC':'id DESC';
if($q){$s=db()->prepare("SELECT * FROM media WHERE active=1 AND title LIKE ? ORDER BY $order");$s->execute(['%'.$q.'%']);$posts=$s->fetchAll();}
else $posts=db()->query("SELECT * FROM media WHERE active=1 ORDER BY $order")->fetchAll();
?><!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=e(setting('site_name','Dark Media'))?></title><?php if(setting('favicon_url')):?><link rel="icon" href="<?=e(setting('favicon_url'))?>"><?php endif;?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"><style>:root{--accent:<?=preg_match('/^#[0-9a-fA-F]{6}$/',setting('primary_color','#8878ff'))?e(setting('primary_color')):'#8878ff'?>}</style><?=setting('header_ad_code')?>
</head><body class="yt-body">
<?php site_header(); ?>
<main class="yt-main">
<div class="yt-category-bar"><a class="<?=($sort!=='popular'?'selected':'')?>" href="./">All</a><a href="./?sort=latest">Latest</a><a class="<?=($sort==='popular'?'selected':'')?>" href="./?sort=popular">Popular</a></div>
<?php render_ads('home_header'); render_ads('home_grid_before'); ?>
<section class="yt-feed" aria-label="Videos">
<?php $i=0; $adAfter=max(1,(int)ceil(count($posts)/2)); foreach($posts as $p): $i++; ?>
<article class="yt-video-card">
<div class="yt-thumb-wrap">
<a class="yt-thumbnail" href="post.php?id=<?=(int)$p['id']?>" aria-label="<?=e($p['title'])?>">
<img loading="lazy" decoding="async" src="<?=e(image_url($p['image_path']))?>" alt="<?=e($p['title'])?>">
<span class="yt-play-button" aria-hidden="true">▶</span>
<?php if(!empty($p['duration'])):?><span class="yt-duration"><?=e($p['duration'])?></span><?php endif;?>
</a>
<button class="yt-thumb-save save-toggle" type="button" data-save-type="video" data-save-id="<?=(int)$p['id']?>" data-save-title="<?=e($p['title'])?>" data-save-image="<?=e(image_url($p['image_path']))?>" aria-label="Save video">♡</button>
</div>
<div class="yt-video-info"><div class="yt-channel-avatar"><?php if(trim((string)setting('logo_url',''))!==''):?><img src="<?=e(image_url(setting('logo_url')))?>" alt="<?=e(setting('site_name','Dark Media'))?>"><?php else:?><?=e(strtoupper(substr(setting('site_name','D'),0,1)))?><?php endif;?></div>
<div class="yt-video-copy"><h2><a href="post.php?id=<?=(int)$p['id']?>"><?=e($p['title'])?></a></h2><div class="yt-channel-name"><?=e(setting('site_name','Dark Media'))?></div><div class="yt-video-stats"><span><?=number_format((int)($p['views']??0))?> views</span><span><?=!empty($p['created_at'])?e(date('M j, Y',strtotime($p['created_at']))):'Recently added'?></span><?php if(!empty($p['quality'])):?><span><?=e($p['quality'])?></span><?php endif;?></div></div>
</div>
</article>
<?php if($i===$adAfter) render_ads('home_grid_middle'); if($i===2 && setting('native_ad_code')): ?><div class="yt-legacy-ad"><?=setting('native_ad_code')?></div><?php endif; endforeach; ?>
</section>
<?php if(!$posts):?><div class="yt-empty"><strong>কোনো ভিডিও পাওয়া যায়নি</strong><p>অন্য কোনো শব্দ দিয়ে খুঁজে দেখুন।</p></div><?php endif;?>
<?php render_ads('home_footer'); ?>
</main>
<?php site_footer(); mobile_nav('home'); floating_telegram(); render_ads('site_footer'); ?>
<?=setting('body_ad_code')?><?=setting('social_bar_code')?><?=setting('popunder_code')?>
<?php device_ad_script(); ?>
<script src="assets/saved.js" defer></script></body></html>
