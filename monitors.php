
<?php
require_once __DIR__.'/auth.php'; require_login();
?>
<!doctype html><html lang="ro"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Monitoare</title>
<link rel="stylesheet" href="<?= BASE_PATH ?>/assets/app.css">
</head><body>
<div class="container">
  <div class="header"><h1 class="h1">Monitoare & Overlay</h1><div class="nav"><a href="<?= BASE_PATH ?>/admin.php">← Înapoi</a></div></div>
  <div class="grid grid-2">
    <div class="card"><h2>Public</h2><a class="btn" target="_blank" href="<?= BASE_PATH ?>/live_monitor.php">Deschide</a></div>
    <div class="card"><h2>Muzică</h2><a class="btn" target="_blank" href="<?= BASE_PATH ?>/music_monitor.php">Deschide</a></div>
    <div class="card"><h2>Intrări</h2><a class="btn" target="_blank" href="<?= BASE_PATH ?>/stage_monitor.php">Deschide</a></div>
    <div class="card"><h2>Overlay (burtieră)</h2>
      <div class="row">Stil: <a class="link" target="_blank" href="<?= BASE_PATH ?>/overlay_lowerthird.php?style=1">Subțire</a> · <a class="link" target="_blank" href="<?= BASE_PATH ?>/overlay_lowerthird.php?style=2">Gros</a></div>
      <div class="muted">Folosește ca „Browser Source” în OBS/StreamYard.</div>
    </div>
  </div>
</div>
</body></html>
