
<?php
require_once __DIR__.'/../db.php'; require_once __DIR__.'/../auth.php'; require_login(); header('Content-Type: application/json; charset=utf-8');
$cat=(int)($_GET['category_id']??0); $op=$_GET['op']??''; $in=json_decode(file_get_contents('php://input'),true)??[];
if($_SERVER['REQUEST_METHOD']==='GET' && !$op){
  $h=pdo()->prepare('SELECT * FROM heats WHERE category_id=? ORDER BY sort_order,id'); $h->execute([$cat]); $heats=$h->fetchAll(); $out=[]; foreach($heats as $x){ $m=pdo()->prepare('SELECT c.id,c.name,c.entry_order FROM heat_competitors hc JOIN competitors c ON c.id=hc.competitor_id WHERE hc.heat_id=? ORDER BY hc.position'); $m->execute([$x['id']]); $out[]=['id'=>$x['id'],'name'=>$x['name'],'members'=>$m->fetchAll()]; } echo json_encode(['heats'=>$out]); exit; }
if($op==='add' && $_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($in['name']??''); if($cat<=0||$name===''){ http_response_code(400); echo json_encode(['error'=>'param']); exit; }
  pdo()->prepare('INSERT INTO heats(category_id,name,sort_order) VALUES (?,?,(SELECT COALESCE(MAX(sort_order),0)+1 FROM heats WHERE category_id=?))')->execute([$cat,$name,$cat]); echo json_encode(['ok'=>true]); exit;
}
if($op==='add_member' && $_SERVER['REQUEST_METHOD']==='POST'){
  $hid=(int)($in['heat_id']??0); $cid=(int)($in['competitor_id']??0); if(!$hid||!$cid){ http_response_code(400); echo json_encode(['error'=>'param']); exit; }
  $pos= pdo()->prepare('SELECT COALESCE(MAX(position),0)+1 p FROM heat_competitors WHERE heat_id=?'); $pos->execute([$hid]); $p=(int)$pos->fetch()['p'];
  pdo()->prepare('INSERT IGNORE INTO heat_competitors(heat_id,competitor_id,position) VALUES (?,?,?)')->execute([$hid,$cid,$p]); echo json_encode(['ok'=>true]); exit;
}
if($op==='remove_member' && $_SERVER['REQUEST_METHOD']==='POST'){
  $hid=(int)($in['heat_id']??0); $cid=(int)($in['competitor_id']??0); pdo()->prepare('DELETE FROM heat_competitors WHERE heat_id=? AND competitor_id=?')->execute([$hid,$cid]); echo json_encode(['ok'=>true]); exit;
}
if($op==='reorder_member' && $_SERVER['REQUEST_METHOD']==='POST'){
  $hid=(int)($in['heat_id']??0); $order=$in['order']??[]; if(!$hid||!is_array($order)){ http_response_code(400); echo json_encode(['error'=>'param']); exit; }
  $st=pdo()->prepare('UPDATE heat_competitors SET position=? WHERE heat_id=? AND competitor_id=?'); $p=1; foreach($order as $cid){ $st->execute([$p++,$hid,(int)$cid]); }
  echo json_encode(['ok'=>true]); exit;
}
http_response_code(400); echo json_encode(['error'=>'unknown']);
