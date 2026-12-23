<?php
require '../functions.php';
guard_super_admin();

function backup_safe_name($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
}
function backup_quote_ident($name) {
    return '`'.str_replace('`','``',$name).'`';
}
function build_database_json($path) {
    $pdo = db();
    $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
    $fh = fopen($path, 'wb');
    if (!$fh) throw new Exception('Could not create database backup file.');
    fwrite($fh, '{"version":1,"created_at":'.json_encode(date('c')).',"tables":[');
    $firstTable = true;
    foreach ($tables as $t) {
        $table = $t[0];
        $q = $pdo->query('SHOW CREATE TABLE '.backup_quote_ident($table))->fetch(PDO::FETCH_NUM);
        $create = $q[1] ?? '';
        $columns = [];
        $stmt = $pdo->query('SHOW COLUMNS FROM '.backup_quote_ident($table));
        foreach ($stmt as $c) $columns[] = $c['Field'];
        if (!$firstTable) fwrite($fh, ',');
        $firstTable = false;
        fwrite($fh, json_encode(['name'=>$table,'create'=>$create,'columns'=>$columns,'rows'=>[]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        // Replace the empty rows array with a streamed JSON array.
        $endPos = ftell($fh) - 2;
        fseek($fh, $endPos, SEEK_SET);
        fwrite($fh, 'rows":[');
        $firstRow = true;
        $rows = $pdo->query('SELECT * FROM '.backup_quote_ident($table));
        foreach ($rows as $row) {
            if (!$firstRow) fwrite($fh, ',');
            $firstRow = false;
            $vals = [];
            foreach ($columns as $col) $vals[] = $row[$col] ?? null;
            fwrite($fh, json_encode($vals, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE));
        }
        fwrite($fh, '}]');
    }
    fwrite($fh, ']}');
    fclose($fh);
}
function zip_add_directory($zip, $dir, $prefix='') {
    if (!is_dir($dir)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (!$file->isFile()) continue;
        $real = $file->getPathname();
        $relative = ltrim(str_replace('\\','/',substr($real, strlen(rtrim($dir,'/\\')))), '/');
        $zip->addFile($real, trim($prefix,'/').($prefix?'/':'').$relative);
    }
}
function create_site_backup_zip() {
    if (!class_exists('ZipArchive')) throw new Exception('PHP ZipArchive extension is required for backup/restore.');
    $tmp = tempnam(sys_get_temp_dir(), 'dm_backup_');
    @unlink($tmp);
    $zipPath = $tmp.'.zip';
    $dbJson = $tmp.'.json';
    build_database_json($dbJson);
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) throw new Exception('Could not create backup ZIP.');
    $zip->addFile($dbJson, 'database.json');
    $manifest = [
        'format'=>'dark_media_backup_v1',
        'created_at'=>date('c'),
        'database'=>DB_NAME,
        'includes'=>['database'=>'All database tables and rows','uploads'=>'All files under uploads/']
    ];
    $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    zip_add_directory($zip, UPLOAD_DIR, 'uploads');
    $zip->close();
    @unlink($dbJson);
    return $zipPath;
}
function restore_database_from_json($path) {
    $raw = file_get_contents($path);
    if ($raw===false) throw new Exception('Could not read database backup.');
    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['format']??'')==='') {
        // format is stored in manifest; database itself uses version.
        if (($data['version']??0)!==1 || !isset($data['tables']) || !is_array($data['tables'])) throw new Exception('Invalid database backup file.');
    }
    if (($data['version']??0)!==1 || !isset($data['tables']) || !is_array($data['tables'])) throw new Exception('Invalid database backup file.');
    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    try {
        $current = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);
        foreach ($current as $r) {
            $pdo->exec('DROP TABLE IF EXISTS '.backup_quote_ident($r[0]));
        }
        foreach ($data['tables'] as $table) {
            $name=(string)($table['name']??'');
            $create=(string)($table['create']??'');
            $cols=$table['columns']??[];
            $rows=$table['rows']??[];
            if ($name==='' || $create==='' || !is_array($cols) || !is_array($rows)) throw new Exception('Invalid table data in backup.');
            $pdo->exec($create);
            if ($rows) {
                $marks=implode(',',array_fill(0,count($cols),'?'));
                $sql='INSERT INTO '.backup_quote_ident($name).' ('.implode(',',array_map('backup_quote_ident',$cols)).') VALUES ('.$marks.')';
                $ins=$pdo->prepare($sql);
                foreach ($rows as $row) {
                    if (!is_array($row) || count($row)!==count($cols)) throw new Exception('Invalid row data in table '.$name.'.');
                    $ins->execute($row);
                }
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    } catch (Throwable $e) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        throw $e;
    }
}
function restore_uploads_from_zip($zipPath) {
    if (!class_exists('ZipArchive')) throw new Exception('PHP ZipArchive extension is required.');
    $zip = new ZipArchive();
    if ($zip->open($zipPath)!==true) throw new Exception('Could not open backup ZIP.');
    $idx=$zip->locateName('manifest.json');
    if ($idx===false) { $zip->close(); throw new Exception('Invalid backup: manifest missing.'); }
    $manifest=json_decode($zip->getFromIndex($idx),true);
    if (($manifest['format']??'')!=='dark_media_backup_v1') { $zip->close(); throw new Exception('This ZIP is not a valid Dark Media backup.'); }
    $tmp= sys_get_temp_dir().'/dm_restore_'.bin2hex(random_bytes(6));
    if (!mkdir($tmp,0700,true)) { $zip->close(); throw new Exception('Could not create restore workspace.'); }
    if (!$zip->extractTo($tmp)) { $zip->close(); throw new Exception('Could not extract backup.'); }
    $zip->close();
    $dbFile=$tmp.'/database.json';
    if (!is_file($dbFile)) throw new Exception('Database backup is missing.');
    restore_database_from_json($dbFile);
    $backupUploads=$tmp.'/uploads';
    $old=null;
    if (is_dir(UPLOAD_DIR)) {
        $old=dirname(rtrim(UPLOAD_DIR,'/\\')).'/uploads_before_restore_'.date('Ymd_His');
        if (!rename(UPLOAD_DIR,$old)) throw new Exception('Could not safely move current uploads folder.');
    }
    if (!mkdir(UPLOAD_DIR,0755,true) && !is_dir(UPLOAD_DIR)) throw new Exception('Could not create uploads folder.');
    if (is_dir($backupUploads)) {
        $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($backupUploads, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach($it as $item){
            $dest=UPLOAD_DIR.'/'.$it->getSubPathName();
            if($item->isDir()) { if(!is_dir($dest)) mkdir($dest,0755,true); }
            else { if(!copy($item->getPathname(),$dest)) throw new Exception('Could not restore upload file.'); }
        }
    }
    // Cleanup temporary extraction workspace. The old uploads folder is intentionally kept as a safety copy.
    $cleanup=function($dir)use(&$cleanup){if(!is_dir($dir))return;foreach(scandir($dir) as $x){if($x==='.'||$x==='..')continue;$p=$dir.'/'.$x;if(is_dir($p)&&!is_link($p)){$cleanup($p);@rmdir($p);}else{@unlink($p);}}@rmdir($dir);};
    $cleanup($tmp);
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    try {
        if (!isset($_FILES['backup_file']) || ($_FILES['backup_file']['error']??4)!==0) throw new Exception('Please choose a valid Dark Media backup ZIP.');
        if (($_FILES['backup_file']['size']??0) > 524288000) throw new Exception('Backup file is too large (maximum 500 MB).');
        $tmp=$_FILES['backup_file']['tmp_name'];
        $zip=new ZipArchive();
        if ($zip->open($tmp)!==true) throw new Exception('Invalid ZIP backup.');
        $manifestIndex=$zip->locateName('manifest.json');
        $manifest=$manifestIndex===false?null:json_decode($zip->getFromIndex($manifestIndex),true);
        $dbIndex=$zip->locateName('database.json');
        $zip->close();
        if (!$manifest || ($manifest['format']??'')!=='dark_media_backup_v1' || $dbIndex===false) throw new Exception('This is not a valid Dark Media backup.');
        restore_uploads_from_zip($tmp);
        header('Location: index.php?tab=backup_restore&restored=1');
        exit;
    } catch(Throwable $e) {
        header('Location: index.php?tab=backup_restore&error='.rawurlencode($e->getMessage()));
        exit;
    }
}
if (isset($_GET['download'])) {
    try {
        $zip=create_site_backup_zip();
        $name='dark-media-backup-'.date('Y-m-d_H-i-s').'.zip';
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="'.$name.'"');
        header('Content-Length: '.filesize($zip));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($zip);
        @unlink($zip);
        exit;
    } catch(Throwable $e) {
        http_response_code(500);
        exit('Backup failed: '.e($e->getMessage()));
    }
}
header('Location: index.php?tab=backup_restore');
exit;
?>
