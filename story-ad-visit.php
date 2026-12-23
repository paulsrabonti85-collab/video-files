<?php
require 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$id = max(0, (int)($_POST['story_id'] ?? 0));
$nonce = (string)($_POST['nonce'] ?? '');

if (!$id || !preg_match('/^[a-f0-9]{48}$/', $nonce)) {
    http_response_code(403);
    exit('Invalid story unlock request. Please return to the story list and try again.');
}

// The nonce must belong to this exact story and remain within its validity window.
$page = $_SESSION['story_pages'][$nonce] ?? null;
if (!is_array($page)
    || (int)($page['story_id'] ?? 0) !== $id
    || (int)($page['created'] ?? 0) < time() - 3600) {
    unset($_SESSION['story_pending'][$nonce], $_SESSION['story_pages'][$nonce]);
    http_response_code(403);
    exit('Story unlock session expired. Please refresh the story list and try again.');
}

$check = db()->prepare('SELECT id FROM stories WHERE id = ? AND active = 1 LIMIT 1');
$check->execute([$id]);
if (!$check->fetchColumn()) {
    http_response_code(404);
    exit('Story not found or no longer available.');
}

$url = trim((string) setting('story_unlock_url', ''));
$parts = $url !== '' ? parse_url($url) : false;
if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
    http_response_code(503);
    exit('Story unlock advertisement link is not configured.');
}

// Keep each browser tab/request independent by indexing pending state by its nonce.
$_SESSION['story_pending'][$nonce] = ['story_id' => $id, 'created' => time()];
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: ' . $url, true, 302);
exit;
