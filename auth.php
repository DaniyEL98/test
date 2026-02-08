
<?php
require_once __DIR__.'/config.php';
function current_user(){ return $_SESSION['user']??null; }
function require_login(){ if(!current_user()){ header('Location: '.BASE_PATH.'/login.php'); exit; } }
function require_role(string $r){ require_login(); $u=current_user(); if(!$u||$u['role']!==$r){ http_response_code(403); echo 'Interzis'; exit; } }
function has_role(string $r){ $u=current_user(); return $u && $u['role']===$r; }
function is_head_judge(){ $u=current_user(); return $u && !empty($u['is_head_judge']); }
function login_user(array $row){ session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$row['id'],'username'=>$row['username'],'role'=>$row['role'],'is_head_judge'=>(int)($row['is_head_judge']??0)]; }
function logout_user(){ $_SESSION=[]; if(ini_get('session.use_cookies')){ $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain']??'', $p['secure']??false,$p['httponly']??true);} session_destroy(); }
function csrf_token(){ if(empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(16)); return $_SESSION['_csrf']; }
function csrf_check(){ $t=$_POST['_csrf']??''; if(!$t||!hash_equals($_SESSION['_csrf']??'', $t)){ http_response_code(400); echo 'CSRF invalid'; exit; } }
