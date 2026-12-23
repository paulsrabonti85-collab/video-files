<?php
require 'functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$id=(int)($_GET['id']??0);
if(($_GET['action']??'')==='clear'&&$id){unset($_SESSION['download_unlocked'][$id],$_SESSION['download_pending'][$id]);}
echo json_encode(['success'=>true]);
