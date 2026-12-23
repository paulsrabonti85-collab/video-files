<?php
require 'functions.php';
$id=(int)($_GET['id']??0);$token=(string)($_GET['token']??'');
$s=db()->prepare('SELECT id FROM media WHERE id=? AND active=1');$s->execute([$id]);
if(!$s->fetchColumn()){http_response_code(404);exit('Video not found.');}
$state=$_SESSION['download_unlocked'][$id]??null;
if(!is_array($state)||!hash_equals((string)($state['nonce']??''),$token)){header('Location: post.php?id='.$id,true,303);exit;}
unset($_SESSION['download_unlocked'][$id]);
$url=trim((string)setting('download_global_url',''));
if(!$url||!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(503);exit('Global download link is not configured.');}
header('Cache-Control: no-store');header('Location: '.$url,true,302);exit;
