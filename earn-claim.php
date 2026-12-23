<?php
require __DIR__.'/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $u = account_user();
    if (!$u) throw new Exception('LOGIN_REQUIRED');

    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    $nonce = (string)($data['nonce'] ?? '');
    if (!preg_match('/^[a-f0-9]{48}$/', $nonce)) throw new Exception('INVALID_SESSION');

    $token = $_SESSION['dm_earn_tokens'][$nonce] ?? null;
    if (!is_array($token) || (int)($token['uid'] ?? 0) !== (int)$u['id'] || empty($token['started'])) {
        throw new Exception('INVALID_SESSION');
    }

    $type = (string)($token['type'] ?? '');
    if (!in_array($type, ['video', 'story'], true)) throw new Exception('INVALID_CONTENT_TYPE');
    $contentId = (int)($token['id'] ?? 0);
    if ($contentId < 1) throw new Exception('INVALID_CONTENT');

    $required = $type === 'video'
        ? max(1, (int)setting('video_watch_seconds', '60'))
        : max(1, (int)setting('story_read_minutes', '2')) * 60;
    if (time() - (int)$token['started'] < $required) throw new Exception('NOT_COMPLETED');

    $points = max(0, min(100000, (int)setting($type === 'video' ? 'video_earn_points' : 'story_earn_points', $type === 'video' ? '5' : '2')));
    if ($points < 1) throw new Exception('REWARD_DISABLED');

    $ad = trim((string)setting($type === 'video' ? 'post_unlock_ad_url' : 'story_unlock_url', ''));
    if (!filter_var($ad, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($ad, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new Exception('AD_LINK_NOT_CONFIGURED');
    }

    // Credit immediately and atomically when the user presses Point Unlock.
    // uq_earn_once prevents a second credit for the same user/content pair.
    ensure_earn_wallet_tables();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $claim = $pdo->prepare('INSERT INTO dm_earn_claims(user_id,content_type,content_id,points,claim_date) VALUES(?,?,?,?,CURDATE())');
        $claim->execute([(int)$u['id'], $type, $contentId, $points]);

        $credit = $pdo->prepare('UPDATE dm_users SET points = points + ? WHERE id = ?');
        $credit->execute([$points, (int)$u['id']]);
        if ($credit->rowCount() !== 1) throw new Exception('ACCOUNT_UPDATE_FAILED');

        $ledger = $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,reference_id,note) VALUES(?,?,?,?,?)');
        $ledger->execute([(int)$u['id'], $points, $type === 'video' ? 'video_watch' : 'story_read', $contentId, ucfirst($type).' completion reward']);

        $balanceQuery = $pdo->prepare('SELECT points FROM dm_users WHERE id = ?');
        $balanceQuery->execute([(int)$u['id']]);
        $balance = (int)$balanceQuery->fetchColumn();
        $pdo->commit();
    } catch (Throwable $inner) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($inner instanceof PDOException && (string)$inner->getCode() === '23000') {
            throw new Exception('ALREADY_CLAIMED');
        }
        throw $inner;
    }

    // Keep a short-lived ad-gate record so the configured ad still opens.
    // The points have already been credited atomically above; return verification is not required.
    $_SESSION['dm_reward_pending'][$nonce] = [
        'uid' => (int)$u['id'], 'type' => $type, 'id' => $contentId,
        'points' => $points, 'created' => time(), 'ad' => $ad, 'credited' => true
    ];
    // Consume the earning token. Repeated requests cannot credit again.
    unset($_SESSION['dm_earn_tokens'][$nonce], $_SESSION['dm_reward_ad_visited'][$nonce]);

    echo json_encode([
        'success' => true,
        'credited' => true,
        'points' => $points,
        'balance' => $balance,
        'ad_url' => $ad
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
