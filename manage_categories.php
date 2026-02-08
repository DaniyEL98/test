
<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(($_POST['action']??'')==='add_cat'){
      $type=$_POST['type']??'standard'; $ord=(int)($_POST['category_order']??0); $gs=in_array($type,['x','skating'],true)? (int)($_POST['group_size']??6) : 6; $fm=trim($_POST['final_method']??'mean'); $styleId=(($_POST['dance_style_id']??'')!=='')?(int)$_POST['dance_style_id']:null; $stage=trim($_POST['stage_type']??'other');
      // Auto-name generator
      $solo=$_POST['solo_duo']??''; $age=$_POST['age']??''; $styleName=''; if($styleId){ $s=pdo()->prepare('SELECT name FROM dance_styles WHERE id=?'); $s->execute([$styleId]); $styleName=$s->fetch()['name']??''; }
      $stageName=$stage; $custom=trim($_POST['name_custom']??'');
      $auto=trim(($solo?($solo+' '):'') + ($age?($age+' – '):'') + ($styleName?($styleName+' – '):'') + $stageName);
      // fix concatenation using '.'
      $auto = trim(($solo?($solo.' '):'').($age?($age.' – '):'').($styleName?($styleName.' – '):'').$stageName);
      $name = trim(($auto? $auto : 'Categorie nouă').($custom? (' '.$custom) : ''));
      pdo()->prepare('INSERT INTO categories(name,type,category_order,group_size,final_method,dance_style_id,stage_type) VALUES (?,?,?,?,?,?,?)')
        ->execute([$name,$type,$ord,$gs,$fm,$styleId,$stage]);
      $msg='Creat: '.$name;
    }
    if(($_POST['action']??'')==='update_cat'){
      $id=(int)$_POST['id']; $name=trim($_POST['name']??''); $type=$_POST['type']??'standard'; $ord=(int)($_POST['category_order']??0);
      $gs=in_array($type,['x','skating'],true)? (int)($_POST['group_size']??6) : 6; $fm=trim($_POST['final_method']??'mean'); $styleId=(($_POST['dance_style_id']??'')!=='')?(int)$_POST['dance_style_id']:null; $stage=trim($_POST['stage_type']??'other'); $next=(($_POST['next_category_id']??'')!=='')?(int)$_POST['next_category_id']:null; $quota=(($_POST['advance_quota']??'')!=='')?(int)$_POST['advance_quota']:null;
      pdo()->prepare('UPDATE categories SET name=?,type=?,category_order=?,group_size=?,final_method=?,dance_style_id=?,stage_type=?,next_category_id=?,advance_quota=? WHERE id=?')
        ->execute([$name,$type,$ord,$gs,$fm,$styleId,$stage,$next,$quota,$id]);
      $msg='Actualizat.';
    }
  }catch(Throwable $e){ $msg='Eroare: '.$e->getMessage(); }
}
$cats=pdo()->query('SELECT * FROM categories ORDER BY category_order ASC, id ASC')->fetchAll();
$styles=pdo()->query('SELECT id,name FROM dance_styles ORDER BY name')->fetchAll();
$users=pdo()->query("SELECT id,username,is_head_judge FROM users WHERE role='judge' OR is_head_judge=1 ORDER BY id")->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Categorii</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><a class="link" href="admin.php">&larr; Înapoi</a><h1 class="h1">Categorii</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <?php if($msg): ?><div class="card"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <div class="card">
    <h3>Adaugă categorie (cu nume generat)</h3>
    <form method="post">
      <input type="hidden" name="action" value="add_cat">
      <div class="grid grid-3">
        <label>Tip jurizare
          <select name="type">
            <option value="standard">standard</option>
            <option value="multi">multi</option>
            <option value="x">x</option>
            <option value="skating">skating</option>
          </select>
        </label>
        <label>Ordine <input type="number" name="category_order" value="0" class="small"></label>
        <label class="row-group-size">Dimensiune grup <input type="number" name="group_size" value="6" class="small"></label>
        <label>Metodă finală
          <select name="final_method">
            <option>mean</option><option>median</option><option>trimmed_10</option><option>Skating (full)</option>
          </select>
        </label>
        <label>Dance style
          <select name="dance_style_id">
            <option value="">(fără)</option>
            <?php foreach($styles as $s): ?><option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Etapă
          <select name="stage_type">
            <option>Qualifiers</option><option>Round of 32</option><option>Round of 16</option><option>Quarterfinal</option><option>Semifinal</option><option>Final</option><option>other</option>
          </select>
        </label>
        <label>Solo/Duo/…
          <select name="solo_duo"><option>Solo</option><option>Duo</option><option>Trio</option><option>Crew</option></select>
        </label>
        <label>Vârstă
          <select name="age"><option>Kids</option><option>Teens</option><option>Adults</option><option>Open</option></select>
        </label>
        <label>Sufix nume (opțional) <input name="name_custom" placeholder="ex: – Grupa B"></label>
      </div>
      <button class="btn">Adaugă</button>
    </form>
  </div>

  <div class="card">
    <h3>Categorii</h3>
    <table class="table"><thead><tr><th>#</th><th>Nume</th><th>Tip</th><th>Ordine</th><th>Grup</th><th>Final method</th><th>Stage</th><th>Next</th><th>Quota</th><th>Act</th></tr></thead><tbody>
      <?php foreach($cats as $c): ?>
      <tr>
        <td><?= (int)$c['id'] ?></td>
        <td><form method="post"><input type="hidden" name="action" value="update_cat"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <input class="small" name="name" value="<?= htmlspecialchars($c['name']) ?>">
        </td>
        <td>
          <select name="type">
            <?php foreach(['standard','multi','x','skating'] as $t): ?><option value="<?= $t ?>" <?= $c['type']===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?>
          </select>
        </td>
        <td><input class="small" type="number" name="category_order" value="<?= (int)$c['category_order'] ?>"></td>
        <td><input class="small" type="number" name="group_size" value="<?= (int)$c['group_size'] ?>"></td>
        <td><input class="small" name="final_method" value="<?= htmlspecialchars($c['final_method']) ?>"></td>
        <td><input class="small" name="stage_type" value="<?= htmlspecialchars($c['stage_type']) ?>"></td>
        <td>
          <select name="next_category_id"><option value="">(niciuna)</option>
            <?php foreach($cats as $k): if((int)$k['id']===(int)$c['id']) continue; ?>
              <option value="<?= (int)$k['id'] ?>" <?= ((int)$c['next_category_id']===(int)$k['id'])?'selected':'' ?>><?= htmlspecialchars($k['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input class="small" type="number" name="advance_quota" value="<?= htmlspecialchars((string)($c['advance_quota']??'')) ?>"></td>
        <td><button class="btn">Salvează</button></form></td>
      </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<script src="assets/app.js"></script>
<script>
(function(){
  function updateGroupRow(ctx){ const sel=ctx.querySelector('select[name="type"]'); const row=ctx.querySelector('input[name="group_size"]').closest('td,div,label'); if(!sel||!row) return; const v=sel.value; const show = (v==='x'||v==='skating'); row.style.display = show?'':'none'; }
  document.querySelectorAll('tr').forEach(updateGroupRow);
  document.querySelectorAll('select[name="type"]').forEach(s=> s.addEventListener('change', e=> updateGroupRow(e.target.closest('tr')||document)) );
})();
</script>
</body></html>
