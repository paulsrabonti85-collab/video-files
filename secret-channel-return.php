<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
$data=json_decode(file_get_contents('php://input'),true)?:[];$nonce=(string)($data['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);echo json_encode(['success'=>false,'error'=>'invalid']);exit;}
$page=$_SESSION['secret_channel_pages'][$nonce]??null;$pending=$_SESSION['secret_channel_pending'][$nonce]??null;
if(!$page||!$pending||($pending['created']??0)<time()-1800||($page['created']??0)<time()-3600){http_response_code(409);echo json_encode(['success'=>false,'error'=>'expired']);exit;}
if(setting('secret_channel_enabled','0')!=='1'){unset($_SESSION['secret_channel_pending'][$nonce]);http_response_code(409);echo json_encode(['success'=>false,'error'=>'disabled']);exit;}
$channels=[];for($i=1;$i<=3;$i++){if(setting('secret_channel_'.$i.'_enabled','0')==='1'){$u=trim((string)setting('secret_channel_'.$i.'_url',''));if(filter_var($u,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($u,PHP_URL_SCHEME)),['http','https'],true))$channels[]=$i;}}
if(!$channels){unset($_SESSION['secret_channel_pending'][$nonce]);http_response_code(409);echo json_encode(['success'=>false,'error'=>'no_channels']);exit;}
unset($_SESSION['secret_channel_pending'][$nonce]);echo json_encode(['success'=>true,'channels'=>$channels]);exit;
