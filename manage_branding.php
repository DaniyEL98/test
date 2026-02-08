
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php'; require_once __DIR__.'/helpers.php';
$msg=''; if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check(); $name=trim($_POST['event_name']??''); $h=trim($_POST['logo_header']??''); $p=trim($_POST['logo_platform']??''); $d=trim($_POST['logo_display']??'');
$hw=trim($_POST['logo_header_w']??''); $hh=trim($_POST['logo_header_h']??''); $pw=trim($_POST['logo_platform_w']??''); $ph=trim($_POST['logo_platform_h']??''); $dw=trim($_POST['logo_display_w']??''); $dh=trim($_POST['logo_display_h']??'');
$c1=trim($_POST['brand_color1']??''); $c2=trim($_POST['brand_color2']??''); $c3=trim($_POST['brand_color3']??'');
$st=pdo()->prepare('INSERT INTO branding(id,event_name,logo_header,logo_platform,logo_display,logo_header_w,logo_header_h,logo_platform_w,logo_platform_h,logo_display_w,logo_display_h,brand_color1,brand_color2,brand_color3) VALUES (1,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE event_name=VALUES(event_name), logo_header=VALUES(logo_header), logo_platform=VALUES(logo_platform), logo_display=VALUES(logo_display), logo_header_w=VALUES(logo_header_w), logo_header_h=VALUES(logo_header_h), logo_platform_w=VALUES(logo_platform_w), logo_platform_h=VALUES(logo_platform_h), logo_display_w=VALUES(logo_display_w), logo_display_h=VALUES(logo_display_h), brand_color1=VALUES(brand_color1), brand_color2=VALUES(brand_color2), brand_color3=VALUES(brand_color3)');
$st->execute([$h,$p,$d,$hw,$hh,$pw,$ph,$dw,$dh,$c1,$c2,$c3]); $msg='Salvat.'; }
$b=get_branding();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Branding</title><link rel="stylesheet" href="<?= BASE_PATH ?>/assets/app.css"></head><body>
<div class="container"><div class="header"><h1 class="h1">Branding & Culori</h1><div class="nav"><a href="<?= BASE_PATH ?>/admin.php">← Înapoi</a></div></div>
<?php if($msg): ?><div class="badge" style="margin-bottom:10px"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<div class="card" style="max-width:840px">
  <form method="post" action="<?= BASE_PATH ?>/manage_branding.php">
    <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
    <label>Numele evenimentului <input name="event_name" value="<?= htmlspecialchars($b['event_name']??'') ?>"></label>
    <hr>
    <h3>Logo‑uri</h3>
    <label>Antet (URL) <input name="logo_header" value="<?= htmlspecialchars($b['logo_header']??'') ?>"></label>
    <label>Lățime x Înălțime (ex. 160px / auto) <input name="logo_header_w" value="<?= htmlspecialchars($b['logo_header_w']??'') ?>"> <input name="logo_header_h" value="<?= htmlspecialchars($b['logo_header_h']??'') ?>"></label>
    <label>Platformă (URL) <input name="logo_platform" value="<?= htmlspecialchars($b['logo_platform']??'') ?>"></label>
    <label>Lățime x Înălțime <input name="logo_platform_w" value="<?= htmlspecialchars($b['logo_platform_w']??'') ?>"> <input name="logo_platform_h" value="<?= htmlspecialchars($b['logo_platform_h']??'') ?>"></label>
    <label>Afișaje (URL) <input name="logo_display" value="<?= htmlspecialchars($b['logo_display']??'') ?>"></label>
    <label>Lățime x Înălțime <input name="logo_display_w" value="<?= htmlspecialchars($b['logo_display_w']??'') ?>"> <input name="logo_display_h" value="<?= htmlspecialchars($b['logo_display_h']??'') ?>"></label>
    <hr>
    <h3>Culori</h3>
    <label>Brand #1 <input name="brand_color1" value="<?= htmlspecialchars($b['brand_color1']??'') ?>" placeholder="#2563eb"></label>
    <label>Brand #2 <input name="brand_color2" value="<?= htmlspecialchars($b['brand_color2']??'') ?>" placeholder="#22c55e"></label>
    <label>Brand #3 <input name="brand_color3" value="<?= htmlspecialchars($b['brand_color3']??'') ?>" placeholder="#f59e0b"></label>
    <div class="row"><button class="btn">Salvează</button></div>
  </form>
</div>
</div>
</body></html>
