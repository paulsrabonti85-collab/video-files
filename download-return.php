<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
$data=json_decode(file_get_contents('php://input'),true)?:[];$nonce=(string)($data['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);echo json_encode(['success'=>false,'error'=>'invalid']);exit;}
$pending=$_SESSION['download_pending'][$nonce]??null;
if(!$pending||($pending['created']??0)<time()-1800){unset($_SESSION['download_pending'][$nonce]);http_response_code(409);echo json_encode(['success'=>false,'error'=>'expired']);exit;}
$id=(int)($pending['post_id']??0);
$s=db()->prepare('SELECT id FROM media WHERE id=? AND active=1');$s->execute([$id]);
if(!$s->fetchColumn()){unset($_SESSION['download_pending'][$nonce]);http_response_code(404);echo json_encode(['success'=>false,'error'=>'video']);exit;}
unset($_SESSION['download_pending'][$nonce]);
$_SESSION['download_unlocked'][$id]=['nonce'=>$nonce,'created'=>time()];
echo json_encode(['success'=>true,'verification'=>'return-detected']);exit;
