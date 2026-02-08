
<?php
require_once __DIR__.'/db.php'; require_once __DIR__.'/config.php';
if(($_POST['_csrf']??'')!==($_SESSION['reg_csrf']??'')){ http_response_code(400); echo 'CSRF'; exit; }
$name=trim($_POST['name']??''); $club=trim($_POST['club']??''); $email=trim($_POST['email']??''); $phone=trim($_POST['phone']??''); $cat=(int)($_POST['category_id']??0); $notes=trim($_POST['notes']??'');
if($name===''||$cat<=0||empty($_POST['gdpr'])){ echo 'Date invalide'; exit; }
$musicPath=null; if(!empty($_FILES['music']['name'])){ $ext=strtolower(pathinfo($_FILES['music']['name'],PATHINFO_EXTENSION)); if(!in_array($ext,['mp3','wav'])){ echo 'Fișier invalid'; exit; } $fn='uploads/music/'.uniqid('m_',true).'.'.$ext; @mkdir('uploads/music',0777,true); if(!move_uploaded_file($_FILES['music']['tmp_name'],$fn)){ echo 'Upload eșuat'; exit; } $musicPath=$fn; }
$st=pdo()->prepare('INSERT INTO registrations(name,club,email,phone,category_id,notes,status,created_at) VALUES (?,?,?,?,?,? ,"pending", NOW())');
$st->execute([$name,$club,$email,$phone,$cat,$notes]);
$regId=pdo()->lastInsertId(); if($musicPath){ pdo()->prepare('UPDATE registrations SET notes=CONCAT(IFNULL(notes,''),"
MUSIC:",?) WHERE id=?')->execute([$musicPath,$regId]); }
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Înscriere trimisă</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container"><div class="header"><h1 class="h1">Înscriere trimisă</h1></div><div class="card">Vă mulțumim! Înscrierea a fost înregistrată. Veți fi contactat(ă) după validare.</div></div>
</body></html>
