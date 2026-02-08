
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php'; require_once __DIR__.'/helpers.php';
$src=(int)($_POST['source_category_id']??0); if($src<=0){ echo 'param'; exit; }
$cat=fetch_category($src); if(!$cat){ echo 'nu exista'; exit; }
if(empty($cat['next_category_id']) || empty($cat['advance_quota'])){ echo 'Setează next_category & quota în Progression Manager.'; exit; }
$dst=(int)$cat['next_category_id']; $quota=(int)$cat['advance_quota']; $seed=isset($_POST['seed_by_place'])?1:0;
$pdo=pdo();
$competitors=$pdo->prepare('SELECT * FROM competitors WHERE category_id=? ORDER BY entry_order,id'); $competitors->execute([$src]); $competitors=$competitors->fetchAll();
$judges=$pdo->prepare("SELECT u.id FROM users u INNER JOIN category_judges cj ON cj.judge_id=u.id WHERE cj.category_id=? UNION SELECT id FROM users WHERE role='judge'"); $judges->execute([$src]); $judges=array_column($judges->fetchAll(),'id');
$sc=$pdo->prepare('SELECT competitor_id,judge_id,criterion_id,value,confirmed FROM scores WHERE category_id=?'); $sc->execute([$src]); $S=[]; while($r=$sc->fetch()){ $S[(int)$r['competitor_id']][(int)$r['judge_id']][0]=['value'=>$r['value'],'confirmed'=>(int)$r['confirmed']]; }
$order=[];
if($cat['type']==='x'){
  $arr=[]; foreach($competitors as $co){ $cid=(int)$co['id']; $cnt=0;$tot=0; foreach($judges as $j){ $v=strtoupper(trim((string)($S[$cid][$j][0]['value']??''))); $c=(int)($S[$cid][$j][0]['confirmed']??0); if($c){ $tot++; if(in_array($v,['1','X','DA','YES'])) $cnt++; } } $arr[]=['cid'=>$cid,'x'=>$cnt,'tot'=>$tot]; }
  usort($arr,function($a,$b){ if($a['x']!==$b['x']) return $b['x']<=>$a['x']; return $a['tot']<=>$b['tot']; });
  $order = array_column($arr,'cid');
} else {
  $order = array_column($competitors,'id');
}
$selected = array_slice($order,0,$quota);
$mapRow=$pdo->prepare('SELECT map_json FROM progression_maps WHERE category_id=?'); $mapRow->execute([$src]); $map=json_decode($mapRow->fetch()['map_json']??'[]', true)?:[];
if($map){ $mapped=[]; foreach($map as $place){ $idx=(int)$place-1; if($idx>=0 && $idx<count($selected)) $mapped[]=$selected[$idx]; } if(count($mapped)) $selected=$mapped; }
$pos=1; foreach($selected as $cid2){
  $entry = ($seed || $map) ? $pos : null;
  if($entry!==null){ pdo()->prepare('INSERT INTO competitors(category_id,name,club,entry_order) SELECT ?,name,club,? FROM competitors WHERE id=? ON DUPLICATE KEY UPDATE entry_order=VALUES(entry_order)')->execute([$dst,$entry,$cid2]); }
  else { pdo()->prepare('INSERT INTO competitors(category_id,name,club,entry_order) SELECT ?,name,club,(SELECT COALESCE(MAX(entry_order),0)+1 FROM competitors WHERE category_id=?) FROM competitors WHERE id=? ON DUPLICATE KEY UPDATE entry_order=entry_order')->execute([$dst,$dst,$cid2]); }
  $pos++;
}
header('Location: manage_progression.php');
