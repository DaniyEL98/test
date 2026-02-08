
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
$msg=''; if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check(); $n=trim($_POST['name']??''); if($n===''){ $msg='Nume gol'; } else { $slug=strtolower(preg_replace('/[^a-z0-9]+/i','-',$n)); $st=pdo()->prepare('INSERT INTO dance_styles(name,slug,is_custom) VALUES (?,?,1)'); try{$st->execute([$n,$slug]); $msg='Adăugat';}catch(Throwable $e){$msg='Eroare: '.$e->getMessage();} } }
$styles=pdo()->query('SELECT * FROM dance_styles ORDER BY is_custom ASC, name ASC')->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dance Styles</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container"><div class="header"><h1 class="h1">Dance Styles</h1><div class="nav"><a href="admin.php">← Înapoi</a></div></div>
<?php if($msg): ?><div class="badge"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<div class="card"><form method="post"><input type="hidden" name="_csrf" value="<?= csrf_token() ?>"><label>Nume stil nou <input name="name" required placeholder="Salsa / Waltz / ..."></label> <button class="btn">Adaugă</button></form></div>
<div class="card"><table class="table"><thead><tr><th>#</th><th>Nume</th><th>Custom</th></tr></thead><tbody>
<?php foreach($styles as $s): ?><tr><td><?= $s['id'] ?></td><td><?= htmlspecialchars($s['name']) ?></td><td><?= $s['is_custom']?'DA':'NU' ?></td></tr><?php endforeach; ?>
</tbody></table></div>
</div></body></html>
