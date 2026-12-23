<?php
require 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$id = max(0, (int) ($_POST['story_id'] ?? 0));
$nonce = (string) ($_POST['nonce'] ?? '');

if (!$id || !preg_match('/^[a-f0-9]{48}$/', $nonce)) {
    http_response_code(403);
    exit('Invalid story unlock request.');
}

$pending = $_SESSION['story_pending'][$nonce] ?? null;
$page = $_SESSION['story_pages'][$nonce] ?? null;
$valid = is_array($pending)
    && is_array($page)
    && (int) ($pending['story_id'] ?? 0) === $id
    && (int) ($page['story_id'] ?? 0) === $id
    && (int) ($pending['created'] ?? 0) >= time() - 3600
    && (int) ($page['created'] ?? 0) >= time() - 3600;

if (!$valid) {
    http_response_code(403);
    exit('Story unlock session expired or invalid. Please return to the story list and try again.');
}

$check = db()->prepare('SELECT id FROM stories WHERE id = ? AND active = 1 LIMIT 1');
$check->execute([$id]);
if (!$check->fetchColumn()) {
    unset($_SESSION['story_pending'][$nonce], $_SESSION['story_pages'][$nonce]);
    http_response_code(404);
    exit('Story not found or no longer available.');
}

// Consume only this request's nonce; other stories/tabs remain untouched.
unset($_SESSION['story_pending'][$nonce], $_SESSION['story_pages'][$nonce]);
$_SESSION['story_unlocked_once'][$id] = true;

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: story.php?id=' . $id, true, 303);
exit;
