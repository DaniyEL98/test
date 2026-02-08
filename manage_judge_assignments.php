
<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='assign_cat'){
  $cid=(int)$_POST['category_id'];
  pdo()->prepare('DELETE FROM category_judges WHERE category_id=?')->execute([$cid]);
  foreach(($_POST['judges']??[]) as $jid){ pdo()->prepare('INSERT INTO category_judges(category_id,judge_id) VALUES(?,?)')->execute([$cid,(int)$jid]); }
  $msg='Salvat asignările pentru categorie.';
}
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='assign_all'){
  $ids=pdo()->query('SELECT id FROM categories')->fetchAll(); $jud=pdo()->query("SELECT id FROM users WHERE role='judge'")->fetchAll();
  foreach($ids as $c){ foreach($jud as $u){ pdo()->prepare('INSERT IGNORE INTO category_judges(category_id,judge_id) VALUES(?,?)')->execute([(int)$c['id'],(int)$u['id']]); } }
  $msg='Toți jurații au fost alocați la toate categoriile.';
}
$cats=pdo()->query('SELECT id,name FROM categories ORDER BY category_order,id')->fetchAll();
$judges=pdo()->query("SELECT id,username FROM users WHERE role='judge' ORDER BY id")->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Asignare jurați</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><a class="link" href="admin.php">&larr; Înapoi</a><h1 class="h1">Asignare jurați</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <?php if($msg): ?><div class="card"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
    <form method="post" onsubmit="return confirm('Sigur aloci toți jurații la toate categoriile?')">
      <input type="hidden" name="action" value="assign_all">
      <button>Alocare automată: toți la toate</button>
    </form>
  </div>
  <?php foreach($cats as $c): $assigned = pdo()->prepare('SELECT judge_id FROM category_judges WHERE category_id=?'); $assigned->execute([(int)$c['id']]); $a = array_column($assigned->fetchAll(),'judge_id'); ?>
    <div class="card">
      <form method="post">
        <input type="hidden" name="action" value="assign_cat">
        <input type="hidden" name="category_id" value="<?= (int)$c['id'] ?>">
        <h3><?= htmlspecialchars($c['name']) ?></h3>
        <div class="flex">
          <?php foreach($judges as $j): ?>
            <label><input type="checkbox" name="judges[]" value="<?= (int)$j['id'] ?>" <?= in_array((int)$j['id'],$a,true)?'checked':'' ?>> <?= htmlspecialchars($j['username']) ?></label>
          <?php endforeach; ?>
        </div>
        <button class="btn">Salvează</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>
<script src="assets/app.js"></script>
</body></html>
