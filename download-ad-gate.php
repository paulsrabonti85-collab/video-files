<?php
require 'functions.php';
$nonce=(string)($_GET['nonce']??'');
$id=(int)($_GET['id']??0);
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);exit('Invalid download unlock request.');}

// Download unlock is intentionally session based, but unlike the previous version
// the gate does not depend on the page request surviving a separate browser tab.
// Secret Channel uses the same pattern: the gate validates the video and creates
// a fresh pending session state when the ad is opened.
$page=$_SESSION['download_pages'][$nonce]??null;
if($page){
    $id=(int)($page['post_id']??0);
    if(($page['created']??0)<time()-3600){ unset($_SESSION['download_pages'][$nonce]); $id=0; }
}
if($id<=0){
    http_response_code(410);
    exit('This download unlock request has expired. Please refresh the video page.');
}
$s=db()->prepare('SELECT id FROM media WHERE id=? AND active=1');$s->execute([$id]);
if(!$s->fetchColumn()){http_response_code(404);exit('Video not found.');}
$url=trim((string)setting('download_unlock_ad_url',''));
if(!$url||!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(503);exit('Download unlock ad link is not configured.');}
$_SESSION['download_pending'][$nonce]=['created'=>time(),'post_id'=>$id];
session_write_close();
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('Location: '.$url,true,302);exit;
