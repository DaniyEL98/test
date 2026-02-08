
<?php
require_once __DIR__.'/../db.php'; require_once __DIR__.'/../auth.php'; require_login(); header('Content-Type: application/json; charset=utf-8');
$cat=(int)($_GET['category_id']??0); $comp=(int)($_GET['competitor_id']??0);
$judges=pdo()->prepare("SELECT u.id, u.username FROM users u INNER JOIN category_judges cj ON cj.judge_id=u.id WHERE cj.category_id=? ORDER BY u.id");
$judges->execute([$cat]);
$out=[]; foreach($judges->fetchAll() as $j){ $st=pdo()->prepare('SELECT COUNT(*) c FROM scores WHERE competitor_id=? AND judge_id=? AND category_id=? AND confirmed=1'); $st->execute([$comp,$j['id'],$cat]); $has=((int)$st->fetch()['c'])>0; $out[]=['judge_id'=>$j['id'],'judge'=>$j['username'],'confirmed'=>$has]; }
echo json_encode($out);
