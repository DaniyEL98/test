
<?php
require_once __DIR__.'/db.php';
require_once __DIR__.'/config.php';

function get_state(){ $r=pdo()->query('SELECT current_category_id,current_competitor_id,current_group_json,updated_at FROM contest_state WHERE id=1')->fetch(); return $r?:['current_category_id'=>null,'current_competitor_id'=>null,'current_group_json'=>null,'updated_at'=>null]; }
function set_state($catId,$compId,$groupJson=null){ $st=pdo()->prepare('UPDATE contest_state SET current_category_id=?, current_competitor_id=?, current_group_json=? WHERE id=1'); $st->execute([$catId,$compId,$groupJson]); }
function fetch_category($id){ $s=pdo()->prepare('SELECT * FROM categories WHERE id=?'); $s->execute([$id]); return $s->fetch(); }
function fetch_competitor($id){ $s=pdo()->prepare('SELECT * FROM competitors WHERE id=?'); $s->execute([$id]); return $s->fetch(); }
function fetch_competitors_by_category($cid){ $s=pdo()->prepare('SELECT * FROM competitors WHERE category_id=? ORDER BY entry_order ASC, id ASC'); $s->execute([$cid]); return $s->fetchAll(); }
function fetch_competitors_by_ids($ids){ if(!$ids) return []; $in=implode(',', array_fill(0,count($ids),'?')); $s=pdo()->prepare('SELECT * FROM competitors WHERE id IN ('.$in.') ORDER BY entry_order ASC, id ASC'); $s->execute($ids); $rows=$s->fetchAll(); usort($rows, function($a,$b) use ($ids){ return array_search($a['id'],$ids) <=> array_search($b['id'],$ids); }); return $rows; }
function fetch_criteria($catId){ $s=pdo()->prepare('SELECT * FROM criteria WHERE category_id=? ORDER BY id'); $s->execute([$catId]); return $s->fetchAll(); }
function get_judges_for_category($catId){ $s=pdo()->prepare("SELECT u.id,u.username,u.is_head_judge FROM users u INNER JOIN category_judges cj ON cj.judge_id=u.id WHERE cj.category_id=? ORDER BY u.id"); $s->execute([$catId]); $a=$s->fetchAll(); if(!$a){ // fallback all judges
  return pdo()->query("SELECT id,username,is_head_judge FROM users WHERE role='judge' OR is_head_judge=1 ORDER BY id")->fetchAll(); }
  return $a; }
function get_branding(){ $r=pdo()->query('SELECT * FROM branding WHERE id=1')->fetch(); return $r?:['event_name'=>'','logo_header'=>null,'logo_platform'=>null,'logo_display'=>null,'brand_color1'=>null,'brand_color2'=>null,'brand_color3'=>null,'logo_header_w'=>null,'logo_header_h'=>null]; }

function fetch_scores_map($catId,$compId){ $s=pdo()->prepare('SELECT judge_id,criterion_id,value,confirmed,updated_at FROM scores WHERE category_id=? AND competitor_id=?'); $s->execute([$catId,$compId]); $map=[]; while($r=$s->fetch()){ $jid=(int)$r['judge_id']; $ck=$r['criterion_id']!==null?(int)$r['criterion_id']:0; $map[$jid][$ck]=['value'=>$r['value'],'confirmed'=>(int)$r['confirmed'],'updated_at'=>$r['updated_at']]; } return $map; }

// Aggregators (same as v5, simplified)
function calc_standard($S,$method='mean'){ $vals=[]; foreach($S as $j){ foreach($j as $e){ if($e['confirmed'] && is_numeric($e['value'])) $vals[]=(float)$e['value']; } } if(!$vals) return null; sort($vals); if($method==='median'){ $n=count($vals); return $n%2? $vals[intval($n/2)] : ($vals[$n/2-1]+$vals[$n/2])/2; } if(strpos($method,'trimmed_')===0){ $p=(int)substr($method,8); $k=floor(count($vals)*$p/100); $vals=array_slice($vals,$k, max(0,count($vals)-2*$k)); if(!$vals) return null; return array_sum($vals)/count($vals); } return array_sum($vals)/count($vals); }
function calc_multi($S,$criteria,$method='mean'){ $jt=[]; foreach($S as $j){ $sum=0; $ok=true; foreach($criteria as $cr){ $id=(int)$cr['id']; $w=(float)$cr['weight']; if(isset($j[$id]) && $j[$id]['confirmed'] && is_numeric($j[$id]['value'])) $sum+=(float)$j[$id]['value']*$w; else { $ok=false; break; } } if($ok) $jt[]=$sum; } if(!$jt) return null; sort($jt); if($method==='median'){ $n=count($jt); return $n%2? $jt[intval($n/2)] : ($jt[$n/2-1]+$jt[$n/2])/2; } if(strpos($method,'trimmed_')===0){ $p=(int)substr($method,8); $k=floor(count($jt)*$p/100); $jt=array_slice($jt,$k, max(0,count($jt)-2*$k)); if(!$jt) return null; return array_sum($jt)/count($jt); } return array_sum($jt)/count($jt); }
function calc_x($S){ $cnt=0;$all=0; foreach($S as $j){ foreach($j as $e){ if($e['confirmed']){ $all++; $v=strtoupper(trim($e['value'])); if($v==='X'||$v==='1'||$v==='DA'||$v==='YES') $cnt++; } } } return ['x_count'=>$cnt,'total'=>$all,'qualified'=>($all>0 && $cnt>floor($all/2))]; }

// Skating helpers (placeholder: sum + counts; v6-full scrutineer will replace)
function skating_counts($S){ $places=[]; foreach($S as $j){ foreach($j as $e){ if($e['confirmed'] && is_numeric($e['value'])) $places[]=(int)$e['value']; } } return $places? ['sum'=>array_sum($places),'counts'=>array_count_values($places)]: null; }

function is_locked($catId,$compId){ $s=pdo()->prepare('SELECT 1 FROM score_locks WHERE category_id=? AND competitor_id=?'); $s->execute([$catId,$compId]); return (bool)$s->fetch(); }
function set_locked($catId,$compId,$by){ $s=pdo()->prepare('INSERT IGNORE INTO score_locks(category_id,competitor_id,locked_by,locked_at) VALUES(?,?,?,NOW())'); $s->execute([$catId,$compId,$by]); }
function unset_locked($catId,$compId){ $s=pdo()->prepare('DELETE FROM score_locks WHERE category_id=? AND competitor_id=?'); $s->execute([$catId,$compId]); }

function audit_log($data){ $sql='INSERT INTO audit_log(ts,user_id,ip,action,category_id,competitor_id,judge_id,criterion_id,prev_value,new_value,prev_confirmed,new_confirmed) VALUES (NOW(),?,?,?,?,?,?,?,?,?,?,?)'; $st=pdo()->prepare($sql); $st->execute([
  $data['user_id']??null, $_SERVER['REMOTE_ADDR']??'', $data['action']??'', $data['category_id']??null, $data['competitor_id']??null,
  $data['judge_id']??null, $data['criterion_id']??null, $data['prev_value']??null, $data['new_value']??null,
  $data['prev_confirmed']??null, $data['new_confirmed']??null
]); }
