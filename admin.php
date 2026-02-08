
<?php require_once __DIR__.'/auth.php'; require_login(); ?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Eveniment – Admin</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><h1 class="h1">Admin – Panou principal</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <div class="grid grid-3">
    <div class="card"><h3>Setări eveniment</h3><div class="flex"><a class="link" href="manage_branding.php">Branding & Culori</a><a class="link" href="manage_styles.php">Dance Styles</a><a class="link" href="manage_categories.php">Categorii</a><a class="link" href="manage_users.php">Utilizatori</a></div></div>
    <div class="card"><h3>Concurenți & Heats</h3><div class="flex"><a class="link" href="manage_competitors.php">Concurenți</a><a class="link" href="manage_registrations.php">Înscrieri</a><a class="link" href="manage_start_order.php">Start Order</a><a class="link" href="manage_heats.php">Heats</a></div></div>
    <div class="card"><h3>Jurați</h3><div class="flex"><a class="link" href="manage_judge_assignments.php">Asignare jurați</a><a class="link" href="head_judge_panel.php">Head‑Judge</a></div></div>
    <div class="card"><h3>Operare LIVE</h3><div class="flex"><a class="link" href="control_live.php">Control LIVE</a><a class="link" href="monitors.php">Monitoare</a><a class="link" href="export_music.php">Export Muzică</a><a class="link" href="manage_progression.php">Progression</a></div></div>
    <div class="card"><h3>Rapoarte</h3><div class="flex"><a class="link" href="reports.php">Rapoarte & Print</a><a class="link" href="export_start_numbers.php">Numere de start</a></div></div>
    <div class="card"><h3>Sesiune</h3><div class="flex"><a class="link" href="logout.php">Logout</a></div></div>
  </div>
</div>
<script src="assets/app.js"></script>
</body></html>
