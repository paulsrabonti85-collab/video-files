<?php
require 'functions.php';
$nonce=(string)($_GET['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);exit('Invalid unlock request.');}
$page=$_SESSION['secret_channel_pages'][$nonce]??null;
if(!$page||($page['created']??0)<time()-3600){http_response_code(410);exit('This unlock request has expired. Please refresh the video page.');}
if(setting('secret_channel_enabled','0')!=='1'){http_response_code(403);exit('Secret Channel is currently unavailable.');}
$ad=trim((string)setting('secret_channel_ad_url',''));
if(!$ad||!filter_var($ad,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($ad,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(503);exit('Advertisement destination is not configured.');}
$active=[];for($i=1;$i<=3;$i++){if(setting('secret_channel_'.$i.'_enabled','0')==='1'){$u=trim((string)setting('secret_channel_'.$i.'_url',''));if(filter_var($u,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($u,PHP_URL_SCHEME)),['http','https'],true))$active[]=$i;}}
if(!$active){http_response_code(503);exit('No Telegram channels are enabled.');}
$_SESSION['secret_channel_pending'][$nonce]=['created'=>time(),'post_id'=>(int)$page['post_id']];
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('Location: '.$ad,true,302);exit;
