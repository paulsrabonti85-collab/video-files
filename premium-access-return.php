<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
$pending=$_SESSION['premium_access_pending']??''; $created=(int)($_SESSION['premium_access_pending_at']??0);
if(!$pending||!$created||time()-$created>1800){echo json_encode(['success'=>false,'error'=>'pending']);exit;}
unset($_SESSION['premium_access_pending'],$_SESSION['premium_access_pending_at']);
echo json_encode(['success'=>true]);
exit;
