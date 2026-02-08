
<?php
require_once __DIR__.'/auth.php'; require_role('admin'); require_once __DIR__.'/db.php';
$cats=pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll(); $cid=(int)($_GET['category_id']??($cats[0]['id']??0));
if($_SERVER['REQUEST_METHOD']==='POST'){
  $cid=(int)$_POST['category_id']; $ids=$_POST['ids']??''; $arr=array_filter(array_map('intval', explode(',', $ids)));
  $ord=1; $st=pdo()->prepare('UPDATE competitors SET entry_order=? WHERE id=?'); foreach($arr as $id){ $st->execute([$ord++,$id]); }
  header('Location: manage_start_order.php?category_id='.$cid); exit;
}
$rows=[]; if($cid){ $st=pdo()->prepare('SELECT id,name,entry_order FROM competitors WHERE category_id=? ORDER BY entry_order'); $st->execute([$cid]); $rows=$st->fetchAll(); }
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Start Order</title><link rel="stylesheet" href="assets/app.css"><script>try{document.documentElement.setAttribute('data-theme', localStorage.getItem('theme')||'dark')}catch(e){}</script></head><body>
<div class="container">
  <div class="header"><h1 class="h1">Start Order</h1><div class="nav"><a href="admin.php">← Înapoi</a> <span class="themeToggle" onclick="toggleTheme()">Tema</span></div></div>
  <div class="card">
    <form method="get" action="manage_start_order.php"><label>Categorie <select name="category_id" onchange="this.form.submit()"><?php foreach($cats as $c){ echo '<option value="'.$c['id'].'"'.($cid==$c['id']?' selected':'').'>'.htmlspecialchars($c['name']).'</option>'; } ?></select></label></form>
  </div>
  <div class="card">
    <p class="muted">Trage și plasează pentru a schimba ordinea (sau folosește butoanele ↑/↓).</p>
    <ul id="list" style="list-style:none;padding:0;margin:0">
      <?php foreach($rows as $r): ?>
        <li draggable="true" data-id="<?= $r['id'] ?>" style="padding:8px;border:1px solid var(--border);margin-bottom:6px;border-radius:8px;background:var(--card)">
          <b>#<?= (int)$r['entry_order'] ?></b> — <?= htmlspecialchars($r['name']) ?>
          <span style="float:right">
            <button onclick="move(this.parentNode.parentNode,-1);return false;">↑</button>
            <button onclick="move(this.parentNode.parentNode,1);return false;">↓</button>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
    <form method="post" action="manage_start_order.php" onsubmit="return saveOrder()">
      <input type="hidden" name="category_id" value="<?= $cid ?>">
      <input type="hidden" name="ids" id="ids">
      <button class="btn">Salvează ordinea</button>
    </form>
  </div>
</div>
<script>
function toggleTheme(){const th=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light'; document.documentElement.setAttribute('data-theme',th); try{localStorage.setItem('theme',th)}catch(e){}}
const list=document.getElementById('list'); let dragEl=null;
list.addEventListener('dragstart',e=>{ dragEl=e.target; e.dataTransfer.effectAllowed='move'; });
list.addEventListener('dragover',e=>{ e.preventDefault(); const el=[...list.children].find(x=>x===e.target||x.contains(e.target)); if(!el||el===dragEl) return; const r=el.getBoundingClientRect(); const after=(e.clientY - r.top) > r.height/2; list.insertBefore(dragEl, after? el.nextSibling: el); });
function move(li,dir){ const sib= dir<0? li.previousElementSibling: li.nextElementSibling; if(!sib) return; list.insertBefore(dir<0? li: sib, dir<0? sib: li); }
function saveOrder(){ const ids=[...list.children].map(x=>x.dataset.id); document.getElementById('ids').value=ids.join(','); return true; }
</script>
</body></html>
