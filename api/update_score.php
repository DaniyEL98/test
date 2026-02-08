
<?php
require_once __DIR__.'/../db.php'; require_once __DIR__.'/../auth.php'; require_once __DIR__.'/../helpers.php'; require_login(); header('Content-Type: application/json; charset=utf-8');
$in=json_decode(file_get_contents('php://input'),true)??$_POST; $comp=(int)($in['competitor_id']??0); $cat=(int)($in['category_id']??0); $crit=isset($in['criterion_id'])&&$in['criterion_id']!==''?(int)$in['criterion_id']:null; $val=trim((string)($in['value']??'')); $conf=isset($in['confirmed'])?(int)(bool)$in['confirmed']:null;
if($comp<=0 || $cat<=0 || $val===''){ http_response_code(400); echo json_encode(['error'=>'param']); exit; }
$user=current_user(); $judge=(int)$user['id'];
// NEW: allow only assigned judges (or head_judge/master_jury/admin)
$assigned = pdo()->prepare("SELECT 1 FROM category_judges WHERE category_id=? AND judge_id=?"); $assigned->execute([$cat,$judge]);
$isAssigned = (bool)$assigned->fetch();
if(!$isAssigned && !$user['is_head_judge'] && !in_array($user['role'], ['admin','master_jury'])){
  http_response_code(403); echo json_encode(['error'=>'not_assigned','message'=>'Nu sunteți alocat ca jurat la această secțiune.']); exit;
}
if(is_locked($cat,$comp) && $user['role']!=='admin'){ http_response_code(423); echo json_encode(['error'=>'locked']); exit; }
$category=fetch_category($cat); if(!$category){ http_response_code(404); echo json_encode(['error'=>'cat']); exit; }
if($crit!==null){ $cc=pdo()->prepare('SELECT id FROM criteria WHERE id=? AND category_id=?'); $cc->execute([$crit,$cat]); if(!$cc->fetch()){ http_response_code(404); echo json_encode(['error'=>'criterion']); exit; } }
if($category['type']==='standard' || $category['type']==='multi'){
  if(!is_numeric($val)) { http_response_code(400); echo json_encode(['error'=>'not_numeric']); exit; }
  $f=(float)$val; if($f<0 || $f>10){ http_response_code(422); echo json_encode(['error'=>'range_0_10']); exit; }
}
if($category['type']==='x'){
  if(!in_array($val,['0','1','X','x','da','DA','yes','YES'])){ http_response_code(422); echo json_encode(['error'=>'x_0_1']); exit; }
}
if($category['type']==='skating'){
  if(!ctype_digit($val)) { http_response_code(422); echo json_encode(['error'=>'place_int']); exit; }
  $place=(int)$val; $state=get_state(); $ids=json_decode($state['current_group_json']??'[]',true)?:[];
  if(!in_array($comp,$ids)){ http_response_code(403); echo json_encode(['error'=>'comp_not_in_group']); exit; }
  if($place<1 || $place>count($ids)){ http_response_code(422); echo json_encode(['error'=>'place_range']); exit; }
  if($conf){
    $inQ = implode(',', array_fill(0,count($ids),'?'));
    $pars = $ids; array_unshift($pars,$judge,$cat);
    $st=pdo()->prepare("SELECT competitor_id,value FROM scores WHERE judge_id=? AND category_id=? AND competitor_id IN ($inQ)");
    $st->execute($pars); $cur=$st->fetchAll();
    foreach($cur as $row){ if((int)$row['competitor_id']!==$comp && (int)$row['value']===$place){ http_response_code(409); echo json_encode(['error'=>'duplicate_place']); exit; } }
  }
}
$prev=pdo()->prepare('SELECT value,confirmed FROM scores WHERE competitor_id=? AND judge_id=? AND category_id=? AND '+($crit===null?'criterion_id IS NULL':'criterion_id=?'));
$params=[$comp,$judge,$cat]; if($crit!==null) $params[]=$crit; $prev->execute($params); $old=$prev->fetch();
$pdo=pdo(); $pdo->beginTransaction(); try{
  $sql='INSERT INTO scores(competitor_id,judge_id,category_id,criterion_id,value,confirmed,updated_at) VALUES(?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value), confirmed=IF(? IS NULL, confirmed, VALUES(confirmed)), updated_at=NOW()';
  $st=$pdo->prepare($sql); $st->execute([$comp,$judge,$cat,$crit,$val,$conf??0,$conf]);
  audit_log(['user_id'=>$user['id'],'action'=>'update_score','category_id'=>$cat,'competitor_id'=>$comp,'judge_id'=>$judge,'criterion_id'=>$crit,'prev_value'=>$old['value']??null,'new_value'=>$val,'prev_confirmed'=>$old['confirmed']??null,'new_confirmed'=>$conf]);
  $pdo->commit(); echo json_encode(['ok'=>true]);
}catch(Exception $e){ $pdo->rollBack(); http_response_code(500); echo json_encode(['error'=>'db']); }
