
<?php require_once __DIR__.'/auth.php'; require_role('admin'); ?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rapoarte</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><h1 class="h1">Rapoarte</h1><div class="nav"><a href="admin.php">← Înapoi</a></div></div>
  <div class="grid grid-2">
    <div class="card"><h2>Desfășurător</h2><a class="btn" href="export_schedule.php" target="_blank">Deschide</a></div>
    <div class="card"><h2>Rezultate – toate categoriile</h2><a class="btn" href="export_all_results.php" target="_blank">Deschide</a></div>
    <div class="card"><h2>Numere de start</h2><a class="btn" href="export_start_numbers.php" target="_blank">Generează & tipărește</a></div>
  </div>
</div>
</body></html>
