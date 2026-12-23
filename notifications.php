<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');
try{ensure_engagement_tables();$since=(int)($_GET['since']??0);$q=db()->prepare('SELECT id,kind,title,message,url,created_at FROM dm_notifications WHERE id>? ORDER BY id DESC LIMIT 30');$q->execute([$since]);$rows=$q->fetchAll();echo json_encode(['success'=>true,'items'=>$rows,'latest_id'=>$rows?max(array_column($rows,'id')):$since]);}catch(Throwable $x){http_response_code(500);echo json_encode(['success'=>false,'items'=>[],'latest_id'=>0]);}
