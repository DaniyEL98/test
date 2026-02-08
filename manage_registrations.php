
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $a=$_POST['action']??''; $id=(int)($_POST['id']??0);
  if($a==='approve'){
    $r=pdo()->prepare('SELECT * FROM registrations WHERE id=?'); $r->execute([$id]); $reg=$r->fetch(); if($reg){
      // adaugă în competitors la finalul ordinii
      $max=pdo()->prepare('SELECT COALESCE(MAX(entry_order),0) m FROM competitors WHERE category_id=?'); $max->execute([$reg['category_id']]); $order=(int)$max->fetch()['m']+1;
      $ins=pdo()->prepare('INSERT INTO competitors(category_id,name,club,entry_order) VALUES (?,?,?,?)'); $ins->execute([(int)$reg['category_id'],$reg['name'],$reg['club'],$order]);
      pdo()->prepare('UPDATE registrations SET status="approved" WHERE id=?')->execute([$id]); $msg='Aprobat.';
    }
  } elseif($a==='reject'){
    pdo()->prepare('UPDATE registrations SET status="rejected" WHERE id=?')->execute([$id]); $msg='Respins.';
  }
}
$cats=pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll();
$regs=pdo()->query('SELECT r.*, c.name AS cat_name FROM registrations r LEFT JOIN categories c ON c.id=r.category_id ORDER BY r.created_at DESC')->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Înscrieri</title><link rel="stylesheet" href="assets/app.css"><script>try{document.documentElement.setAttribute('data-theme', localStorage.getItem('theme')||'dark')}catch(e){}</script></head><body>
<div class="container">
  <div class="header"><h1 class="h1">Înscrieri</h1><div class="nav"><a href="admin.php">← Înapoi</a> <span class="themeToggle" onclick="toggleTheme()">Tema</span></div></div>
  <?php if($msg): ?><div class="badge"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <div class="card">
    <table class="table"><thead><tr><th>#</th><th>Nume</th><th>Club</th><th>Categorie</th><th>Status</th><th>Act</th></tr></thead><tbody>
      <?php foreach($regs as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['club']??'') ?></td>
          <td><?= htmlspecialchars($r['cat_name']??'') ?></td>
          <td><?= htmlspecialchars($r['status']) ?></td>
          <td>
            <?php if($r['status']==='pending'): ?>
              <form method="post" style="display:inline"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="approve"><button class="btn">Aprobă</button></form>
              <form method="post" style="display:inline"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="reject"><button>Respinge</button></form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<script>function toggleTheme(){const th=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light'; document.documentElement.setAttribute('data-theme',th); try{localStorage.setItem('theme',th)}catch(e){}}</script>
</body></html>
