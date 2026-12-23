<?php
require 'functions.php';
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit('Method not allowed');}
$id=max(0,(int)($_GET['id']??0));$nonce=(string)($_GET['nonce']??'');
if(!preg_match('/^[a-f0-9]{48}$/',$nonce)){http_response_code(400);exit('Invalid story unlock request.');}
$page=$_SESSION['story_pages'][$nonce]??null;
if(!$page||((int)($page['story_id']??0)!==$id)||($page['created']??0)<time()-3600){http_response_code(403);exit('This story unlock request has expired. Please refresh the story page.');}
$check=db()->prepare('SELECT id FROM stories WHERE id=? AND active=1');$check->execute([$id]);if(!$check->fetchColumn()){http_response_code(404);exit('Story not found.');}
$url=trim((string)setting('story_unlock_url',''));$parts=$url!==''?parse_url($url):false;
if(!$parts||!in_array(strtolower($parts['scheme']??''),['http','https'],true)||empty($parts['host'])){http_response_code(503);exit('Story unlock ad link is not configured.');}
$_SESSION['story_pending'][$nonce]=['story_id'=>$id,'created'=>time()];
header('Cache-Control: no-store');header('Location: '.$url,true,302);exit;
