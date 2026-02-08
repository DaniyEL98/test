
<?php
require_once __DIR__.'/db.php'; require_once __DIR__.'/config.php';
$tok=PUBLIC_REGISTER_TOKEN; if($tok!==''){ if(($_GET['token']??'')!==$tok){ http_response_code(403); echo 'Acces restricționat'; exit; } }
if(empty($_SESSION['reg_csrf'])) $_SESSION['reg_csrf']=bin2hex(random_bytes(16));
$cats=pdo()->query('SELECT id,name,type,category_order FROM categories ORDER BY category_order ASC, id ASC')->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Înscriere concurs</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container"><div class="header"><h1 class="h1">Înscriere în concurs</h1></div>
<div class="card" style="max-width:720px">
  <form method="post" action="register_submit.php" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= $_SESSION['reg_csrf'] ?>">
    <div class="grid grid-2">
      <label>Nume concurent / echipă<br><input name="name" required></label>
      <label>Club / Școală<br><input name="club"></label>
      <label>Email contact<br><input type="email" name="email"></label>
      <label>Telefon contact<br><input name="phone"></label>
    </div>
    <label>Categorie<br>
      <select name="category_id" required>
        <option value="">— selectează —</option>
        <?php foreach($cats as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['category_order'].'. '.$c['name'].' ['.$c['type'].']') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Muzică (mp3/wav) <input type="file" name="music" accept="audio/mpeg,audio/wav"></label>
    <label>Observații<br><textarea name="notes" rows="3" placeholder="ex. nivel, preferințe program"></textarea></label>
    <label><input type="checkbox" name="gdpr" required> Sunt de acord cu prelucrarea datelor în scopul înscrierii.</label>
    <div class="row"><button class="btn" type="submit">Trimite înscrierea</button></div>
  </form>
</div>
</div>
</body></html>
