<!doctype html>
<html lang="ro">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Overlay – Lower Third</title>
  <link rel="stylesheet" href="assets/app.css">
  <style>
    body{background:transparent}
    .lt{position:fixed;left:0;right:0;bottom:0;display:flex;justify-content:flex-start}
    .lt .box{margin:0 16px 16px 16px;padding:10px 16px;border-radius:10px;background:rgba(0,0,0,.70);color:#fff}
    .style-2 .box{background:linear-gradient(180deg, rgba(0,0,0,.85), rgba(0,0,0,.65))}
    .title{font-weight:800;font-size:22px}
    .sub{opacity:.9;font-size:16px}
  </style>
</head>
<body>
<div id="lt" class="lt"><div class="box"><div class="title">Loading…</div><div class="sub">—</div></div></div>
<script src="assets/app.js"></script>
<script>
const style = (new URLSearchParams(location.search)).get('style')||'1';
if(style==='2') document.getElementById('lt').classList.add('style-2');
async function poll(){
  try{
    const r = await fetch('api/overlay_now.php');
    const d = await r.json();
    const box = document.querySelector('#lt .box');
    if(!d || !d.type){ box.innerHTML='<div class="title">Standby</div><div class="sub">—</div>'; return; }
    if((d.type==='x'||d.type==='skating') && d.current_group){
      const names = d.current_group.map(x=>x.name).join(' • ');
      box.innerHTML = `<div class="title">${(d.category&&d.category.name)||''}</div><div class="sub">${names}</div>`;
    } else if(d.current){
      box.innerHTML = `<div class="title">${(d.current.name||'')}</div><div class="sub">${(d.category&&d.category.name)||''}</div>`;
    } else {
      box.innerHTML = `<div class="title">${(d.category&&d.category.name)||''}</div><div class="sub">—</div>`;
    }
  }catch(e){/* ignore */}
}
setInterval(poll, 1500); poll();
</script>
</body>
</html>