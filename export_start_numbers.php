<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php'; require_once __DIR__.'/helpers.php';
$layout = $_GET['layout'] ?? '1x1'; // 1x1 | 1x2 | 2x2
$mode   = $_GET['mode']   ?? 'per_category'; // per_category | global
$catId  = (int)($_GET['category_id'] ?? 0);
$showCat= (int)($_GET['show_cat'] ?? 1);
$showName=(int)($_GET['show_name'] ?? 1);
$b = get_branding();

if ($mode==='global') {
  $items = pdo()->query('SELECT c.*, cat.name AS cat_name FROM competitors c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.start_number IS NOT NULL ORDER BY c.start_number')->fetchAll();
} else {
  if ($catId<=0) { echo 'Alege categorie pentru modul per_category'; exit; }
  $st=pdo()->prepare('SELECT c.*, cat.name AS cat_name FROM competitors c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.category_id=? ORDER BY c.entry_order');
  $st->execute([$catId]); $items=$st->fetchAll();
}
?>
<!doctype html>
<html lang="ro">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Numere start</title>
  <link rel="stylesheet" href="assets/app.css">
  <style>
    .slot{display:flex;align-items:center;justify-content:center;border:1px solid var(--border);border-radius:8px;padding:8px;min-height:260px}
    .nr{font-weight:800;font-size:96px;line-height:1}
    .meta{margin-top:10px;font-size:14px;text-align:center}
    .grid-1x1{display:grid;grid-template-columns:1fr;gap:12px}
    .grid-1x2{display:grid;grid-template-columns:1fr;gap:8px}
    .grid-2x2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    @media print { @page{size:A4;margin:10mm} .no-print{display:none} .pagebreak{page-break-after:always} }
  </style>
</head>
<body>
<div class="container">
  <div class="header no-print">
    <a class="link" href="reports.php">&larr; Înapoi</a>
    <h1 class="h1">Numere de start</h1>
    <button class="themeToggle" onclick="toggleTheme()">Tema</button>
  </div>
  <div class="card">
    <div class="grid grid-2">
      <div>
        <form method="get">
          <label>Layout:
            <select name="layout">
              <option value="1x1" <?= $layout==='1x1'?'selected':'' ?>>1 / pagină</option>
              <option value="1x2" <?= $layout==='1x2'?'selected':'' ?>>2 / pagină</option>
              <option value="2x2" <?= $layout==='2x2'?'selected':'' ?>>4 / pagină</option>
            </select>
          </label>
          <label>Mod:
            <select name="mode">
              <option value="per_category" <?= $mode==='per_category'?'selected':'' ?>>per categorie</option>
              <option value="global" <?= $mode==='global'?'selected':'' ?>>global</option>
            </select>
          </label>
          <label>Arată categorie: <input type="checkbox" name="show_cat" value="1" <?= $showCat?'checked':'' ?>></label>
          <label>Arată nume: <input type="checkbox" name="show_name" value="1" <?= $showName?'checked':'' ?>></label>
          <label>Categorie:
            <select name="category_id">
              <?php foreach(pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll() as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $catId===(int)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
              <?php endforeach ?>
            </select>
          </label>
          <button class="btn">Previzualizează</button>
          <button type="button" onclick="window.print()">Printează / PDF</button>
        </form>
      </div>
      <div>
        <?php if(!empty($b['logo_header'])): ?>
          <img class="logo" style="width:<?= htmlspecialchars($b['logo_header_w']??'auto') ?>;height:<?= htmlspecialchars($b['logo_header_h']??'auto') ?>" src="<?= htmlspecialchars($b['logo_header']) ?>">
        <?php endif ?>
      </div>
    </div>
  </div>

  <?php
  $perPage = ($layout==='1x1')?1:(($layout==='1x2')?2:4);
  $count=0;
  foreach($items as $it):
    if($count % $perPage === 0){
      if($count>0) echo '<div class="pagebreak"></div>';
      echo '<div class="grid '.($layout==='1x1'?'grid-1x1':($layout==='1x2'?'grid-1x2':'grid-2x2')).'">';
    }
  ?>
    <div class="slot">
      <div>
        <div class="nr">#<?= htmlspecialchars($it['start_number']??'') ?></div>
        <div class="meta">
          <?php if($showName): ?><div><?= htmlspecialchars($it['name']) ?></div><?php endif; ?>
          <?php if($showCat): ?><div class="muted"><?= htmlspecialchars($it['cat_name']??'') ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  <?php
    $count++;
    if($count % $perPage === 0) echo '</div>';
  endforeach;
  if($count % $perPage !== 0) echo '</div>';
  ?>
</div>
<script src="assets/app.js"></script>
</body>
</html>
