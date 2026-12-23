<?php
require_once __DIR__.'/config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function db() {
    static $p = null;
    if (!$p) $p = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    return $p;
}

/** Additive compatibility migration for externally hosted databases. */
function ensure_media_video_url_column() {
    static $done = false;
    if ($done) return;
    $columns = db()->query('SHOW COLUMNS FROM media')->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('video_url', $columns, true)) {
        try {
            db()->exec('ALTER TABLE media ADD COLUMN video_url TEXT NULL AFTER image_path');
        } catch (Throwable $x) {
            // A concurrent first request may have added the same column already.
            $columns = db()->query('SHOW COLUMNS FROM media')->fetchAll(PDO::FETCH_COLUMN, 0);
            if (!in_array('video_url', $columns, true)) throw $x;
        }
    }
    try { if (!in_array('embed_code',$columns,true)) db()->exec('ALTER TABLE media ADD COLUMN embed_code MEDIUMTEXT NULL AFTER video_url'); } catch(Throwable $x) {}
    $done = true;
}

/** Convert supported video links into a safe player descriptor. */
function media_video_source($url) {
    $url = trim((string)$url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) return null;
    $parts = parse_url($url);
    if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http','https'], true)) return null;
    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';
    $query = [];
    parse_str($parts['query'] ?? '', $query);
    $id = '';
    if (in_array($host, ['youtu.be','www.youtu.be'], true)) {
        $id = trim($path, '/');
    } elseif (preg_match('/(^|\.)(youtube\.com|youtube-nocookie\.com)$/', $host)) {
        if (preg_match('~^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{6,})~', $path, $m)) $id = $m[1];
        elseif (!empty($query['v'])) $id = (string)$query['v'];
    }
    if ($id !== '' && preg_match('/^[A-Za-z0-9_-]{6,}$/', $id)) {
        return ['type'=>'iframe', 'src'=>'https://www.youtube-nocookie.com/embed/'.rawurlencode($id).'?autoplay=1&rel=0'];
    }
    if (preg_match('/(^|\.)vimeo\.com$/', $host) || $host === 'player.vimeo.com') {
        if (preg_match('~/(?:video/)?([0-9]{5,})~', $path, $m)) return ['type'=>'iframe','src'=>'https://player.vimeo.com/video/'.$m[1].'?autoplay=1'];
    }
    if (preg_match('/(^|\.)dailymotion\.com$/', $host)) {
        if (preg_match('~/(?:video|embed/video)/([A-Za-z0-9]+)~', $path, $m)) return ['type'=>'iframe','src'=>'https://www.dailymotion.com/embed/video/'.rawurlencode($m[1]).'?autoplay=1'];
    }
    if (preg_match('/\.(mp4|webm|ogv|ogg)$/i', $path)) return ['type'=>'file','src'=>$url];
    // Other HTTP(S) links are treated as provider embed pages; some sites disallow iframe playback.
    return ['type'=>'iframe','src'=>$url];
}
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function setting($k, $d='') {
    static $a = null;
    if ($a === null) {
        $a = [];
        try { foreach (db()->query('SELECT setting_key,setting_value FROM settings') as $r) $a[$r['setting_key']]=$r['setting_value']; }
        catch (Throwable $x) { return $d; }
    }
    return $a[$k] ?? $d;
}
function ensure_staff_content_log_table() {
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS staff_content_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            staff_id INT UNSIGNED NOT NULL,
            content_type ENUM('post','story') NOT NULL,
            content_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_staff_content (content_type,content_id),
            KEY idx_staff_content_staff (staff_id,content_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done = true;
    } catch (Throwable $x) {}
}
function log_staff_content($type,$contentId) {
    if (!is_staff() || !$contentId || !in_array($type,['post','story'],true)) return;
    ensure_staff_content_log_table();
    try {
        $q=db()->prepare('INSERT INTO staff_content_log(staff_id,content_type,content_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE staff_id=VALUES(staff_id)');
        $q->execute([(int)$_SESSION['staff_id'],$type,(int)$contentId]);
    } catch (Throwable $x) {}
}


