
<?php require_once __DIR__.'/auth.php'; require_login(); ?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Monitor Muzică</title>
<link rel="stylesheet" href="assets/app.css"></head><body>
<div class="container">
  <div class="header"><a class="link" href="monitors.php">&larr; Înapoi</a><h1 class="h1">Monitor Muzică</h1><button class="themeToggle" onclick="toggleTheme()">Tema</button></div>
  <div class="card" id="out">Se încarcă…</div>
</div>
<script src="assets/app.js"></script>
<script>
async function load(){
  const r = await fetch('api/stage_now_next.php'); const d = await r.json();
  const wrap=document.getElementById('out');
  if(!d || !d.type){ wrap.innerHTML='Standby'; return; }
  function item(x){
    const m = x.music_path?`<a class="link" href="${x.music_path}" target="_blank">muzică</a>`:'<span class="muted">(fără fișier)</span>';
    return `<div><b>${x.start_number?('#'+x.start_number+' '):''}${x.name}</b> ${m}</div>`;
  }
  if((d.type==='x'||d.type==='skating') && d.current_group){
    wrap.innerHTML = `<div><div class="hilite">${d.category?.name||''}</div><h3>ACUM</h3>${d.current_group.map(item).join('')}<hr><h3>URMEAZĂ</h3>${(d.next_group||[]).map(item).join('')||'<span class=muted>—</span>'}</div>`;
  } else if(d.current){
    wrap.innerHTML = `<div><div class="hilite">${d.category?.name||''}</div>${item(d.current)}<hr><div class="muted">Următor: ${(d.next?.name)||'—'}</div></div>`;
  } else {
    wrap.textContent='Standby';
  }
}
setInterval(load, 1500); load();
</script>
</body></html>
