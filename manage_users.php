
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
$msg=''; if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check(); $a=$_POST['action']??''; try{
  if($a==='create'){ $u=trim($_POST['username']??''); $p=$_POST['password']??''; $r=$_POST['role']??'judge'; $h=(int)($_POST['is_head_judge']??0); if($u===''||$p==='') throw new RuntimeException('Username/parola'); $pw=password_hash($p,PASSWORD_DEFAULT); pdo()->prepare('INSERT INTO users(username,password,role,is_head_judge) VALUES (?,?,?,?)')->execute([$u,$pw,$r,$h]); $msg='Creat.'; }
  if($a==='update'){ $id=(int)$_POST['id']; $r=$_POST['role']??'judge'; $h=(int)($_POST['is_head_judge']??0); $p=$_POST['password']??''; if($p!==''){ $pw=password_hash($p,PASSWORD_DEFAULT); pdo()->prepare('UPDATE users SET role=?, is_head_judge=?, password=? WHERE id=?')->execute([$r,$h,$pw,$id]); } else { pdo()->prepare('UPDATE users SET role=?, is_head_judge=? WHERE id=?')->execute([$r,$h,$id]); } $msg='Actualizat.'; }
  if($a==='delete'){ $id=(int)$_POST['id']; pdo()->prepare('DELETE FROM users WHERE id=?')->execute([$id]); $msg='Șters.'; }
}catch(Throwable $e){ $msg='Eroare: '.$e->getMessage(); } }
$users=pdo()->query('SELECT id,username,role,is_head_judge FROM users ORDER BY id')->fetchAll();
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Utilizatori</title><link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container"><div class="header"><h1 class="h1">Utilizatori</h1><div class="nav"><a href="admin.php">← Înapoi</a></div></div>
<?php if($msg): ?><div class="badge" style="margin-bottom:10px"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<div class="grid grid-2">
  <div class="card">
    <h2>Adaugă</h2>
    <form method="post"><input type="hidden" name="_csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="create">
      <label>User <input name="username" required></label>
      <label>Parolă <input name="password" type="password" required></label>
      <label>Rol <select name="role"><option value="judge">judge</option><option value="master_jury">master_jury</option><option value="admin">admin</option></select></label>
      <label><input type="checkbox" name="is_head_judge" value="1"> Head Judge</label>
      <button class="btn">Adaugă</button>
    </form>
  </div>
  <div class="card">
    <h2>Lista</h2>
    <table class="table"><thead><tr><th>#</th><th>User</th><th>Rol</th><th>Head</th><th>Act</th></tr></thead><tbody>
      <?php foreach($users as $u): ?>
        <tr><td><?= $u['id'] ?></td><td><?= htmlspecialchars($u['username']) ?></td><td><?= htmlspecialchars($u['role']) ?></td><td><?= $u['is_head_judge']?'DA':'NU' ?></td>
          <td>
            <form method="post" class="flex"><input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <select name="role"><option value="judge" <?= $u['role']==='judge'?'selected':'' ?>>judge</option><option value="master_jury" <?= $u['role']==='master_jury'?'selected':'' ?>>master_jury</option><option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>admin</option></select>
              <label><input type="checkbox" name="is_head_judge" value="1" <?= $u['is_head_judge']?'checked':'' ?>> Head</label>
              <input type="password" name="password" placeholder="parolă nouă (opțional)">
              <button class="btn">Salvează</button>
            </form>
            <form method="post" onsubmit="return confirm('Ștergi?')"><input type="hidden" name="_csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button>Șterge</button></form>
          </td></tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
</div>
</body></html>
