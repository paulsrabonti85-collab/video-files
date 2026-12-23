<?php
require __DIR__.'/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
function mission_progress_json($ok,$data=[],$status=200){http_response_code($status);echo json_encode(array_merge(['success'=>$ok],$data),JSON_UNESCAPED_UNICODE);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')mission_progress_json(false,['error'=>'method_not_allowed'],405);
$user=account_user();
if(!$user)mission_progress_json(false,['error'=>'login_required'],401);
$input=json_decode(file_get_contents('php://input'),true);$token=is_array($input)?(string)($input['token']??''):'';
if(!preg_match('/^[a-f0-9]{48}$/',$token)||empty($_SESSION['dm_mission_watch_tokens'][$token]))mission_progress_json(false,['error'=>'invalid_token'],400);
$entry=$_SESSION['dm_mission_watch_tokens'][$token];
if((int)($entry['user_id']??0)!==(int)$user['id']||(int)($entry['created']??0)>time()||(time()-(int)$entry['created'])<15){mission_progress_json(false,['error'=>'not_ready'],403);}
unset($_SESSION['dm_mission_watch_tokens'][$token]);
$videoId=(int)($entry['video_id']??0);
if($videoId<1)mission_progress_json(false,['error'=>'invalid_video'],400);
try{
  $q=db()->prepare('SELECT id FROM media WHERE id=? AND active=1 LIMIT 1');$q->execute([$videoId]);
  if(!$q->fetchColumn())mission_progress_json(false,['error'=>'video_unavailable'],404);
  ensure_v2_tables();
  $q=db()->query("SELECT id,daily FROM dm_v2_missions WHERE active=1 AND type='watch'");
  $updated=[];
  foreach($q->fetchAll() as $mission){
    $progressDate=!empty($mission['daily'])?date('Y-m-d'):'1000-01-01';
    $ins=db()->prepare('INSERT IGNORE INTO dm_v2_mission_progress(mission_id,user_id,video_id,progress_date) VALUES(?,?,?,?)');
    $ins->execute([(int)$mission['id'],(int)$user['id'],$videoId,$progressDate]);
    $count=db()->prepare('SELECT COUNT(*) FROM dm_v2_mission_progress WHERE mission_id=? AND user_id=? AND progress_date=?');
    $count->execute([(int)$mission['id'],(int)$user['id'],$progressDate]);
    $updated[]=['mission_id'=>(int)$mission['id'],'progress'=>(int)$count->fetchColumn()];
  }
  mission_progress_json(true,['video_id'=>$videoId,'missions'=>$updated]);
}catch(Throwable $e){mission_progress_json(false,['error'=>'progress_unavailable'],500);}
