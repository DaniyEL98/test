
<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php';
$cats = pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll();
?>
<!doctype html>
<html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Control LIVE</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><a class="link" href="admin.php">&larr; Setări</a><h1 class="h1">Control LIVE</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <div class="card">
    <label>Categorie:
      <select id="cat">
        <option value="">—</option>
        <?php foreach($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <label>Concurent:
      <select id="comp"></select>
    </label>
    <button class="btn" id="btnPrev">&larr; Anterior</button>
    <button class="btn" id="btnSet">Set LIVE</button>
    <button class="btn" id="btnNext">Următor &rarr;</button>
  </div>
  <div class="grid grid-2">
    <div class="card">
      <h3>Status jurați</h3>
      <div id="jud"></div>
    </div>
    <div class="card">
      <h3>Note LIVE</h3>
      <div id="notes">Alege categorie și concurent.</div>
    </div>
  </div>
</div>
<script src="assets/app.js"></script>
<script>
var lastCat=null, lastComp=null, compList=[];
var cat=document.getElementById('cat'), comp=document.getElementById('comp');
function esc(s){return (s||'').toString().replace(/&/g,'&amp;').replace(/</g,'&lt;');}
function loadComps(cid){
  if(!cid){ comp.innerHTML=''; return; }
  fetch('api/get_competitors_order.php?category_id='+cid).then(r=>r.json()).then(function(rows){
    compList=rows||[]; comp.innerHTML='';
    rows.forEach(function(r){ var o=document.createElement('option'); o.value=r.id; o.textContent=r.entry_order+'. '+(r.start_number?('#'+r.start_number+' '):'')+r.name; comp.appendChild(o); });
  });
}
function selectIndex(idx){ if(!compList.length) return; if(idx<0) idx=0; if(idx>=compList.length) idx=compList.length-1; comp.selectedIndex=idx; lastComp=parseInt(comp.value||'0',10); refresh(); }
function setLive(){ if(!lastCat||!lastComp) return; fetch('api/set_current.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({category_id:lastCat,competitor_id:lastComp})}).then(function(){ refresh(); }); }
function refresh(){ if(!lastCat||!lastComp) return; Promise.all([
  fetch('api/judges_status.php?category_id='+lastCat+'&competitor_id='+lastComp).then(r=>r.json()),
  fetch('api/get_live_scores.php?category_id='+lastCat+'&competitor_id='+lastComp).then(r=>r.json())
]).then(function(res){ var A=res[0], B=res[1];
  var jhtml='<div class="flex">'; A.forEach(function(x){ jhtml+='<span class="badge '+(x.confirmed?'ok':'no')+'">'+esc(x.judge)+'</span> '; }); jhtml+='</div>'; document.getElementById('jud').innerHTML=jhtml;
  var j=B.judges||[], rows=B.rows||{}, crit=B.criteria||[]; var html='';
  if((B.category&&B.category.type)==='multi' && crit.length){
    html+='<table class="table"><thead><tr><th>Jurat</th>';
    crit.forEach(function(c){ html+='<th>'+esc(c.name)+'</th>'; }); html+='<th>Total</th></tr></thead><tbody>';
    j.forEach(function(jg){ var sum=0; html+='<tr><td>'+esc(jg.username)+'</td>'; crit.forEach(function(c){ var cell=(rows[jg.id]||{})[c.id]; var v=cell?cell.value:'-'; html+='<td>'+esc(v)+'</td>'; if(cell&&cell.confirmed&& !isNaN(parseFloat(cell.value))) sum+=parseFloat(cell.value)*(parseFloat(c.weight)||1); }); html+='<td>'+(sum?sum.toFixed(2):'-')+'</td></tr>'; });
    html+='</tbody></table>';
  } else {
    html+='<table class="table"><thead><tr><th>Jurat</th><th>Valoare</th><th>Confirmat</th></tr></thead><tbody>';
    j.forEach(function(jg){ var cell=(rows[jg.id]||{})[0]; html+='<tr><td>'+esc(jg.username)+'</td><td>'+(cell?esc(cell.value):'-')+'</td><td>'+(cell&&cell.confirmed?'✔':'')+'</td></tr>'; }); html+='</tbody></table>';
  }
  html+='<hr><div>Lock: '+(B.locked?'<span class="badge ok">LOCKED</span>':'<span class="badge no">OPEN</span>')+'</div>';
  document.getElementById('notes').innerHTML=html;
}); }
cat.addEventListener('change', function(e){ lastCat=parseInt(e.target.value||'0',10); loadComps(lastCat); setTimeout(function(){ if(comp.options.length){ comp.selectedIndex=0; lastComp=parseInt(comp.value||'0',10); refresh(); } }, 400); });
comp.addEventListener('change', function(e){ lastComp=parseInt(e.target.value||'0',10); refresh(); });
document.getElementById('btnSet').addEventListener('click', function(){ setLive(); });
document.getElementById('btnPrev').addEventListener('click', function(){ selectIndex((comp.selectedIndex||0)-1); setLive(); });
document.getElementById('btnNext').addEventListener('click', function(){ selectIndex((comp.selectedIndex||0)+1); setLive(); });
</script>
</body></html>
