<?php
require 'functions.php';
$guideDefaults = [
    'kicker' => 'DARK MEDIA • QUICK GUIDE',
    'title' => 'কীভাবে Dark Media ব্যবহার করবেন?',
    'description' => 'ভিডিও, Download, Secret Channel, গল্প এবং Referral Points—সবকিছু কীভাবে ব্যবহার ও Unlock করবেন তার সহজ গাইড।',
    'cards' => [
        ['icon'=>'▶','title'=>'কীভাবে ভিডিও Unlock করবেন','steps'=>['Home বা Explore থেকে পছন্দের ভিডিও খুলুন।','ভিডিও Lock থাকলে “বিজ্ঞাপন দেখে ভিডিও Unlock করুন” বাটনে চাপুন।','বিজ্ঞাপনের পেজে গিয়ে প্রয়োজনীয় সময় অপেক্ষা করে একই ব্রাউজারের আগের পেজে ফিরে আসুন।','ফিরে এলে ভিডিও Unlock হয়ে যাবে এবং ভিডিও দেখতে পারবেন।'],'button'=>'ভিডিও দেখুন →','url'=>'./'],
        ['icon'=>'⇩','title'=>'কীভাবে Download Unlock করবেন','steps'=>['ভিডিও পেজে Download বাটনে চাপুন।','“বিজ্ঞাপন দেখে Download Unlock করুন” বাটনে চাপুন।','Admin-এর দেওয়া বিজ্ঞাপন লিংক খুলবে।','বিজ্ঞাপন থেকে Back করে ভিডিও পেজে ফিরুন।','Unlock সফল হলে Download বাটন ব্যবহার করে ফাইল Download করুন।','Browser Refresh করলে Download Unlock আবার করতে হতে পারে।'],'button'=>'ভিডিও দেখুন →','url'=>'./'],
        ['icon'=>'👑','title'=>'কীভাবে Premium Unlock করবেন','steps'=>['Video Card-এর 👑 Premium বাটনে চাপুন।','সামনে “Premium Unlock করুন” Popup আসবে।','Popup-এর Premium Unlock বাটনে চাপলে Admin-এর দেওয়া বিজ্ঞাপন লিংক খুলবে।','বিজ্ঞাপন দেখে একই ব্রাউজারে Back করে Dark Media-তে ফিরে আসুন।','ফিরে এলে Premium Celebration Popup দেখাবে।','Celebration Popup-এর Referral Section বাটনে চাপুন।','তারপর Sign Up/Login করে Referral Points সংগ্রহ করুন এবং প্রতিটি Premium Channel আলাদাভাবে কিনে আবার Ad দেখে Unlock করুন।','Browser Refresh করলে Premium-এর temporary unlock আবার করতে হবে।'],'button'=>'Premium Unlock করুন →','url'=>'referral.php'],
        ['icon'=>'📖','title'=>'কীভাবে গল্প Unlock করবেন','steps'=>['Golpo থেকে পছন্দের গল্প খুলুন।','গল্প Lock থাকলে “বিজ্ঞাপন দেখে গল্প Unlock করুন” বাটনে চাপুন।','বিজ্ঞাপনের পেজে যান এবং একই ব্রাউজারের আগের পেজে ফিরে আসুন।','ফিরে এলে গল্প Unlock হবে এবং পুরো গল্প পড়তে পারবেন।'],'button'=>'গল্প দেখুন →','url'=>'stories.php'],
        ['icon'=>'↗','title'=>'কীভাবে Refer করবেন','steps'=>['Refer সেকশনে গিয়ে আগে Sign Up করুন।','Account থাকলে Login করুন।','আপনার নিজের Referral Link Copy করুন।','বন্ধু বা পরিচিতদের সেই Link দিয়ে Sign Up করতে বলুন।','Valid Referral হলে আপনার Account-এ Points যোগ হবে।','আপনার Points Logout বা Refresh করলেও Database-এ সংরক্ষিত থাকবে।'],'button'=>'Refer করুন →','url'=>'referral.php'],
        ['icon'=>'★','title'=>'কীভাবে Referral Points দিয়ে Channel কিনবেন','steps'=>['Refer সেকশনে Login করা অবস্থায় Premium Channels দেখুন।','যে Channel কিনতে চান সেটি নির্বাচন করুন।','সেই Channel-এর প্রয়োজনীয় Points থাকতে হবে।','“Points দিয়ে Channel কিনুন” বাটনে চাপুন।','Points কেটে শুধু ওই Channel-এর Purchase/Access তৈরি হবে।','অন্য Channel কিনতে হলে আবার আলাদা Points খরচ করতে হবে।'],'button'=>'Premium Channel →','url'=>'referral.php'],
        ['icon'=>'🔓','title'=>'Channel কেনার পর কীভাবে Unlock করবেন','steps'=>['কেনা Channel-এর “Unlock Channel” বাটনে চাপুন।','“Channel Unlock করুন” Popup-এ “বিজ্ঞাপন দেখে Unlock করুন” চাপুন।','Admin-এর দেওয়া বিজ্ঞাপন লিংক খুলবে।','বিজ্ঞাপন থেকে Back করে Referral সেকশনে ফিরুন।','ফিরে এলে Celebration Popup-এ ওই Channel-এর Telegram Join Link পাবেন।','একই Channel-এর Unlock আবার করতে হলে আবার বিজ্ঞাপন দেখতে হবে।','Browser Refresh করলে temporary unlock শেষ হবে—তাই আবার Unlock → Ad → Back করতে হবে।'],'button'=>'Referral Section →','url'=>'referral.php']
    ],
    'note' => 'Unlock বা Referral Points সংক্রান্ত কোনো সমস্যা হলে একই Account দিয়ে Login করে আবার চেষ্টা করুন। বিজ্ঞাপন থেকে ফিরে আসার সময় একই ব্রাউজার/Tab ব্যবহার করুন এবং প্রয়োজন হলে Pop-up blocker বন্ধ রাখুন।'
];
$guideData = json_decode(setting('guide_content',''), true);
$oldGuideTitles = ['কীভাবে ভিডিও দেখবেন','কীভাবে গল্প পড়বেন','গল্প কীভাবে Unlock করবেন','কীভাবে Referral ব্যবহার করবেন'];
$requiredGuideTitles = ['কীভাবে ভিডিও Unlock করবেন','কীভাবে Download Unlock করবেন','কীভাবে Secret Channel Unlock করবেন','কীভাবে গল্প Unlock করবেন','কীভাবে Refer করবেন','কীভাবে Referral Points দিয়ে Channel কিনবেন','Channel কেনার পর কীভাবে Unlock করবেন'];
$existingTitles = is_array($guideData['cards'] ?? null) ? array_column($guideData['cards'], 'title') : [];
$isOldDefaultGuide = is_array($guideData) && !empty($guideData['cards']) && count($guideData['cards']) <= 4 && count(array_intersect($oldGuideTitles, $existingTitles)) >= 2;
$hasCompleteGuide = count(array_intersect($requiredGuideTitles, $existingTitles)) === count($requiredGuideTitles);
if (!is_array($guideData) || $isOldDefaultGuide || !$hasCompleteGuide) $guideData = $guideDefaults;
$guideCards = is_array($guideData['cards'] ?? null) ? $guideData['cards'] : [];
?>
<!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?=e($guideData['title'] ?? 'কীভাবে ব্যবহার করবেন?')?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css"></head><body class="yt-body">
<?php site_header(); render_ads('guide_header'); ?>
<main class="yt-main guide-page">
<section class="guide-hero"><span class="section-kicker"><?=e($guideData['kicker'] ?? '')?></span><h1><?=e($guideData['title'] ?? '')?></h1><p><?=nl2br(e($guideData['description'] ?? ''))?></p></section>
<section class="guide-grid" aria-label="ব্যবহারবিধি">
<?php foreach($guideCards as $card):?><article class="guide-card"><div class="guide-icon"><?=e($card['icon'] ?? '•')?></div><h2><?=e($card['title'] ?? '')?></h2><?php if(!empty($card['steps']) && is_array($card['steps'])):?><ol><?php foreach($card['steps'] as $step):?><li><?=e($step)?></li><?php endforeach;?></ol><?php endif;?><?php if(!empty($card['button']) && !empty($card['url'])):?><a class="guide-link" href="<?=e($card['url'])?>"><?=e($card['button'])?></a><?php endif;?></article><?php endforeach;?>
</section>
<?php render_ads('guide_middle'); ?>
<?php if(trim((string)($guideData['note'] ?? ''))!==''):?><div class="guide-tip"><?=nl2br(e($guideData['note']))?></div><?php endif;?>
</main>
<?php render_ads('guide_footer'); site_footer(); mobile_nav('guide'); floating_telegram(); ?><?=device_ad_script()?>
</body></html>
