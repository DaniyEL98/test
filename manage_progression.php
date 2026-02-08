
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(($_POST['action']??'')==='save'){
    $cid=(int)$_POST['category_id']; $next=(($_POST['next_category_id']??'')!=='')?(int)$_POST['next_category_id']:null; $quota=(($_POST['advance_quota']??'')!=='')?(int)$_POST['advance_quota']:null; pdo()->prepare('UPDATE categories SET next_category_id=?, advance_quota=? WHERE id=?')->execute([$next,$quota,$cid]); $msg='Salvat.';
  }
  if(($_POST['action']??'')==='save_map'){
    $cid=(int)$_POST['category_id']; $map=trim($_POST['map']??''); $json='[]'; if($map!==''){ $arr=array_map('intval', array_filter(array_map('trim', explode(',', $map)))); $json=json_encode($arr, JSON_UNESCAPED_UNICODE); } pdo()->prepare('INSERT INTO progression_maps(category_id,map_json) VALUES(?,?) ON DUPLICATE KEY UPDATE map_json=VALUES(map_json)')->execute([$cid,$json]); $msg='Hartă de poziții salvată.';
  }
  if(($_POST['action']??'')==='apply_map_all'){
    $src=(int)$_POST['category_id']; $row=pdo()->prepare('SELECT map_json FROM progression_maps WHERE category_id=?'); $row->execute([$src]); $js=$row->fetch()['map_json']??'[]'; $ids=pdo()->query('SELECT id FROM categories WHERE next_category_id IS NOT NULL')->fetchAll(); foreach($ids as $c){ pdo()->prepare('INSERT INTO progression_maps(category_id,map_json) VALUES(?,?) ON DUPLICATE KEY UPDATE map_json=VALUES(map_json)')->execute([(int)$c['id'],$js]); } $msg='Aplicat hartă pentru toate categoriile cu progresie.';
  }
}
$cats=pdo()->query('SELECT id,name,type,advance_quota,next_category_id FROM categories ORDER BY category_order')->fetchAll();
function get_map($cid){ $st=pdo()->prepare('SELECT map_json FROM progression_maps WHERE category_id=?'); $st->execute([$cid]); $js=$st->fetch()['map_json']??'[]'; $arr=json_decode($js,true)?:[]; return implode(',', $arr); }
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Progression Manager</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><a class="link" href="admin.php">&larr; Înapoi</a><h1 class="h1">Progression Manager</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <?php if($msg): ?><div class="card"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
    <table class="table"><thead><tr><th>Categorie</th><th>Următoarea</th><th>Quota</th><th>Hartă poziții (ex: 1,2,4,5)</th><th>Act</th></tr></thead><tbody>
      <?php foreach($cats as $c): ?>
        <tr>
          <form method="post" style="display:contents">
          <input type="hidden" name="action" value="save"><input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
          <td><?= htmlspecialchars($c['name']) ?></td>
          <td><select name="next_category_id"><option value="">(niciuna)</option>
            <?php foreach($cats as $k): if((int)$k['id']===(int)$c['id']) continue; ?>
              <option value="<?= (int)$k['id'] ?>" <?= ((int)$c['next_category_id']===(int)$k['id'])?'selected':'' ?>><?= htmlspecialchars($k['name']) ?></option>
            <?php endforeach; ?></select></td>
          <td><input class="small" type="number" name="advance_quota" value="<?= htmlspecialchars((string)($c['advance_quota']??'')) ?>"></td>
          <td>
            <input class="small" name="map" value="<?= htmlspecialchars(get_map((int)$c['id'])) ?>" placeholder="ex: 1,2,4,5">
            <button name="action" value="save_map">Salvează hartă</button>
          </td>
          <td><button class="btn">Salvează</button></td>
          </form>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
  <div class="card">
    <h3>Aplică această hartă la toate categoriile cu progresie</h3>
    <form method="post">
      <label>Categorie sursă:
        <select name="category_id">
          <?php foreach($cats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <button class="btn" name="action" value="apply_map_all">Aplică</button>
    </form>
  </div>
</div>
<script src="assets/app.js"></script>
</body></html>
