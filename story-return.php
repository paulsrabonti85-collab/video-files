<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
$raw=file_get_contents('php://input');$data=json_decode($raw,true);$nonce=(string)($data['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);echo json_encode(['success'=>false,'error'=>'invalid']);exit;}
$pending=$_SESSION['story_pending'][$nonce]??null;$page=$_SESSION['story_pages'][$nonce]??null;
if(!is_array($pending)||!is_array($page)||(int)($pending['story_id']??0)<1||(int)($pending['story_id']??0)!==(int)($page['story_id']??0)||($pending['created']??0)<time()-3600||($page['created']??0)<time()-3600){unset($_SESSION['story_pending'][$nonce],$_SESSION['story_pages'][$nonce]);http_response_code(409);echo json_encode(['success'=>false,'error'=>'expired']);exit;}
$id=(int)($pending['story_id']??0);$check=db()->prepare('SELECT id FROM stories WHERE id=? AND active=1');$check->execute([$id]);
if(!$check->fetchColumn()){unset($_SESSION['story_pending'][$nonce],$_SESSION['story_pages'][$nonce]);http_response_code(404);echo json_encode(['success'=>false,'error'=>'story']);exit;}
unset($_SESSION['story_pending'][$nonce],$_SESSION['story_pages'][$nonce]);$_SESSION['story_unlocked_once'][$id]=true;
echo json_encode(['success'=>true,'story_id'=>$id]);exit;
