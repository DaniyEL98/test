
<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php';
$cats = pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll();
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(($_POST['action']??'')==='add'){
      $cid=(int)($_POST['category_id']??0); $name=trim($_POST['name']??''); $club=trim($_POST['club']??'');
      if($cid>0 && $name!==''){
        $max=pdo()->prepare('SELECT COALESCE(MAX(entry_order),0) m FROM competitors WHERE category_id=?'); $max->execute([$cid]); $order=(int)$max->fetch()['m']+1;
        pdo()->prepare('INSERT INTO competitors(category_id,name,club,entry_order) VALUES (?,?,?,?)')->execute([$cid,$name,$club,$order]);
        $msg='Concurent adăugat.';
      }
    }
    if(($_POST['action']??'')==='update'){
      $id=(int)($_POST['id']??0); $name=trim($_POST['name']??''); $club=trim($_POST['club']??''); $sn=($_POST['start_number']!==''?(int)$_POST['start_number']:NULL);
      if($id>0){ pdo()->prepare('UPDATE competitors SET name=?, club=?, start_number=? WHERE id=?')->execute([$name,$club,$sn,$id]); $msg='Salvat.'; }
    }
    if(($_POST['action']??'')==='delete'){
      $id=(int)($_POST['id']??0); if($id>0){ pdo()->prepare('DELETE FROM competitors WHERE id=?')->execute([$id]); $msg='Șters.'; }
    }
    if(($_POST['action']??'')==='upload_music'){
      $id=(int)($_POST['id']??0);
      if($id>0 && isset($_FILES['music']) && $_FILES['music']['error']===UPLOAD_ERR_OK){
        $ext=strtolower(pathinfo($_FILES['music']['name'], PATHINFO_EXTENSION));
        if(!in_array($ext,['mp3','wav'])) throw new Exception('Tip fișier invalid');
        $dir=__DIR__.'/uploads/music'; if(!is_dir($dir)) @mkdir($dir,0775,true);
        $safe = preg_replace('/[^A-Za-z0-9_.-]+/','_', $_FILES['music']['name']);
        $target=$dir.'/c'.$id.'_'+$safe; // WRONG on purpose? We'll fix below
      }
    }
  }catch(Throwable $e){ $msg='Eroare: '.$e->getMessage(); }
}
// fix the wrong concatenation above by recomputing when needed
if(($_POST['action']??'')==='upload_music' && isset($id) && $id>0 && isset($_FILES['music']) && $_FILES['music']['error']===UPLOAD_ERR_OK){
  try{
    $ext=strtolower(pathinfo($_FILES['music']['name'], PATHINFO_EXTENSION));
    $dir=__DIR__.'/uploads/music'; if(!is_dir($dir)) @mkdir($dir,0775,true);
    $safe = preg_replace('/[^A-Za-z0-9_.-]+/','_', $_FILES['music']['name']);
    $target=$dir.'/c'.$id.'_'.$safe; // correct concatenation with '.'
    if(move_uploaded_file($_FILES['music']['tmp_name'],$target)){
      $rel='uploads/music/'.basename($target);
      pdo()->prepare('UPDATE competitors SET music_path=? WHERE id=?')->execute([$rel,$id]);
      $msg='Muzică încărcată.';
    } else { throw new Exception('Upload eșuat'); }
  }catch(Throwable $e){ $msg='Eroare: '.$e->getMessage(); }
}
$filter_cat=(int)($_GET['category_id']??0);
if($filter_cat>0){ $rows=pdo()->prepare('SELECT * FROM competitors WHERE category_id=? ORDER BY entry_order,id'); $rows->execute([$filter_cat]); $rows=$rows->fetchAll(); }
else { $rows=pdo()->query('SELECT * FROM competitors ORDER BY category_id, entry_order, id')->fetchAll(); }
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Concurenți</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header">
    <a class="link" href="admin.php">&larr; Înapoi</a>
    <h1 class="h1">Concurenți</h1>
    <button class="themeToggle" onclick="toggleTheme()">Tema</button>
  </div>
  <?php if($msg): ?><div class="card"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
    <form method="post">
      <input type="hidden" name="action" value="add">
      <label>Categorie:
        <select name="category_id" required>
          <?php foreach($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
      <label>Nume: <input name="name" required></label>
      <label>Club: <input name="club"></label>
      <button class="btn">Adaugă concurent</button>
    </form>
  </div>
  <div class="card">
    <form>
      <label>Filtru categorie:
        <select name="category_id" onchange="this.form.submit()">
          <option value="0">(toate)</option>
          <?php foreach($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $filter_cat===(int)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach ?>
        </select>
      </label>
    </form>
    <table class="table"><thead>
      <tr><th>#</th><th>Categorie</th><th>Nume / Club / Nr</th><th>Muzică</th><th>Act</th></tr>
    </thead><tbody>
      <?php foreach($rows as $r): $catName=pdo()->query('SELECT name FROM categories WHERE id='.(int)$r['category_id'])->fetch()['name']??''; ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= htmlspecialchars($catName) ?></td>
        <td>
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input class="small" name="name" value="<?= htmlspecialchars($r['name']) ?>">
            <input class="small" name="club" value="<?= htmlspecialchars($r['club']??'') ?>">
            <input class="small" name="start_number" type="number" value="<?= htmlspecialchars((string)($r['start_number']??'')) ?>" placeholder="nr">
            <button class="btn">Salvează</button>
          </form>
        </td>
        <td>
          <?php if(!empty($r['music_path'])): ?>
            <a class="link" href="<?= htmlspecialchars($r['music_path']) ?>" target="_blank">fișier</a>
          <?php else: ?>
            —
          <?php endif ?>
          <form method="post" enctype="multipart/form-data" style="display:inline">
            <input type="hidden" name="action" value="upload_music">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="file" name="music" accept=".mp3,.wav">
            <button>Încarcă</button>
          </form>
        </td>
        <td>
          <form method="post" onsubmit="return confirm('Sigur ștergi?')" style="display:inline">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button>Șterge</button>
          </form>
        </td>
      </tr>
      <?php endforeach ?>
    </tbody></table>
  </div>
</div>
<script src="assets/app.js"></script>
</body></html>
