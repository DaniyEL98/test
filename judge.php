
<?php
require_once __DIR__.'/auth.php'; require_role('judge'); require_once __DIR__.'/helpers.php'; $b=get_branding();
?>
<!doctype html><html lang="ro"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jurat – Panel</title>
<link rel="stylesheet" href="<?= BASE_PATH ?>/assets/app.css">
<script>try{document.documentElement.setAttribute('data-theme', localStorage.getItem('theme')||'dark')}catch(e){}</script>
</head><body>
<div class="container">
  <div class="header"><h1 class="h1">Panel Jurat <?php if($b['logo_platform']): ?><img class="logo" src="<?= htmlspecialchars($b['logo_platform']) ?>"><?php endif; ?></h1><div class="nav"><a href="<?= BASE_PATH ?>/logout.php">Logout</a><span class="themeToggle" onclick="toggleTheme()">Tema</span></div></div>
  <div class="card">
    <div id="liveInfo" class="muted">Se încarcă...</div>
    <div id="scoreForm" style="margin-top:12px"></div>
  </div>
</div>
<script>
function toggleTheme(){const th=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light'; document.documentElement.setAttribute('data-theme',th); try{localStorage.setItem('theme',th)}catch(e){}}
let current={current_category_id:null,current_competitor_id:null,current_group_json:null}, category=null, criteria=[];
async function api(u){const r=await fetch('<?= BASE_PATH ?>'+u,{credentials:'same-origin'}); if(!r.ok) throw new Error(await r.text()); return r.json();}
async function apiPost(u,d){const r=await fetch('<?= BASE_PATH ?>'+u,{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify(d)}); if(!r.ok) throw new Error(await r.text()); return r.json();}
async function pollState(){ try{const st=await api('/api/get_state.php'); const changed=JSON.stringify([st.current_category_id,st.current_competitor_id,st.current_group_json])!==JSON.stringify([current.current_category_id,current.current_competitor_id,current.current_group_json]); if(changed){ current=st; await renderLive(); } }catch(e){} }
async function renderLive(){ const info=document.getElementById('liveInfo'); const form=document.getElementById('scoreForm'); form.innerHTML=''; if(!current.current_category_id){ info.textContent='Nimic LIVE.'; return; }
  const cats=await api('/api/get_categories.php'); category=cats.find(c=>+c.id===+current.current_category_id);
  if(current.current_group_json && (category.type==='skating'||category.type==='x')){
    const snap=await api('/api/group_snapshot.php?category_id='+category.id); const compList=snap.current_group;
    info.innerHTML=`<div class="row"><b>Categorie:</b> ${snap.category.name} [${snap.category.type}] — <span class="hilite">GRUP</span></div>`;
    let html='<table class="table"><thead><tr><th>#</th><th>Concurent</th>'+(category.type==='skating'?'<th>Loc</th>':'<th>X</th>')+'</tr></thead><tbody>';
    compList.forEach(co=>{ html+=`<tr data-id="${co.id}"><td>${co.entry_order}</td><td>${co.name}</td>`; if(category.type==='skating'){ html+=`<td><input class="small place" type="number" min="1" max="${compList.length}" step="1"></td>`; } else { html+=`<td><input class="xmark" type="checkbox"></td>`; } html+='</tr>'; }); html+='</tbody></table>';
    html+=`<div class="row"><button class="btn" id="groupSave">Confirmă grup</button></div>`; form.innerHTML=html;
    document.getElementById('groupSave').addEventListener('click', async ()=>{
      if(category.type==='skating'){
        const rows=[...document.querySelectorAll('tbody tr')]; const vals=new Set(); for(const tr of rows){ const plc=tr.querySelector('.place').value.trim(); if(!plc){ alert('Completează toate locurile.'); return;} if(vals.has(plc)){ alert('Locurile trebuie să fie unice.'); return;} vals.add(plc); }
        for(const tr of rows){ const id=+tr.dataset.id; const plc=tr.querySelector('.place').value.trim(); await apiPost('/api/update_score.php',{category_id:category.id,competitor_id:id,value:plc,confirmed:1}); }
      } else {
        for(const tr of [...document.querySelectorAll('tbody tr')]){ const id=+tr.dataset.id; const v=tr.querySelector('.xmark').checked?1:0; await apiPost('/api/update_score.php',{category_id:category.id,competitor_id:id,value:String(v),confirmed:1}); }
      }
      alert('Trimis.');
    });
    return;
  }
  const comps=await api('/api/get_competitors_order.php?category_id='+current.current_category_id); const comp=comps.find(c=>+c.id===+current.current_competitor_id);
  info.innerHTML=`<div class="row"><b>Categorie:</b> ${category.name} [${category.type}]</div><div class="row"><b>Concurent LIVE:</b> ${comp.entry_order} — ${comp.name}</div>`;
  if(category.type==='multi') criteria=await api('/api/get_criteria.php?category_id='+category.id); else criteria=[];
  let html=''; if(category.type==='standard'){ html+=`<div class="row"><label>Notă (0–10): <input class="small" id="val" type="number" min="0" max="10" step="0.1"></label></div>`; }
  else if(category.type==='multi'){ criteria.forEach(cr=>{ html+=`<div class="row"><label>${cr.name} (w=${cr.weight}, 0–10): <input class="small" data-criterion="${cr.id}" type="number" min="0" max="10" step="0.1"></label></div>`; }); }
  else if(category.type==='x'){ html+=`<div class="row"><label>0 / 1: <input class="small" id="val01" type="number" min="0" max="1" step="1"></label></div>`; }
  html+=`<div class="row"><button class="btn" id="saveBtn">Salvează</button> <button id="confirmBtn">Confirmă</button></div>`; form.innerHTML=html;
  document.getElementById('saveBtn').addEventListener('click',()=>submit(0)); document.getElementById('confirmBtn').addEventListener('click',()=>submit(1));
}
async function submit(confirmed){ const catId=+current.current_category_id, compId=+current.current_competitor_id; const d=await api(`/api/get_categories.php`); const cat=d.find(x=>+x.id===+catId); if(cat.type==='standard'){ const v=document.getElementById('val').value.trim(); if(!v){alert('Introduceți valoare.'); return;} await apiPost('/api/update_score.php',{category_id:catId,competitor_id:compId,value:v,confirmed:confirmed}); }
 else if(cat.type==='multi'){ for(const inp of [...document.querySelectorAll('[data-criterion]')]){ const v=inp.value.trim(); if(v!==''){ if(parseFloat(v)>10||parseFloat(v)<0){ alert('0..10'); return;} await apiPost('/api/update_score.php',{category_id:catId,competitor_id:compId,criterion_id:+inp.dataset.criterion,value:v,confirmed:confirmed}); } } }
 else if(cat.type==='x'){ const v=document.getElementById('val01').value.trim(); if(v===''){alert('Introduceți 0 sau 1.'); return;} await apiPost('/api/update_score.php',{category_id:catId,competitor_id:compId,value:v,confirmed:confirmed}); }
}
setInterval(pollState,1500); pollState();
</script>
</body></html>
