
<?php
require_once __DIR__.'/../db.php'; require_once __DIR__.'/../auth.php'; require_once __DIR__.'/../helpers.php'; require_login(); header('Content-Type: application/json; charset=utf-8');
$cat=(int)($_GET['category_id']??0); $comp=(int)($_GET['competitor_id']??0);
$category=fetch_category($cat); $competitor=fetch_competitor($comp); if(!$category||!$competitor){ http_response_code(404); echo json_encode(['error'=>'nu exista']); exit; }
$criteria=$category['type']==='multi'?fetch_criteria($cat):[]; $judges=get_judges_for_category($cat); $S=fetch_scores_map($cat,$comp);
switch($category['type']){ case 'standard': $final=calc_standard($S,$category['final_method']); break; case 'multi': $final=calc_multi($S,$criteria,$category['final_method']); break; case 'x': $final=calc_x($S); break; case 'skating': $final=skating_counts($S); break; default: $final=null; }
$allConfirmed=true; foreach($judges as $j){ $hasConf=false; if($category['type']==='multi'){ $ok=true; foreach($criteria as $cr){ if(empty($S[$j['id']][(int)$cr['id']]) || !$S[$j['id']][(int)$cr['id']]['confirmed']){ $ok=false; break; } } $hasConf=$ok; } else { $hasConf = !empty($S[$j['id']][0]) && $S[$j['id']][0]['confirmed']; }
  if(!$hasConf){ $allConfirmed=false; break; }
}
$locked=is_locked($cat,$comp);
if(!$locked && $allConfirmed && AUTO_LOCK_WHEN_ALL_CONFIRMED){ set_locked($cat,$comp,current_user()['id']); $locked=true; audit_log(['user_id'=>current_user()['id'],'action'=>'auto_lock','category_id'=>$cat,'competitor_id'=>$comp]); }
$rows=[]; foreach($S as $jid=>$m){ foreach($m as $ck=>$v){ if(!isset($rows[$jid])) $rows[$jid]=[]; $rows[$jid][$ck]=$v; } }

echo json_encode(['category'=>$category,'competitor'=>$competitor,'criteria'=>$criteria,'judges'=>$judges,'rows'=>$rows,'final'=>$final,'allConfirmed'=>$allConfirmed,'locked'=>$locked]);
