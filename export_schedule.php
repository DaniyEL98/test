
<?php require_once __DIR__.'/db.php'; require_once __DIR__.'/auth.php'; require_once __DIR__.'/helpers.php'; require_login(); $cats=pdo()->query('SELECT * FROM categories ORDER BY category_order ASC, id ASC')->fetchAll(); $b=get_branding(); ?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Desfășurător</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header no-print"><h1 class="h1">Desfășurător <?php if($b['logo_header']): ?><img class="logo" style="width:<?= htmlspecialchars($b['logo_header_w']??'auto') ?>;height:<?= htmlspecialchars($b['logo_header_h']??'auto') ?>" src="<?= htmlspecialchars($b['logo_header']) ?>"><?php endif; ?></h1><button onclick="window.print()">Printează / PDF</button></div>
  <?php foreach($cats as $c): $s=pdo()->prepare('SELECT * FROM competitors WHERE category_id=? ORDER BY entry_order ASC, id ASC'); $s->execute([$c['id']]); $comps=$s->fetchAll(); ?>
    <div class="card">
      <h2><?= htmlspecialchars($c['category_order'].'. '.$c['name'].' ['.$c['type'].']') ?></h2>
      <table class="table"><thead><tr><th>Ordine</th><th>Nr start</th><th>Nume</th><th>Club</th></tr></thead><tbody>
      <?php foreach($comps as $r): ?><tr><td><?= htmlspecialchars($r['entry_order']) ?></td><td><?= htmlspecialchars($r['start_number']??'') ?></td><td><?= htmlspecialchars($r['name']) ?></td><td><?= htmlspecialchars($r['club']??'') ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
  <?php endforeach; ?>
</div>
</body></html>
