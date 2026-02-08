
<?php
require_once __DIR__.'/db.php'; require_once __DIR__.'/auth.php'; require_once __DIR__.'/helpers.php'; require_once __DIR__.'/lib/skating_full.php'; require_login();
$categoryId=(int)($_GET['category_id']??0); if($categoryId<=0){ echo 'category_id'; exit; }
$category=fetch_category($categoryId); if(!$category){ echo 'Categoria nu există'; exit; }
$pdo=pdo();
$competitors=$pdo->prepare('SELECT * FROM competitors WHERE category_id=? ORDER BY entry_order,id'); $competitors->execute([$categoryId]); $competitors=$competitors->fetchAll();
$judges=$pdo->prepare("SELECT u.id,u.username FROM users u INNER JOIN category_judges cj ON cj.judge_id=u.id WHERE cj.category_id=? ORDER BY u.id"); $judges->execute([$categoryId]); $judges=$judges->fetchAll(); if(!$judges){ $judges=pdo()->query("SELECT id,username FROM users WHERE role='judge' OR is_head_judge=1 ORDER BY id")->fetchAll(); }
$crit=[]; if($category['type']==='multi'){ $c=$pdo->prepare('SELECT id,name,weight FROM criteria WHERE category_id=? ORDER BY id'); $c->execute([$categoryId]); $crit=$c->fetchAll(); }
$sc=$pdo->prepare('SELECT competitor_id,judge_id,criterion_id,value,confirmed FROM scores WHERE category_id=?'); $sc->execute([$categoryId]); $S=[]; while($r=$sc->fetch()){ $cid=(int)$r['competitor_id']; $jid=(int)$r['judge_id']; $ck=$r['criterion_id']!==null?(int)$r['criterion_id']:0; $S[$cid][$jid][$ck]=['value'=>$r['value'],'confirmed'=>(int)$r['confirmed']]; }

// Order competitors by mode
if($category['type']==='skating'){
  $judges_places=[]; foreach($competitors as $co){ $cid=(int)$co['id']; $judges_places[$cid]=[]; foreach($judges as $j){ $val=$S[$cid][$j['id']][0]['value']??null; $conf=$S[$cid][$j['id']][0]['confirmed']??0; if($val!==null && $conf && ctype_digit((string)$val)) $judges_places[$cid][$j['id']]=(int)$val; } }
  $order = skating_rank_single($judges_places); $rankPos=[]; $pos=1; foreach($order as $cid){ $rankPos[$cid]=$pos++; }
  usort($competitors, function($a,$b) use($rankPos){ return ($rankPos[$a['id']]??999) <=> ($rankPos[$b['id']]??999);});
}
elseif($category['type']==='x'){
  $scores=[]; foreach($competitors as $co){ $cid=(int)$co['id']; $cnt=0;$tot=0; foreach($judges as $j){ $v=strtoupper(trim((string)($S[$cid][$j['id']][0]['value']??''))); $c=(int)($S[$cid][$j['id']][0]['confirmed']??0); if($c){ $tot++; if(in_array($v,['1','X','DA','YES'])) $cnt++; } } $scores[$cid]=[$cnt,$tot]; }
  usort($competitors, function($a,$b) use($scores){ [$xa,$ta]=$scores[$a['id']]; [$xb,$tb]=$scores[$b['id']]; if($xa!==$xb) return $xb<=>$xa; return $ta<=>$tb;});
}
elseif($category['type']==='multi'){
  $tot=[]; foreach($competitors as $co){ $cid=(int)$co['id']; $sum=null; $ok=true; $acc=0; foreach($judges as $j){ $s=0; foreach($crit as $cr){ $ck=(int)$cr['id']; $row=$S[$cid][$j['id']][$ck]??null; if(!$row || !$row['confirmed']){ $ok=false; break; } $s += (float)$row['value']*(float)$cr['weight']; } if(!$ok) break; $acc += $s; } if($ok && count($judges)>0) $sum = $acc / count($judges); $tot[$cid]=$sum; }
  usort($competitors, function($a,$b) use($tot){ $sa=$tot[$a['id']]??null; $sb=$tot[$b['id']]??null; if($sa===null&&$sb===null) return 0; if($sa===null) return 1; if($sb===null) return -1; return $sb<=>$sa;});
}
else{
  $avg=[]; foreach($competitors as $co){ $cid=(int)$co['id']; $vals=[]; foreach($judges as $j){ $row=$S[$cid][$j['id']][0]??null; if($row && $row['confirmed'] && is_numeric($row['value'])) $vals[]=(float)$row['value']; } $avg[$cid] = $vals? array_sum($vals)/count($vals) : null; }
  usort($competitors, function($a,$b) use($avg){ $sa=$avg[$a['id']]??null; $sb=$avg[$b['id']]??null; if($sa===null&&$sb===null) return 0; if($sa===null) return 1; if($sb===null) return -1; return $sb<=>$sa;});
}

$b=get_branding();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rezultate</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header no-print">
    <h1 class="h1">Rezultate – <?= htmlspecialchars($category['name']) ?> (<?= htmlspecialchars($category['type']) ?>)
    <?php if(!empty($b['logo_header'])): ?>
      <img class="logo" style="width:<?= htmlspecialchars($b['logo_header_w']??'auto') ?>;height:<?= htmlspecialchars($b['logo_header_h']??'auto') ?>" src="<?= htmlspecialchars($b['logo_header']) ?>">
    <?php endif; ?></h1>
    <button onclick="window.print()">Printează / PDF</button>
  </div>

  <div class="card">
    <table class="table">
      <thead>
        <tr>
          <th>Poz</th><th>Nr</th><th>Concurent</th><th>Club</th>
          <?php foreach($judges as $j): ?><th><?= htmlspecialchars($j['username']) ?></th><?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php $pos=1; foreach($competitors as $r): $cid=(int)$r['id']; ?>
        <tr>
          <td><?= $pos++ ?></td>
          <td><?= htmlspecialchars($r['start_number']??'') ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['club']??'') ?></td>
          <?php foreach($judges as $j): $jid=(int)$j['id']; ?>
            <td>
              <?php if($category['type']==='multi' && $crit){
                $sum=null; $ok=true; $acc=0; foreach($crit as $cr){ $ck=(int)$cr['id']; $row=$S[$cid][$jid][$ck]??null; if(!$row){ $ok=false; break; } if($row['confirmed'] && is_numeric($row['value'])){ $acc += (float)$row['value']*(float)$cr['weight']; }
                }
                echo $ok? number_format($acc,2) : '-';
              } else {
                $cell=$S[$cid][$jid][0]??null; echo $cell? htmlspecialchars($cell['value']).($cell['confirmed']?'*':'') : '-';
              } ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php if($category['type']==='multi' && $crit): ?>
      <hr>
      <div class="muted">* Valorile marcate cu „*” sunt confirmate. La „multi” coloana conține scorul ponderat per jurat.</div>
    <?php endif; ?>
  </div>
</div>
</body></html>
