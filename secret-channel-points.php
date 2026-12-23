<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'error'=>'method']);exit;}
try {
  if(!account_logged_in()) throw new Exception('login_required');
  unlock_premium_channel_for_current_user();
  echo json_encode(['success'=>true,'channels'=>active_secret_channels()]);
} catch(Throwable $x){ http_response_code(409); echo json_encode(['success'=>false,'error'=>$x->getMessage()]); }
