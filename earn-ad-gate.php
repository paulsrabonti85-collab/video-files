<?php
require __DIR__.'/functions.php';
$nonce=(string)($_GET['nonce']??'');
$p=$_SESSION['dm_reward_pending'][$nonce]??null;
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)||!is_array($p)||($p['created']??0)<time()-3600){http_response_code(403);exit('Reward session expired.');}
$url=(string)($p['ad']??'');$parts=parse_url($url);
if(!in_array(strtolower($parts['scheme']??''),['http','https'],true)||empty($parts['host'])){http_response_code(400);exit('Invalid ad URL.');}
$alreadyVisited=!empty($_SESSION['dm_reward_ad_visited'][$nonce]);
if(!$alreadyVisited){$_SESSION['dm_reward_ad_visited'][$nonce]=time();}
header('Cache-Control: no-store, no-cache, must-revalidate');
$adJson=json_encode($url,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
$nonceJson=json_encode($nonce,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
?>
<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reward Unlock</title></head><body style="margin:0;background:#0d0d16;color:#fff;font:16px system-ui;display:grid;min-height:100vh;place-items:center;text-align:center"><main style="padding:28px;max-width:420px"><h2 id="status">বিজ্ঞাপন থেকে ফিরে আসা যাচাই করা হচ্ছে…</h2><p>এই Tab বন্ধ না করে বিজ্ঞাপন থেকে Back করুন।</p><button id="back" style="display:none;padding:12px 22px;border:0;border-radius:12px;background:#7047ed;color:white;font-weight:700">মূল পেজে ফিরে যান</button></main><script>
(function(){var nonce=<?=$nonceJson?>,ad=<?=$adJson?>,returned=<?php echo $alreadyVisited ? 'true' : 'false'; ?>;
function notify(){try{if(window.opener&&!window.opener.closed)window.opener.postMessage({type:'dm-earn-ad-return',nonce:nonce},location.origin);}catch(e){}document.getElementById('status').textContent='বিজ্ঞাপন থেকে ফিরে এসেছেন। মূল পেজে Points যোগ হচ্ছে…';document.getElementById('back').style.display='inline-block';try{window.close();}catch(e){}}
if(returned){notify();}else{window.addEventListener('pageshow',function(e){if(e.persisted){notify();}});setTimeout(function(){location.href=ad;},80);}
document.getElementById('back').onclick=function(){if(window.opener&&!window.opener.closed){window.opener.focus();}window.close();};
})();</script></body></html>
