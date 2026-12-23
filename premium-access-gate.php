<?php
require 'functions.php';
header('Cache-Control: no-store');
$ad=trim((string)setting('premium_access_ad_url',''));
$valid=$ad!==''&&filter_var($ad,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($ad,PHP_URL_SCHEME)),['http','https'],true);
if(!$valid){http_response_code(503);exit('Premium Access advertisement is not configured.');}
$nonce=bin2hex(random_bytes(24));
$_SESSION['premium_access_pending']=$nonce;
$_SESSION['premium_access_pending_at']=time();
header('Referrer-Policy: no-referrer');
header('Location: '.$ad,true,302);
exit;
