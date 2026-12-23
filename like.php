<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['success'=>false]);exit;}
try{ if(!hash_equals((string)csrf(),(string)($_POST['csrf']??''))) throw new Exception('Invalid request'); $r=toggle_video_like((int)($_POST['video_id']??0)); echo json_encode(['success'=>true]+$r); }catch(Throwable $x){http_response_code(400);echo json_encode(['success'=>false,'error'=>$x->getMessage()]);}
