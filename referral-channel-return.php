<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
$data=json_decode(file_get_contents('php://input'),true)?:[]; $nonce=(string)($data['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);echo json_encode(['success'=>false,'error'=>'invalid']);exit;}
$pending=$_SESSION['referral_channel_pending'][$nonce]??null; $u=account_user();
if(!$pending||!$u||((int)$pending['user_id']!==(int)$u['id'])||($pending['created']??0)<time()-1800){http_response_code(409);echo json_encode(['success'=>false,'error'=>'expired']);exit;}
$channelId=(int)$pending['channel_id'];
$channels=referral_premium_channels(); $channel=null; foreach($channels as $ch){if((int)$ch['id']===$channelId){$channel=$ch;break;}}
if(!$channel||!referral_channel_purchased((int)$u['id'],$channelId)){unset($_SESSION['referral_channel_pending'][$nonce]);http_response_code(409);echo json_encode(['success'=>false,'error'=>'not_purchased']);exit;}
unset($_SESSION['referral_channel_pending'][$nonce]);
echo json_encode(['success'=>true,'channel_id'=>$channelId,'name'=>$channel['name'],'url'=>$channel['url']]);
