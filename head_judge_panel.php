
<?php
require_once __DIR__.'/auth.php'; require_login(); if(!is_head_judge() && !has_role('admin') && !has_role('master_jury')){ http_response_code(403); echo 'Interzis'; exit; }
require_once __DIR__.'/db.php';
$cats = pdo()->query("SELECT id,name,advance_quota FROM categories WHERE type='x' ORDER BY category_order")->fetchAll();
$cid=(int)($_GET['category_id']??($cats[0]['id']??0));
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_decision'){
  $cid=(int)$_POST['category_id']; $sel=array_map('intval', $_POST['selected']??[]);
  try{
    pdo()->beginTransaction();
    pdo()->prepare('INSERT INTO x_tiebreak_decisions(category_id,decided_by,notes) VALUES (?,?,?)')->execute([$cid,current_user()['id'], 'manual_selection']);
    $decId = (int)pdo()->lastInsertId(); $prio=1; foreach($sel as $cmp){ pdo()->prepare('INSERT INTO x_tiebreak_items(decision_id,competitor_id,priority) VALUES (?,?,?)')->execute([$decId,$cmp,$prio++]); }
    pdo()->commit(); $msg='Decizie salvată.';
  }catch(Throwable $e){ pdo()->rollBack(); $msg='Eroare: '.$e->getMessage(); }
}
$cat=pdo()->prepare('SELECT id,name,advance_quota FROM categories WHERE id=?'); $cat->execute([$cid]); $cat=$cat->fetch(); $quota=(int)($cat['advance_quota']??0);
$jud=pdo()->prepare("SELECT u.id,u.username FROM users u INNER JOIN category_judges cj ON cj.judge_id=u.id WHERE cj.category_id=? ORDER BY u.id"); $jud->execute([$cid]); $judges=$jud->fetchAll();
$comp=pdo()->prepare('SELECT id,name,club,entry_order,start_number FROM competitors WHERE category_id=? ORDER BY entry_order'); $comp->execute([$cid]); $comps=$comp->fetchAll();
$sc=pdo()->prepare('SELECT competitor_id,judge_id,value,confirmed FROM scores WHERE category_id=?'); $sc->execute([$cid]); $S=[]; while($r=$sc->fetch()){ $S[(int)$r['competitor_id']][(int)$r['judge_id']]=$r; }
$stat=[]; foreach($comps as $co){ $cid2=(int)$co['id']; $cnt=0;$tot=0; foreach($judges as $j){ $row=$S[$cid2][(int)$j['id']]??null; if($row && (int)$row['confirmed']){ $tot++; $v=strtoupper(trim((string)$row['value'])); if(in_array($v,['1','X','DA','YES'])) $cnt++; } } $stat[$cid2]=['x'=>$cnt,'tot'=>$tot]; }
usort($comps, function($a,$b) use($stat){ $A=$stat[(int)$a['id']]; $B=$stat[(int)$b['id']]; if($A['x']!==$B['x']) return $B['x']<=>$A['x']; return $A['tot']<=>$B['tot']; });
$auto=[]; if($quota>0){ foreach($comps as $co){ $c=$stat[(int)$co['id']]; if($c['tot']>0 && $c['x']>floor($c['tot']/2)) $auto[]=(int)$co['id']; } }
?>
<!doctype html>
<html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Head Judge – Decizii X</title>
<link rel="stylesheet" href="assets/app.css">
<style>.auto{background:rgba(34,197,94,.10)} .needs{background:rgba(245,158,11,.10)}</style>
</head><body>
<div class="container">
  <div class="header"><a class="link" href="admin.php">&larr; Înapoi</a><h1 class="h1">Head Judge – Decizii X</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <?php if($msg): ?><div class="card"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
    <label>Categorie:
      <select onchange="location.href='head_judge_panel.php?category_id='+this.value">
        <?php foreach($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cid===(int)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="hilite">Quota de avans: <b><?= $quota?:'-' ?></b></div>
  </div>
  <form method="post" class="card" id="formSel">
    <input type="hidden" name="action" value="save_decision">
    <input type="hidden" name="category_id" value="<?= (int)$cid ?>">
    <h3>Voturi pe jurat & selecție calificați</h3>
    <table class="table"><thead><tr><th>#</th><th>Concurent</th><th>X/Total</th><?php foreach($judges as $j): ?><th><?= htmlspecialchars($j['username']) ?></th><?php endforeach; ?><th>Select</th></tr></thead><tbody>
      <?php foreach($comps as $co): $cid2=(int)$co['id']; $st=$stat[$cid2]; $isAuto=in_array($cid2,$auto,true); ?>
        <tr class="<?= $isAuto?'auto':'needs' ?>">
          <td><?= htmlspecialchars($co['start_number']?('#'.$co['start_number']):$co['entry_order']) ?></td>
          <td><?= htmlspecialchars($co['name']) ?></td>
          <td><?= (int)$st['x'] ?>/<?= (int)$st['tot'] ?></td>
          <?php foreach($judges as $j): $r=$S[$cid2][(int)$j['id']]??null; $v=strtoupper(trim((string)($r['value']??''))); $ok=$r && (int)$r['confirmed'] && in_array($v,['1','X','DA','YES']); ?>
            <td><?= $r? ($ok?'<span class="badge ok">X</span>':'<span class="badge no">0</span>') : '—' ?></td>
          <?php endforeach; ?>
          <td>
            <?php if($isAuto): ?>
              <input type="checkbox" name="selected[]" value="<?= $cid2 ?>" checked disabled>
              <input type="hidden" name="selected[]" value="<?= $cid2 ?>">
            <?php else: ?>
              <input type="checkbox" class="chk" name="selected[]" value="<?= $cid2 ?>">
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
    <div class="muted">Verde = intră automat (majoritate X). Portocaliu = necesită decizie. Quota: <b><?= $quota?:'-' ?></b>.</div>
    <div class="row"><button class="btn">Salvează decizia</button></div>
  </form>
</div>
<script src="assets/app.js"></script>
<script>
var quota = <?= (int)$quota ?>; if(quota>0){
  var form=document.getElementById('formSel'); var chks=[].slice.call(form.querySelectorAll('input.chk'));
  function enforce(){ var total=[].slice.call(form.querySelectorAll('input[name="selected[]"]')).filter(function(x){return x.checked||x.disabled;}).length; if(total>quota){ alert('Ai depășit quota de avans! Deselectează pe cineva.'); return false; } return true; }
  chks.forEach(function(c){ c.addEventListener('change', enforce); });
  form.addEventListener('submit', function(e){ if(!enforce()) e.preventDefault(); });
}
</script>
</body></html>
