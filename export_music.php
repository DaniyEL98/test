
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="music_export.zip"');
$zipFile=tempnam(sys_get_temp_dir(),'mz_');
$zip=new ZipArchive(); $zip->open($zipFile, ZipArchive::OVERWRITE);
function sanitize($s){ $s=iconv('UTF-8','ASCII//TRANSLIT',$s); $s=preg_replace('/[^A-Za-z0-9_.-]+/','_', $s); return $s; }
$cats=pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll();
foreach($cats as $c){
  $st=pdo()->prepare('SELECT start_number,name,music_path FROM competitors WHERE category_id=? ORDER BY entry_order'); $st->execute([$c['id']]);
  while($r=$st->fetch()){
    if(!$r['music_path'] || !is_readable($r['music_path'])) continue;
    $ext=strtolower(pathinfo($r['music_path'], PATHINFO_EXTENSION)); if(!in_array($ext,['mp3','wav'])) $ext='mp3';
    $name = sanitize(($r['start_number']??'') . '_' . $c['name'] . '_' . $r['name']) . '.' . $ext;
    $zip->addFile($r['music_path'], $name);
  }
}
$zip->close(); readfile($zipFile); @unlink($zipFile);
