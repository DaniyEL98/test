<?php
// reset_admin_password.php
require_once __DIR__ . '/db.php';

try {
  $pdo = pdo();

  // 1) dacă nu există, creăm admin-ul
  $stmt = $pdo->prepare("SELECT id FROM users WHERE username='admin'");
  $stmt->execute();
  if (!$stmt->fetch()) {
    $hash = password_hash('demo123', PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (username,password,role) VALUES ('admin', ?, 'admin')");
    $ins->execute([$hash]);
    echo "Creat admin / demo123\n";
  } else {
    // 2) dacă există, resetăm parola
    $hash = password_hash('demo123', PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE users SET password=? WHERE username='admin'");
    $upd->execute([$hash]);
    echo "Resetat parola admin / demo123\n";
  }

  // De control, listăm utilizatorii
  foreach ($pdo->query("SELECT id, username, role FROM users ORDER BY id") as $r) {
    echo "{$r['id']}  {$r['username']}  {$r['role']}\n";
  }
} catch (Exception $e) {
  http_response_code(500);
  echo "Eroare: ".$e->getMessage();
}