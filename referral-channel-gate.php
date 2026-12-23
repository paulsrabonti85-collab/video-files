<?php
require 'functions.php';
$nonce=(string)($_GET['nonce']??''); $channelId=(int)($_GET['channel']??0);
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)||$channelId<1||$channelId>5){http_response_code(400);exit('Invalid unlock request.');}
$u=account_user(); if(!$u){http_response_code(401);exit('Please login first.');}
$channels=referral_premium_channels(); $channel=null; foreach($channels as $ch){if((int)$ch['id']===$channelId){$channel=$ch;break;}}
if(!$channel||!referral_channel_purchased((int)$u['id'],$channelId)){http_response_code(403);exit('এই Channel আগে Points দিয়ে কিনতে হবে।');}
$ad=trim((string)setting('secret_channel_ad_url',''));
if(!$ad||!filter_var($ad,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($ad,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(503);exit('Advertisement destination is not configured.');}
$_SESSION['referral_channel_pending'][$nonce]=['created'=>time(),'user_id'=>(int)$u['id'],'channel_id'=>$channelId];
header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('Location: '.$ad,true,302); exit;
