
<?php
require_once __DIR__.'/db.php'; require_once __DIR__.'/auth.php'; require_once __DIR__.'/helpers.php';
$b=get_branding(); $logo=$b['logo_platform']??null; $event=$b['event_name']??'';
$error=''; try{
 if($_SERVER['REQUEST_METHOD']==='POST'){
   $u=trim($_POST['username']??''); $p=$_POST['password']??''; if($u===''||$p==='') throw new RuntimeException('Completați utilizatorul și parola.');
   $st=pdo()->prepare('SELECT * FROM users WHERE username=?'); $st->execute([$u]); $row=$st->fetch();
   if($row && password_verify($p,$row['password'])){ login_user($row); header('Location: '.BASE_PATH.(($row['role']==='admin'||$row['role']==='master_jury')?'/admin.php':'/judge.php')); exit; }
   else $error='Utilizator sau parolă incorecte.';
 }
}catch(Throwable $e){ http_response_code(500); $error='Eroare: '.$e->getMessage(); }
?>
<!doctype html><html lang="ro"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login</title>
<link rel="stylesheet" href="<?= BASE_PATH ?>/assets/app.css">
<script>try{document.documentElement.setAttribute('data-theme', localStorage.getItem('theme')||'dark')}catch(e){}</script>
</head><body>
<div class="container">
  <div class="header"><h1 class="h1"><?= htmlspecialchars($event?:'Autentificare') ?> <?php if($logo): ?><img class="logo" src="<?= htmlspecialchars($logo) ?>"><?php endif; ?></h1><div class="themeToggle" onclick="toggleTheme()">Tema</div></div>
  <div class="card" style="max-width:460px">
    <?php if($error): ?><div class="badge no" style="margin-bottom:10px"><?php echo htmlspecialchars($error);?></div><?php endif; ?>
    <form method="post" action="<?= BASE_PATH ?>/login.php">
      <label>Utilizator<br><input name="username" required></label>
      <label>Parola<br><input name="password" type="password" required></label>
      <div class="row"><button class="btn" type="submit">Intră</button></div>
    </form>
  </div>
</div>
<script>function toggleTheme(){const th=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light'; document.documentElement.setAttribute('data-theme',th); try{localStorage.setItem('theme',th)}catch(e){}}</script>
</body></html>
