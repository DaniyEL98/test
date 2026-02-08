
<?php require_once __DIR__.'/db.php'; require_once __DIR__.'/auth.php'; require_once __DIR__.'/helpers.php'; require_login(); $cats=pdo()->query('SELECT id FROM categories ORDER BY category_order')->fetchAll(); ?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Rezultate – Toate</title><link rel="stylesheet" href="assets/app.css"></head><body>
<?php foreach($cats as $c){ echo '<iframe style="width:100%;height:800px;border:0;margin-bottom:20px" src="export_results.php?category_id='.(int)$c['id'].'"></iframe>'; } ?>
</body></html>