function ensure_staff_reward_tables() {
    static $done=false; if($done)return;
    ensure_staff_table(); ensure_staff_content_log_table();
    try {
      $cols=db()->query("SHOW COLUMNS FROM admin_staff")->fetchAll(PDO::FETCH_COLUMN,0);
      if(!in_array('referral_code',$cols,true)) db()->exec("ALTER TABLE admin_staff ADD referral_code VARCHAR(24) NULL UNIQUE");
      $logCols=db()->query("SHOW COLUMNS FROM staff_content_log")->fetchAll(PDO::FETCH_COLUMN,0);
      if(!in_array('review_status',$logCols,true)) db()->exec("ALTER TABLE staff_content_log ADD review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
      db()->exec("CREATE TABLE IF NOT EXISTS staff_reward_ledger (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, staff_id INT UNSIGNED NOT NULL,
        points_delta INT NOT NULL DEFAULT 0, money_delta DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        reward_type VARCHAR(32) NOT NULL, reference_key VARCHAR(100) NOT NULL,
        note VARCHAR(255) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_staff_reward_ref (reward_type,reference_key), KEY idx_staff_reward_staff(staff_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      db()->exec("CREATE TABLE IF NOT EXISTS staff_withdrawals (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, staff_id INT UNSIGNED NOT NULL,
        amount DECIMAL(12,2) NOT NULL, method VARCHAR(40) NOT NULL, account_details VARCHAR(190) NOT NULL,
        status ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
        admin_note VARCHAR(255) NOT NULL DEFAULT '', created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL, KEY idx_staff_withdraw_staff(staff_id,status)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
      $done=true;
    } catch(Throwable $x) { throw new Exception('Staff reward database setup failed: '.$x->getMessage()); }
}
function staff_code_for($staffId) {
    ensure_staff_reward_tables(); $q=db()->prepare('SELECT referral_code FROM admin_staff WHERE id=?');$q->execute([(int)$staffId]);$code=$q->fetchColumn();
    if(!$code){$code='ST'.strtoupper(bin2hex(random_bytes(5)));db()->prepare('UPDATE admin_staff SET referral_code=? WHERE id=?')->execute([$code,(int)$staffId]);}
    return $code;
}
function capture_staff_referral() {
    $code=strtoupper(trim((string)($_GET['staff_ref']??''))); if(!preg_match('/^ST[A-F0-9]{10}$/',$code))return;
    ensure_staff_reward_tables(); $q=db()->prepare('SELECT id FROM admin_staff WHERE referral_code=? AND active=1 LIMIT 1');$q->execute([$code]);$id=(int)$q->fetchColumn();
    if($id){setcookie('dm_staff_ref',(string)$id,['expires'=>time()+2592000,'path'=>'/','samesite'=>'Lax']);$_COOKIE['dm_staff_ref']=(string)$id;}
}
function staff_totals($staffId) {
    ensure_staff_reward_tables();$q=db()->prepare('SELECT COALESCE(SUM(points_delta),0) points,COALESCE(SUM(money_delta),0) money FROM staff_reward_ledger WHERE staff_id=?');$q->execute([(int)$staffId]);$r=$q->fetch()?:[];
    $q=db()->prepare("SELECT COALESCE(SUM(amount),0) amount FROM staff_withdrawals WHERE staff_id=? AND status IN ('approved','paid')");$q->execute([(int)$staffId]);$paid=(float)$q->fetchColumn();
    $q=db()->prepare("SELECT COALESCE(SUM(amount),0) amount FROM staff_withdrawals WHERE staff_id=? AND status='pending'");$q->execute([(int)$staffId]);$pending=(float)$q->fetchColumn();
    return ['points'=>(int)($r['points']??0),'earned'=>(float)($r['money']??0),'withdrawn'=>$paid,'pending'=>$pending,'available'=>max(0,(float)($r['money']??0)-$paid-$pending)];
}
function staff_reward_once($staffId,$points,$money,$type,$reference,$note) {
    ensure_staff_reward_tables();$q=db()->prepare('INSERT IGNORE INTO staff_reward_ledger(staff_id,points_delta,money_delta,reward_type,reference_key,note) VALUES(?,?,?,?,?,?)');
    $q->execute([(int)$staffId,(int)$points,(float)$money,$type,(string)$reference,substr((string)$note,0,255)]);return $q->rowCount()===1;
}
function staff_approve_content($type,$contentId) {
    ensure_staff_reward_tables(); if(!in_array($type,['post','story'],true))throw new Exception('Invalid content type');
    $pdo=db();$pdo->beginTransaction();try{
      $q=$pdo->prepare('SELECT staff_id,review_status FROM staff_content_log WHERE content_type=? AND content_id=? FOR UPDATE');$q->execute([$type,(int)$contentId]);$log=$q->fetch();$staffId=(int)($log['staff_id']??0);if(!$staffId)throw new Exception('Staff submission not found');if(($log['review_status']??'pending')!=='pending')throw new Exception('This staff submission has already been reviewed');
      $table=$type==='post'?'media':'stories';$pdo->prepare("UPDATE `$table` SET active=1 WHERE id=?")->execute([(int)$contentId]);
      $points=(int)setting($type==='post'?'staff_post_points':'staff_story_points',$type==='post'?'5':'2');$money=(float)setting($type==='post'?'staff_post_money':'staff_story_money','0.10');
      $key=$type.':'.(int)$contentId;
      $q=$pdo->prepare('INSERT IGNORE INTO staff_reward_ledger(staff_id,points_delta,money_delta,reward_type,reference_key,note) VALUES(?,?,?,?,?,?)');$q->execute([$staffId,$points,$money,'content_approval',$key,ucfirst($type).' approved']);
      $pdo->prepare("UPDATE staff_content_log SET review_status='approved' WHERE content_type=? AND content_id=?")->execute([$type,(int)$contentId]);
      $pdo->commit();return true;
    }catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}

function ensure_account_referral_tables() {
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS dm_users (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            referral_code VARCHAR(32) NOT NULL,
            referred_by_user_id BIGINT UNSIGNED NULL,
            points INT NOT NULL DEFAULT 0,
            premium_unlocked TINYINT(1) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_login_at TIMESTAMP NULL DEFAULT NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_dm_users_email(email), UNIQUE KEY uq_dm_users_referral(referral_code),
            KEY idx_dm_users_referrer(referred_by_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_referral_relations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referrer_user_id BIGINT UNSIGNED NOT NULL,
            referred_user_id BIGINT UNSIGNED NOT NULL,
            referral_code VARCHAR(32) NOT NULL,
            status ENUM('valid','rejected') NOT NULL DEFAULT 'valid',
            points_awarded INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_dm_referred_user(referred_user_id),
            KEY idx_dm_referrer(referrer_user_id), KEY idx_dm_ref_code(referral_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_points_ledger (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            amount INT NOT NULL,
            type VARCHAR(40) NOT NULL,
            reference_id BIGINT UNSIGNED NULL,
            note VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY idx_dm_points_user(user_id), KEY idx_dm_points_ref(reference_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_premium_unlocks (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            points_spent INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_dm_premium_user(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_referral_channel_purchases (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            channel_id INT NOT NULL,
            points_spent INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id), UNIQUE KEY uq_dm_ref_channel_purchase(user_id,channel_id), KEY idx_dm_ref_channel_user(user_id), KEY idx_dm_ref_channel_expiry(expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // Existing installations may already have the purchase table from an earlier version.
        // Add the 1-month expiry field incrementally without dropping or recreating any existing data.
        try { db()->exec("ALTER TABLE dm_referral_channel_purchases ADD COLUMN expires_at DATETIME NULL DEFAULT NULL AFTER created_at"); } catch (Throwable $x) {}
        try { db()->exec("ALTER TABLE dm_referral_channel_purchases ADD KEY idx_dm_ref_channel_expiry (expires_at)"); } catch (Throwable $x) {}
        try { db()->exec("UPDATE dm_referral_channel_purchases SET expires_at=DATE_ADD(created_at, INTERVAL 1 MONTH) WHERE expires_at IS NULL"); } catch (Throwable $x) {}
        $done = true;
    } catch (Throwable $x) {}
}
function ensure_engagement_tables() {
    static $done=false; if($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS dm_video_likes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            video_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NULL,
            visitor_hash VARCHAR(64) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_dm_like_user(video_id,user_id),
            UNIQUE KEY uq_dm_like_visitor(video_id,visitor_hash),
            KEY idx_dm_like_video(video_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_video_shares (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            video_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            points_awarded INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_dm_share_user(video_id,user_id), KEY idx_dm_share_video(video_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS dm_notifications (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            kind VARCHAR(30) NOT NULL DEFAULT 'announcement',
            title VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            url VARCHAR(500) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_dm_notifications_created(created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done=true;
    } catch(Throwable $x) {}
}
function create_notification($kind,$title,$message,$url='') {
    ensure_engagement_tables();
    try { $q=db()->prepare('INSERT INTO dm_notifications(kind,title,message,url) VALUES(?,?,?,?)'); $q->execute([substr((string)$kind,0,30),substr((string)$title,0,180),(string)$message,substr((string)$url,0,500)]); return (int)db()->lastInsertId(); } catch(Throwable $x){ return 0; }
}
function video_like_count($videoId) {
    ensure_engagement_tables(); try { $q=db()->prepare('SELECT COUNT(*) FROM dm_video_likes WHERE video_id=?');$q->execute([(int)$videoId]);return (int)$q->fetchColumn(); } catch(Throwable $x){ return 0; }
}
function video_liked_by_current_visitor($videoId) {
    ensure_engagement_tables(); $u=account_user();
    try {
        if($u){$q=db()->prepare('SELECT id FROM dm_video_likes WHERE video_id=? AND user_id=? LIMIT 1');$q->execute([(int)$videoId,(int)$u['id']]);}
        else {$h=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.($_SERVER['HTTP_USER_AGENT']??''));$q=db()->prepare('SELECT id FROM dm_video_likes WHERE video_id=? AND visitor_hash=? LIMIT 1');$q->execute([(int)$videoId,$h]);}
        return (bool)$q->fetchColumn();
    } catch(Throwable $x){return false;}
}
function toggle_video_like($videoId) {
    ensure_engagement_tables(); $videoId=(int)$videoId; if(!$videoId) throw new Exception('Invalid video');
    $u=account_user();
    if($u){$q=db()->prepare('SELECT id FROM dm_video_likes WHERE video_id=? AND user_id=? LIMIT 1');$q->execute([$videoId,(int)$u['id']]);$id=$q->fetchColumn();if($id){db()->prepare('DELETE FROM dm_video_likes WHERE id=?')->execute([(int)$id]);$liked=false;}else{db()->prepare('INSERT INTO dm_video_likes(video_id,user_id,visitor_hash) VALUES(?,?,NULL)')->execute([$videoId,(int)$u['id']]);$liked=true;}}
    else{$h=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.($_SERVER['HTTP_USER_AGENT']??''));$q=db()->prepare('SELECT id FROM dm_video_likes WHERE video_id=? AND visitor_hash=? LIMIT 1');$q->execute([$videoId,$h]);$id=$q->fetchColumn();if($id){db()->prepare('DELETE FROM dm_video_likes WHERE id=?')->execute([(int)$id]);$liked=false;}else{db()->prepare('INSERT INTO dm_video_likes(video_id,user_id,visitor_hash) VALUES(?,NULL,?)')->execute([$videoId,$h]);$liked=true;}}
    return ['liked'=>$liked,'count'=>video_like_count($videoId)];
}
function reward_video_share($videoId) {
    ensure_account_referral_tables(); ensure_engagement_tables(); $u=account_user(); if(!$u) throw new Exception('LOGIN_REQUIRED'); $videoId=(int)$videoId;
    $points=max(1,min(10000,(int)setting('share_reward_points','2'))); $pdo=db(); $pdo->beginTransaction();
    try{$q=$pdo->prepare('SELECT id FROM dm_video_shares WHERE video_id=? AND user_id=? LIMIT 1');$q->execute([$videoId,(int)$u['id']]);if($q->fetchColumn()){ $pdo->commit(); return ['awarded'=>false,'points'=>0,'balance'=>(int)$u['points']]; }
      $pdo->prepare('INSERT INTO dm_video_shares(video_id,user_id,points_awarded) VALUES(?,?,?)')->execute([$videoId,(int)$u['id'],$points]);
      $pdo->prepare('UPDATE dm_users SET points=points+? WHERE id=?')->execute([$points,(int)$u['id']]);
      $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,reference_id,note) VALUES(?,?,?,?,?)')->execute([(int)$u['id'],$points,'video_share',$videoId,'Video share reward']);
      $pdo->commit(); return ['awarded'=>true,'points'=>$points,'balance'=>(int)$u['points']+$points];
    }catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}

function ensure_earn_wallet_tables(){
 static $done=false;if($done)return;
 ensure_account_referral_tables();
 $pdo=db();
 $pdo->exec("CREATE TABLE IF NOT EXISTS dm_earn_claims (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,content_type ENUM('video','story') NOT NULL,content_id BIGINT UNSIGNED NOT NULL,points INT NOT NULL,claim_date DATE NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_earn_once(user_id,content_type,content_id),KEY idx_earn_user(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("CREATE TABLE IF NOT EXISTS dm_user_withdrawals (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,points INT NOT NULL,amount DECIMAL(12,2) NOT NULL,method VARCHAR(30) NOT NULL,account_details VARCHAR(190) NOT NULL,status ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',admin_note VARCHAR(255) NOT NULL DEFAULT '',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL,KEY idx_user_withdraw(user_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $done=true;
}
function earn_balance($uid){ensure_earn_wallet_tables();$q=db()->prepare('SELECT points FROM dm_users WHERE id=?');$q->execute([(int)$uid]);return (int)$q->fetchColumn();}
function earn_money_value($points){$rate=max(1,(int)setting('withdraw_points_per_unit','100'));$money=max(0,(float)setting('withdraw_money_per_unit','10'));return round(((int)$points/$rate)*$money,2);}
function issue_earn_token($type,$id,$uid){$nonce=bin2hex(random_bytes(24));$_SESSION['dm_earn_tokens'][$nonce]=['type'=>$type,'id'=>(int)$id,'uid'=>(int)$uid,'at'=>time()];return $nonce;}

function ensure_notification_seed() { ensure_engagement_tables(); }

function account_user() {
    if (empty($_SESSION['dm_user_id'])) return null;
    ensure_account_referral_tables();
    try { $q=db()->prepare('SELECT * FROM dm_users WHERE id=? AND active=1 LIMIT 1'); $q->execute([(int)$_SESSION['dm_user_id']]); return $q->fetch() ?: null; } catch(Throwable $x){ return null; }
}
function account_logged_in() { return account_user() !== null; }
function generate_user_referral_code() { return 'DM-'.strtoupper(substr(bin2hex(random_bytes(6)),0,8)); }
function find_referral_owner_user($code) {
    ensure_account_referral_tables();
    if (!preg_match('/^DM-[A-Z0-9]{8}$/',$code)) return null;
    try { $q=db()->prepare('SELECT * FROM dm_users WHERE referral_code=? AND active=1 LIMIT 1'); $q->execute([$code]); return $q->fetch() ?: null; } catch(Throwable $x){ return null; }
}
function ensure_user_referral_code($userId) {
    ensure_account_referral_tables();
    do { $code=generate_user_referral_code(); $q=db()->prepare('SELECT id FROM dm_users WHERE referral_code=? LIMIT 1'); $q->execute([$code]); } while($q->fetchColumn());
    db()->prepare('UPDATE dm_users SET referral_code=? WHERE id=?')->execute([$code,(int)$userId]);
    return $code;
}
/**
 * Ensure the shared V2 mission tables exist without altering existing tables.
 * CREATE TABLE IF NOT EXISTS deliberately leaves any existing V2 schema and
 * records untouched.
 */
function ensure_v2_tables() {
    static $done = false;
    if ($done) return;
    db()->exec("CREATE TABLE IF NOT EXISTS dm_v2_missions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        description TEXT NULL,
        points INT NOT NULL DEFAULT 1,
        type VARCHAR(40) NOT NULL DEFAULT 'custom',
        target_url TEXT NULL,
        daily TINYINT(1) NOT NULL DEFAULT 0,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_dm_v2_missions_active (active),
        KEY idx_dm_v2_missions_type (type)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    db()->exec("CREATE TABLE IF NOT EXISTS dm_v2_mission_claims (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        mission_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        claim_date DATE NULL,
        points_awarded INT NOT NULL DEFAULT 0,
        claimed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_dm_v2_claims_mission (mission_id),
        KEY idx_dm_v2_claims_user (user_id),
        KEY idx_dm_v2_claims_date (claim_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Add the target count incrementally; never drop or rebuild either shared V2 table.
    try { db()->exec("ALTER TABLE dm_v2_missions ADD COLUMN target_count INT UNSIGNED NOT NULL DEFAULT 1 AFTER points"); } catch (Throwable $x) {}
    // Per-user, per-mission, per-video progress. Daily missions are separated by date;
    // one-time missions use the fixed date 1000-01-01.
    db()->exec("CREATE TABLE IF NOT EXISTS dm_v2_mission_progress (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        mission_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        video_id BIGINT UNSIGNED NOT NULL,
        progress_date DATE NOT NULL,
        completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_dm_v2_mission_video (mission_id,user_id,video_id,progress_date),
        KEY idx_dm_v2_progress_user (user_id,mission_id,progress_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function ensure_mission_tables() {
    static $done=false; if($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS dm_mission_claims (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            mission_key VARCHAR(50) NOT NULL,
            claim_date DATE NOT NULL,
            points_awarded INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_dm_mission_claim(user_id,mission_key,claim_date),
            KEY idx_dm_mission_user(user_id,claim_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done=true;
    } catch(Throwable $x) {}
}
function referral_missions() {
    return [
        ['key'=>'daily_checkin','icon'=>'📅','title'=>'Daily Check-in','description'=>'আজ একবার Check-in করে bonus Points নিন।','target'=>1,'reward'=>5,'unit'=>'Check-in'],
        ['key'=>'share_3_videos','icon'=>'📤','title'=>'Share 3 Videos','description'=>'আজ 3টি Video Share করে extra Points নিন।','target'=>3,'reward'=>10,'unit'=>'Shares'],
        ['key'=>'refer_1_friend','icon'=>'👥','title'=>'Refer 1 Friend','description'=>'আজ অন্তত 1টি successful referral complete করুন।','target'=>1,'reward'=>15,'unit'=>'Referral'],
    ];
}
function referral_mission_progress($userId,$missionKey) {
    $userId=(int)$userId; $key=(string)$missionKey; $today=date('Y-m-d');
    ensure_mission_tables(); ensure_engagement_tables(); ensure_account_referral_tables();
    try {
        if($key==='daily_checkin') return 1;
        if($key==='share_3_videos') { $q=db()->prepare('SELECT COUNT(*) FROM dm_video_shares WHERE user_id=? AND DATE(created_at)=?'); $q->execute([$userId,$today]); return (int)$q->fetchColumn(); }
        if($key==='refer_1_friend') { $q=db()->prepare("SELECT COUNT(*) FROM dm_referral_relations WHERE referrer_user_id=? AND status='valid' AND DATE(created_at)=?"); $q->execute([$userId,$today]); return (int)$q->fetchColumn(); }
    } catch(Throwable $x) {}
    return 0;
}
function referral_mission_claimed($userId,$missionKey) {
    ensure_mission_tables();
    try { $q=db()->prepare('SELECT id FROM dm_mission_claims WHERE user_id=? AND mission_key=? AND claim_date=? LIMIT 1'); $q->execute([(int)$userId,(string)$missionKey,date('Y-m-d')]); return (bool)$q->fetchColumn(); } catch(Throwable $x){ return false; }
}
function claim_referral_mission($missionKey) {
    $u=account_user(); if(!$u) throw new Exception('Mission complete করতে Login করুন।');
    $mission=null; foreach(referral_missions() as $m){if($m['key']===(string)$missionKey){$mission=$m;break;}}
    if(!$mission) throw new Exception('Mission পাওয়া যায়নি।');
    ensure_mission_tables(); ensure_account_referral_tables();
    $progress=referral_mission_progress((int)$u['id'],$mission['key']);
    if($progress < (int)$mission['target']) throw new Exception('Mission এখনও complete হয়নি।');
    $pdo=db(); $pdo->beginTransaction();
    try {
        $today=date('Y-m-d');
        $q=$pdo->prepare('SELECT id FROM dm_mission_claims WHERE user_id=? AND mission_key=? AND claim_date=? LIMIT 1 FOR UPDATE');
        $q->execute([(int)$u['id'],$mission['key'],$today]);
        if($q->fetchColumn()){ $pdo->commit(); return ['awarded'=>false,'points'=>0,'balance'=>account_points()]; }
        $points=(int)$mission['reward'];
        $pdo->prepare('UPDATE dm_users SET points=points+? WHERE id=?')->execute([$points,(int)$u['id']]);
        $pdo->prepare('INSERT INTO dm_mission_claims(user_id,mission_key,claim_date,points_awarded) VALUES(?,?,?,?)')->execute([(int)$u['id'],$mission['key'],$today,$points]);
        $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,reference_id,note) VALUES(?,?,?,?,?)')->execute([(int)$u['id'],$points,'mission',null,'Mission reward: '.$mission['title']]);
        $pdo->commit();
        return ['awarded'=>true,'points'=>$points,'balance'=>account_points()];
    } catch(Throwable $x){ if($pdo->inTransaction())$pdo->rollBack(); throw $x; }
}
function referral_leaderboard($limit=10) {
    ensure_account_referral_tables(); $limit=max(3,min(50,(int)$limit));
    try {
        $q=db()->query("SELECT id,name,points FROM dm_users WHERE active=1 ORDER BY points DESC, id ASC LIMIT ".$limit);
        return $q->fetchAll();
    } catch(Throwable $x){ return []; }
}
function account_points() { $u=account_user(); return $u ? (int)$u['points'] : 0; }
function premium_unlock_cost() { return max(1,(int)setting('referral_premium_cost','50')); }
function referral_reward_points() { return max(1,(int)setting('referral_reward_points','10')); }
function referral_code_for_current_user() { $u=account_user(); return $u ? $u['referral_code'] : ''; }
function referral_account_stats($userId) {
    ensure_account_referral_tables();
    $q=db()->prepare("SELECT COUNT(*) FROM dm_referral_relations WHERE referrer_user_id=? AND status='valid'");$q->execute([(int)$userId]);$valid=(int)$q->fetchColumn();
    $q=db()->prepare("SELECT COUNT(*) FROM dm_referral_relations WHERE referrer_user_id=? AND status='rejected'");$q->execute([(int)$userId]);$rejected=(int)$q->fetchColumn();
    return ['valid'=>$valid,'rejected'=>$rejected,'points'=>account_points(),'cost'=>premium_unlock_cost()];
}
function register_account($name,$email,$password,$refCode='') {
    ensure_account_referral_tables();
    $name=trim($name); $email=strtolower(trim($email));
    if ($name==='' || mb_strlen($name)>120) throw new Exception('নামটি সঠিকভাবে দিন।');
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new Exception('সঠিক Email দিন।');
    if (strlen($password)<8) throw new Exception('Password কমপক্ষে 8 characters হতে হবে।');
    $existing=db()->prepare('SELECT id FROM dm_users WHERE email=? LIMIT 1');$existing->execute([$email]);if($existing->fetchColumn())throw new Exception('এই Email দিয়ে ইতিমধ্যে Account আছে।');
    $owner=find_referral_owner_user($refCode); $ownerId=$owner?(int)$owner['id']:null;
    $pdo=db(); $pdo->beginTransaction();
    try {
        do { $code=generate_user_referral_code(); $q=$pdo->prepare('SELECT id FROM dm_users WHERE referral_code=? LIMIT 1');$q->execute([$code]); } while($q->fetchColumn());
        $q=$pdo->prepare('INSERT INTO dm_users(name,email,password_hash,referral_code,referred_by_user_id) VALUES(?,?,?,?,?)');
        $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$code,$ownerId]);
        $newId=(int)$pdo->lastInsertId();
        if($ownerId && $ownerId!==$newId) {
            $reward=referral_reward_points();
            $q=$pdo->prepare("INSERT INTO dm_referral_relations(referrer_user_id,referred_user_id,referral_code,status,points_awarded) VALUES(?,?,?,?,?)");
            $q->execute([$ownerId,$newId,$refCode,'valid',$reward]); $relationId=(int)$pdo->lastInsertId();
            $pdo->prepare('UPDATE dm_users SET points=points+? WHERE id=?')->execute([$reward,$ownerId]);
            $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,reference_id,note) VALUES(?,?,?,?,?)')->execute([$ownerId,$reward,'referral',$relationId,'Successful referral reward']);
        }
        $staffRef=(int)($_COOKIE['dm_staff_ref']??0);
        if($staffRef>0){
            $sq=$pdo->prepare('SELECT id FROM admin_staff WHERE id=? AND active=1');$sq->execute([$staffRef]);
            if($sq->fetchColumn()){
                $sp=(int)setting('staff_referral_points','10');$sm=(float)setting('staff_referral_money','1.00');
                $pdo->prepare('INSERT IGNORE INTO staff_reward_ledger(staff_id,points_delta,money_delta,reward_type,reference_key,note) VALUES(?,?,?,?,?,?)')->execute([$staffRef,$sp,$sm,'referral_signup','user:'.$newId,'New account referral']);
            }
        }
        $pdo->commit();
    } catch(Throwable $x) { if($pdo->inTransaction())$pdo->rollBack(); throw $x; }
    session_regenerate_id(true); $_SESSION['dm_user_id']=$newId; $_SESSION['dm_user_email']=$email; $_SESSION['dm_user_name']=$name;
    return account_user();
}
function login_account($email,$password) {
    ensure_account_referral_tables(); $q=db()->prepare('SELECT * FROM dm_users WHERE email=? AND active=1 LIMIT 1');$q->execute([strtolower(trim($email))]);$u=$q->fetch();
    if(!$u || !password_verify($password,$u['password_hash'])) throw new Exception('Email অথবা password সঠিক নয়।');
    session_regenerate_id(true); $_SESSION['dm_user_id']=$u['id']; $_SESSION['dm_user_email']=$u['email']; $_SESSION['dm_user_name']=$u['name'];
    db()->prepare('UPDATE dm_users SET last_login_at=NOW() WHERE id=?')->execute([(int)$u['id']]); return account_user();
}
function logout_account() { unset($_SESSION['dm_user_id'],$_SESSION['dm_user_email'],$_SESSION['dm_user_name']); }
function unlock_premium_channel_for_current_user() {
    $u=account_user(); if(!$u) throw new Exception('Premium Channel unlock করতে Login করুন।');
    ensure_account_referral_tables(); $cost=premium_unlock_cost(); $pdo=db(); $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT * FROM dm_users WHERE id=? FOR UPDATE');$q->execute([(int)$u['id']]);$u=$q->fetch();
        if(!$u) throw new Exception('Account পাওয়া যায়নি।');
        $already=(int)$u['premium_unlocked']===1; if($already){$pdo->commit();return true;}
        if((int)$u['points']<$cost) throw new Exception('Premium Channel unlock করতে আরও '.($cost-(int)$u['points']).' Points প্রয়োজন।');
        $pdo->prepare('UPDATE dm_users SET points=points-?,premium_unlocked=1 WHERE id=?')->execute([$cost,(int)$u['id']]);
        $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,note) VALUES(?,?,?,?)')->execute([(int)$u['id'],-$cost,'premium_unlock','Premium Secret Channel unlocked']);
        $pdo->prepare('INSERT INTO dm_premium_unlocks(user_id,points_spent) VALUES(?,?)')->execute([(int)$u['id'],$cost]);
        $pdo->commit(); return true;
    } catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}
function user_has_premium_channel() { $u=account_user(); return $u && (int)$u['premium_unlocked']===1; }
function active_secret_channels() {
    if(setting('secret_channel_enabled','0')!=='1') return [];
    $out=[];for($i=1;$i<=3;$i++){ $u=trim((string)setting('secret_channel_'.$i.'_url','')); if(setting('secret_channel_'.$i.'_enabled','0')==='1' && filter_var($u,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($u,PHP_URL_SCHEME)),['http','https'],true)) $out[]=['id'=>$i,'url'=>$u]; }
    return $out;
}

function referral_premium_channel_cost($channelId) {
    $id=max(1,min(5,(int)$channelId));
    $default=50;
    return max(1,(int)setting('referral_premium_channel_'.$id.'_cost',(string)$default));
}
function referral_premium_channels() {
    $out=[];
    for($i=1;$i<=5;$i++){
        $u=trim((string)setting('referral_premium_channel_'.$i.'_url',''));
        $name=trim((string)setting('referral_premium_channel_'.$i.'_name',''));
        $req=max(0,(int)setting('referral_premium_channel_'.$i.'_referrals','0'));
        $cost=referral_premium_channel_cost($i);
        if($u!=='' && filter_var($u,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($u,PHP_URL_SCHEME)),['http','https'],true)) $out[]=['id'=>$i,'url'=>$u,'name'=>$name!==''?$name:'Premium Secret Channel '.$i,'required_referrals'=>$req,'cost'=>$cost];
    }
    return $out;
}
function referral_purchased_channel_ids($userId) {
    ensure_account_referral_tables();
    $q=db()->prepare('SELECT channel_id FROM dm_referral_channel_purchases WHERE user_id=? AND (expires_at IS NULL OR expires_at>NOW()) ORDER BY channel_id ASC');$q->execute([(int)$userId]);
    return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
}
function referral_channel_purchase($userId,$channelId) {
    ensure_account_referral_tables();
    $q=db()->prepare('SELECT * FROM dm_referral_channel_purchases WHERE user_id=? AND channel_id=? LIMIT 1');$q->execute([(int)$userId,(int)$channelId]);
    return $q->fetch() ?: null;
}
function referral_channel_purchased($userId,$channelId) {
    $purchase=referral_channel_purchase((int)$userId,(int)$channelId);
    return $purchase && (!$purchase['expires_at'] || strtotime($purchase['expires_at'])>time());
}
function purchase_referral_channel($channelId) {
    $u=account_user(); if(!$u) throw new Exception('Channel কিনতে Login করুন।');
    $channelId=(int)$channelId; $channels=referral_premium_channels(); $channel=null;
    foreach($channels as $ch){if((int)$ch['id']===$channelId){$channel=$ch;break;}}
    if(!$channel) throw new Exception('এই Premium Channel পাওয়া যায়নি।');
    ensure_account_referral_tables(); $pdo=db(); $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT * FROM dm_users WHERE id=? FOR UPDATE');$q->execute([(int)$u['id']]);$user=$q->fetch();
        if(!$user) throw new Exception('Account পাওয়া যায়নি।');
        $q=$pdo->prepare('SELECT * FROM dm_referral_channel_purchases WHERE user_id=? AND channel_id=? FOR UPDATE');$q->execute([(int)$u['id'],$channelId]);$purchase=$q->fetch();
        if($purchase && (!$purchase['expires_at'] || strtotime($purchase['expires_at'])>time())) { $pdo->commit(); return true; }
        $cost=(int)$channel['cost']; if((int)$user['points']<$cost) throw new Exception('এই Channel কিনতে আরও '.($cost-(int)$user['points']).' Points প্রয়োজন।');
        $pdo->prepare('UPDATE dm_users SET points=points-? WHERE id=?')->execute([$cost,(int)$u['id']]);
        if($purchase){
            $pdo->prepare('UPDATE dm_referral_channel_purchases SET points_spent=?,created_at=CURRENT_TIMESTAMP,expires_at=DATE_ADD(NOW(), INTERVAL 1 MONTH) WHERE id=?')->execute([$cost,(int)$purchase['id']]);
            $purchaseId=(int)$purchase['id'];
        } else {
            $pdo->prepare('INSERT INTO dm_referral_channel_purchases(user_id,channel_id,points_spent,expires_at) VALUES(?,?,?,DATE_ADD(NOW(), INTERVAL 1 MONTH))')->execute([(int)$u['id'],$channelId,$cost]);
            $purchaseId=(int)$pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO dm_points_ledger(user_id,amount,type,reference_id,note) VALUES(?,?,?,?,?)')->execute([(int)$u['id'],-$cost,'referral_channel_purchase',$channelId,'Purchased Premium Referral Channel #'.$channelId.' for 1 month']);
        if($channelId===1){$pdo->prepare('UPDATE dm_users SET premium_unlocked=1 WHERE id=?')->execute([(int)$u['id']]);}
        $pdo->commit(); return true;
    } catch(Throwable $x){if($pdo->inTransaction())$pdo->rollBack();throw $x;}
}
function referral_unlocked_channels($userId) {
    $channels=referral_premium_channels(); $purchased=array_flip(referral_purchased_channel_ids((int)$userId)); $out=[];
    foreach($channels as $channel){if(isset($purchased[(int)$channel['id']]))$out[]=$channel;}
    return $out;
}

function ensure_referral_table() {
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS referral_codes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(32) NOT NULL,
            owner_hash CHAR(64) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), UNIQUE KEY uq_ref_code(code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS referral_visits (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            referral_code VARCHAR(32) NOT NULL,
            visitor_hash CHAR(64) NOT NULL,
            landing_path VARCHAR(255) NOT NULL DEFAULT '',
            visit_date DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ref_visit(referral_code,visitor_hash,visit_date),
            KEY idx_ref_code(referral_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done = true;
    } catch (Throwable $x) {}
}
function referral_owner_hash() {
    $seed=$_SERVER['REMOTE_ADDR']??'unknown'; $ua=$_SERVER['HTTP_USER_AGENT']??'';
    return hash('sha256',$seed.'|'.$ua.'|'.session_id());
}
function generate_referral_code() { return 'DM-'.strtoupper(substr(bin2hex(random_bytes(5)),0,8)); }
function get_or_create_referral_code() {
    ensure_referral_table();
    $cookie=$_COOKIE['dm_ref_owner_code']??'';
    if (preg_match('/^DM-[A-Z0-9]{8}$/',$cookie)) { $q=db()->prepare('SELECT code FROM referral_codes WHERE code=? LIMIT 1');$q->execute([$cookie]); if($q->fetchColumn()) return $cookie; }
    do {$code=generate_referral_code();$q=db()->prepare('SELECT id FROM referral_codes WHERE code=?');$q->execute([$code]);} while($q->fetchColumn());
    db()->prepare('INSERT INTO referral_codes(code,owner_hash) VALUES(?,?)')->execute([$code,referral_owner_hash()]);
    setcookie('dm_ref_owner_code',$code,['expires'=>time()+31536000,'path'=>'/','samesite'=>'Lax']); $_COOKIE['dm_ref_owner_code']=$code; return $code;
}
function capture_referral() {
    $ref=trim((string)($_GET['ref']??'')); if(!preg_match('/^DM-[A-Z0-9]{8}$/',$ref)) return;
    ensure_referral_table(); $q=db()->prepare('SELECT code,owner_hash FROM referral_codes WHERE code=? LIMIT 1');$q->execute([$ref]);$owner=$q->fetch(); if(!$owner) return;
    if(!hash_equals((string)$owner['owner_hash'],referral_owner_hash())) { $vh=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.($_SERVER['HTTP_USER_AGENT']??'')); $path=substr(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)?:'',0,255); try{$q=db()->prepare('INSERT IGNORE INTO referral_visits(referral_code,visitor_hash,landing_path,visit_date) VALUES(?,?,?,?,CURDATE())');$q->execute([$ref,$vh,$path]);}catch(Throwable $x){} }
    setcookie('dm_referred_by',$ref,['expires'=>time()+2592000,'path'=>'/','samesite'=>'Lax']); $_COOKIE['dm_referred_by']=$ref;
}
function referral_stats($code) { ensure_referral_table(); $q=db()->prepare('SELECT COUNT(*) FROM referral_visits WHERE referral_code=?');$q->execute([$code]); return ['visits'=>(int)$q->fetchColumn()]; }
function ensure_staff_table() {
    static $done = false;
    if ($done) return;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS admin_staff (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email VARCHAR(190) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_admin_staff_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $done = true;
    } catch (Throwable $x) { /* Existing admin site must keep working if migration is unavailable. */ }
}

function ensure_v2_sso_secret(){
    $secret=trim((string)setting('v2_sso_secret',''));
    if($secret!=='') return $secret;
    try { $secret=bin2hex(random_bytes(32)); save_setting('v2_sso_secret',$secret); return $secret; } catch(Throwable $x){ return ''; }
}
function v2_base_url(){
    $u=trim((string)setting('v2_base_url',''));
    return valid_http_url($u)?rtrim($u,'/') : '';
}
function valid_http_url($u){
    return $u!=='' && filter_var($u,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($u,PHP_URL_SCHEME)),['http','https'],true);
}
function v2_sso_url($path='index.php'){
    $base=v2_base_url(); if($base==='') return '';
    $uid=(int)($_SESSION['dm_user_id']??0);
    $payload=['uid'=>$uid,'exp'=>time()+300,'nonce'=>bin2hex(random_bytes(8))];
    $raw=base64_encode(json_encode($payload,JSON_UNESCAPED_SLASHES));
    $token=rtrim(strtr($raw,'+/','-_'),'=');
    $sig=hash_hmac('sha256',$token,ensure_v2_sso_secret());
    return $base.'/'.ltrim($path,'/').'?sso='.rawurlencode($token.'.'.$sig);
}
function admin() { return !empty($_SESSION['admin_id']) || !empty($_SESSION['staff_id']); }
function is_staff() { return !empty($_SESSION['staff_id']) && empty($_SESSION['admin_id']); }
function is_super_admin() { return !empty($_SESSION['admin_id']); }
function guard() { if (!admin()) { header('Location: login.php'); exit; } ensure_staff_table(); }
function guard_super_admin() { guard(); if (!is_super_admin()) { http_response_code(403); exit('Admin access required'); } }
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
function check_csrf() { if (!hash_equals($_SESSION['csrf']??'', $_POST['csrf']??'')) { http_response_code(403); exit('Invalid request'); } }
function save_setting($k,$v) {
    $s=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $s->execute([$k,$v]);
}
function img_upload($f) {
    if (($f['error']??4)===4) return null;
    if (($f['error']??1)!==0 || ($f['size']??0)>8388608) throw new Exception('Image upload failed or exceeds 8 MB');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $map=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    if (!isset($map[$mime])) throw new Exception('Use JPG, PNG, WEBP or GIF');
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0755,true);
    $n=bin2hex(random_bytes(12)).'.'.$map[$mime];
    if (!move_uploaded_file($f['tmp_name'],UPLOAD_DIR.$n)) throw new Exception('Could not save image');
    return $n;
}
function image_url($p) { return preg_match('~^https?://~i',(string)$p) ? $p : UPLOAD_URL.rawurlencode((string)$p); }
function site_favicon_tag() {
    $icon=trim((string)setting('favicon_url',''));
    if ($icon==='') return '';
    $url=image_url($icon);
    return '<link rel="icon" href="'.e($url).'"><link rel="apple-touch-icon" href="'.e($url).'">';
}
function ad_placements($location, $device='all') {
    try {
        $s=db()->prepare("SELECT * FROM ad_placements WHERE enabled=1 AND placement_location=? ORDER BY display_order ASC,id ASC");
        $s->execute([$location]); return $s->fetchAll();
    } catch (Throwable $x) { return []; }
}
function render_ads($location, $device='all') {
    foreach (ad_placements($location,$device) as $ad) {
        $type=$ad['ad_type']??'custom';
        $class=($type==='native')?'native-ad-slot':'ad-slot ad-'.$type;
        $attrs=' data-ad-placement="'.(int)$ad['id'].'" data-device="'.e($ad['device_visibility']).'" data-ad-type="'.e($type).'"';
        if ($type==='popunder') {
            // Popunder code is intentionally held inert until the configured click threshold.
            echo '<div class="dm-popunder-slot"'.$attrs.' data-popunder-code="'.e(base64_encode((string)$ad['ad_code'])).'"></div>';
        } else {
            echo '<div class="'.e($class).'"'.$attrs.'>';
            // Ad code is intentionally executable HTML/JS, editable only in the guarded admin panel.
            echo $ad['ad_code'];
            echo '</div>';
        }
    }
}
function site_header($isPost=false) {
    $name=setting('site_name','Dark Media');
    $logo=setting('logo_url','');
    echo '<header class="yt-header"><div class="yt-header-inner"><a class="brand" href="./" aria-label="Home">';
    if ($logo) echo '<img class="site-logo" src="'.e(image_url($logo)).'" alt="'.e($name).'">';
    else echo '<span class="yt-logo-mark">▶</span>';
    echo '<span class="yt-brand-name">'.e($name).'</span></a>';
    echo '<form class="search yt-search" action="index.php" role="search"><input name="q" value="'.e($_GET['q']??'').'" placeholder="Search videos" aria-label="Search videos"><button aria-label="Search">⌕</button></form>';
    echo '<nav class="yt-desktop-nav" aria-label="Main navigation">';
    echo '<a href="./">Home</a><a href="stories.php">Golpo</a><a href="guide.php">Guide</a><a href="referral.php">Refer</a>';
    echo '</nav>';
    echo '<div class="yt-header-actions"><a class="yt-icon-link" href="./" aria-label="Home">⌂</a>';
    echo '<a class="yt-saved-header" href="saved.php" aria-label="Saved Videos and Stories" title="Saved"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 8.7c0 5-8.8 10.1-8.8 10.1S3.2 13.7 3.2 8.7A4.7 4.7 0 0 1 12 6.4a4.7 4.7 0 0 1 8.8 2.3z"/></svg></a>';echo '<button class="yt-notification-button" id="dmNotificationButton" type="button" aria-label="Notifications" title="Notifications"><span class="dm-bell-icon">♧</span><b id="dmNotificationBadge" hidden>0</b></button><div class="dm-notification-panel" id="dmNotificationPanel" hidden><div class="dm-notification-head"><strong>Notifications</strong><button type="button" id="dmNotificationClose">×</button></div><div id="dmNotificationList"><p class="dm-notification-empty">Loading…</p></div></div>';
    echo '</div></div></header><script src="assets/notifications.js" defer></script>';
}
function mobile_nav($active='home') {
    $items=[
      ['home','<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>','Home','./'],
      ['golpo','<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22zM4 5.5v14A2.5 2.5 0 0 1 6.5 17H20M8 7h8M8 11h8"/></svg>','Golpo','stories.php'],
      ['guide','<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.5 1.5c-.9 1-2.1 1.3-2.1 2.8M12 17h.01"/></svg>','Guide','guide.php'],
      ['refer','<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6.5" cy="12" r="3"/><circle cx="17.5" cy="7" r="3"/><circle cx="17.5" cy="17" r="3"/><path d="m9.1 10.6 5.1-2.3M9.1 13.4l5.1 2.3"/></svg>','Refer','referral.php']
    ];
    echo '<nav class="yt-bottom-nav" aria-label="Main navigation">';
    foreach($items as $it){echo '<a class="'.($active===$it[0]?'active':'').'" href="'.e($it[3]).'"'.($active===$it[0]?' aria-current="page"':'').'><span class="nav-icon">'.$it[1].'</span><small>'.e($it[2]).'</small></a>';}
    echo '</nav>';
}

function site_footer() {
    $name=setting('site_name','Dark Media');
    echo '<footer class="site-footer"><div class="footer-inner"><strong>'.e($name).'</strong><nav class="social-links">';
    foreach (['facebook'=>'Facebook','youtube'=>'YouTube','instagram'=>'Instagram','telegram'=>'Telegram'] as $k=>$label) {
        $url=setting($k.'_url',''); if ($url) echo '<a href="'.e($url).'" target="_blank" rel="noopener">'.e($label).'</a>';
    }
    echo '</nav><nav class="legal-links">';
    foreach (['privacy'=>'Privacy Policy','terms'=>'Terms & Conditions','disclaimer'=>'Disclaimer'] as $k=>$label) {
        $url=setting($k.'_url',''); if ($url) echo '<a href="'.e($url).'">'.e($label).'</a>';
        elseif (setting($k.'_content','')) echo '<a href="legal.php?page='.$k.'">'.e($label).'</a>';
    }
    echo '</nav><p>'.e(setting('copyright_text',setting('footer_text','© '.$name))).'</p></div></footer>';
}
function floating_telegram() {
    if (setting('telegram_float_enabled','1')!=='1' || !setting('telegram_url','')) return;
    $pos=setting('telegram_float_position','right');
    echo '<a class="float '.($pos==='left'?'float-left':'float-right').'" href="'.e(setting('telegram_url')).'" target="_blank" rel="noopener">'.e(setting('telegram_float_text','Join Telegram')).'</a>';
}
function legacy_popunder_script() {
    $code=(string)setting('popunder_code','');
    if ($code==='') return;
    $limit=max(1,min(100,(int)setting('popunder_click_limit','1')));
    echo '<script>(function(){var limit='.$limit.',key="dm_legacy_popunder_clicks_v1",c=0;try{c=parseInt(localStorage.getItem(key)||"0",10)||0}catch(e){}function run(){var code='.json_encode($code,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).';try{var box=document.createElement("div");box.style.cssText="position:absolute;width:1px;height:1px;overflow:hidden;left:-99999px;top:-99999px;pointer-events:none;";document.body.appendChild(box);var r=document.createRange();r.selectNode(box);var f=r.createContextualFragment(code);Array.prototype.slice.call(f.querySelectorAll("script")).forEach(function(o){var n=document.createElement("script");Array.prototype.slice.call(o.attributes||[]).forEach(function(a){n.setAttribute(a.name,a.value)});n.text=o.textContent||"";o.parentNode.replaceChild(n,o)});box.appendChild(f);setTimeout(function(){if(box.parentNode)box.parentNode.removeChild(box)},120000)}catch(e){}}document.addEventListener("click",function(){c++;if(c<limit)return;c=0;try{localStorage.setItem(key,"0")}catch(e){}run()},true);})();</script>';
}
function device_ad_script() {
    $popLimit=max(1,min(100,(int)setting('popunder_click_limit','1')));
    echo '<script>(function(){
var m=window.matchMedia("(max-width: 700px)");
function sync(){document.querySelectorAll("[data-ad-placement]").forEach(function(n){var d=n.dataset.device;n.style.display=((d==="mobile"&&!m.matches)||(d==="desktop"&&m.matches))?"none":"";});}
function runPopCode(code){
  try{
    var box=document.createElement("div");box.className="dm-popunder-runtime";box.style.cssText="position:absolute;width:1px;height:1px;overflow:hidden;left:-99999px;top:-99999px;pointer-events:none;";
    document.body.appendChild(box);
    var range=document.createRange();range.selectNode(box);
    var frag=range.createContextualFragment(code);
    var scripts=Array.prototype.slice.call(frag.querySelectorAll("script"));
    scripts.forEach(function(old){
      var sc=document.createElement("script");
      Array.prototype.slice.call(old.attributes||[]).forEach(function(a){sc.setAttribute(a.name,a.value);});
      sc.text=old.textContent||"";
      old.parentNode.replaceChild(sc,old);
    });
    box.appendChild(frag);
    setTimeout(function(){if(box.parentNode)box.parentNode.removeChild(box);},120000);
  }catch(e){}
}
var limit='.$popLimit.';
var key="dm_popunder_clicks_v1";
var clicks=0;try{clicks=parseInt(localStorage.getItem(key)||"0",10)||0}catch(e){}
function onClick(){
  clicks++;
  if(clicks<limit)return;
  clicks=0;try{localStorage.setItem(key,"0")}catch(e){}
  document.querySelectorAll(".dm-popunder-slot").forEach(function(n){
    if(n.offsetParent===null && getComputedStyle(n).display==="none")return;
    var b=n.getAttribute("data-popunder-code");if(!b)return;
    try{runPopCode(atob(b));}catch(e){}
  });
}
sync();if(m.addEventListener)m.addEventListener("change",sync);
document.addEventListener("click",onClick,true);
})();</script>';
}

try { ensure_engagement_tables(); capture_referral(); capture_staff_referral(); if(isset($_GET['ref']) && preg_match('/^DM-[A-Z0-9]{8}$/',$_GET['ref'])) { setcookie('dm_account_ref',$_GET['ref'],['expires'=>time()+2592000,'path'=>'/','samesite'=>'Lax']); $_COOKIE['dm_account_ref']=$_GET['ref']; } ensure_account_referral_tables(); } catch (Throwable $x) {}
