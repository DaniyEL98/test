
<?php
require_once __DIR__.'/auth.php'; require_role('admin');
require_once __DIR__.'/db.php';
$cats = pdo()->query('SELECT id,name FROM categories ORDER BY category_order')->fetchAll();
$cid = (int)($_GET['category_id'] ?? ($cats[0]['id'] ?? 0));
?>
<!doctype html><html lang="ro"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Heats</title>
<link rel="stylesheet" href="assets/app.css">
<style>
.col{border:1px solid var(--border);border-radius:8px;padding:10px;min-height:200px}
.list{list-style:none;padding:0;margin:0}
.list li{padding:6px 8px;margin:4px 0;border:1px solid var(--border);border-radius:6px;background:#0b1220;cursor:grab}
html[data-theme="light"] .list li{background:#fff}
.panel{display:flex;gap:16px;flex-wrap:wrap}
.smallbtn{padding:4px 8px}
</style>
</head><body>
<div class="container">
  <div class="header">
    <a class="link" href="admin.php">&larr; Înapoi</a>
    <h1 class="h1">Heats</h1>
    <button class="themeToggle" onclick="toggleTheme()">Tema</button>
  </div>
  <div class="card">
    <label>Categorie:
      <select id="catSel" class="small" onchange="location.href='manage_heats.php?category_id='+this.value">
        <?php foreach($cats as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $cid===(int)$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <div class="row">
      <input id="newHeatName" placeholder="Nume heat" class="small">
      <button class="btn" onclick="addHeat()">Adaugă heat</button>
    </div>

    <div class="panel">
      <div class="col" style="flex:1 1 280px">
        <h3>Concurenți (categorie)</h3>
        <select id="pool" multiple size="14" style="width:100%"></select>
        <div class="row">
          <button class="smallbtn" onclick="moveSelectedTo(0)">» În Heat 1</button>
          <button class="smallbtn" onclick="moveSelectedTo(1)">» În Heat 2</button>
          <button class="smallbtn" onclick="moveSelectedTo(2)">» În Heat 3</button>
        </div>
      </div>
      <div id="heatsWrap" class="col" style="flex:2 1 520px">
        <h3>Heats</h3>
        <div id="heats"></div>
      </div>
    </div>
  </div>
</div>
<script src="assets/app.js"></script>
<script>
const cid = <?= json_encode($cid) ?>;
let heats=[]; let pool=[];
async function api(url,method='GET',body=null){
  const opt = {method, headers:{}}; if(body){ opt.headers['Content-Type']='application/json'; opt.body=JSON.stringify(body); }
  const r = await fetch(url,opt); if(!r.ok) throw new Error('API'); return r.json().catch(()=>({ok:true}));
}
async function load(){
  const [h, c] = await Promise.all([
    api('api/heats.php?category_id='+cid),
    api('api/get_competitors_order.php?category_id='+cid)
  ]);
  heats = h.heats||[]; pool=c||[]; render();
}
function render(){
  // pool
  const sel=document.getElementById('pool'); sel.innerHTML='';
  pool.forEach(r=>{ const o=document.createElement('option'); o.value=r.id; o.textContent=`${r.entry_order}. ${r.name}`; sel.appendChild(o); });
  // heats
  const wrap=document.getElementById('heats'); wrap.innerHTML='';
  heats.forEach((h,idx)=>{
    const card=document.createElement('div'); card.className='card'; card.innerHTML=`<div class="flex"><b>${h.name}</b>
      <button class="smallbtn" onclick="promptAdd(${h.id})">+ adaugă după ID</button></div>
      <ol class="list" id="hl-${h.id}"></ol>`;
    wrap.appendChild(card);
    const ol=card.querySelector('ol');
    (h.members||[]).forEach(m=>{
      const li=document.createElement('li'); li.draggable=true; li.dataset.cid=m.id; li.dataset.hid=h.id;
      li.innerHTML = `${m.entry_order}. ${m.name} `+
        `<button class="smallbtn" onclick="removeMember(${h.id},${m.id})">Șterge</button>`+
        `<button class="smallbtn" onclick="moveUp(${h.id},${m.id})">↑</button>`+
        `<button class="smallbtn" onclick="moveDown(${h.id},${m.id})">↓</button>`;
      attachDrag(li); ol.appendChild(li);
    });
    attachDrop(ol,h.id);
  });
}
function selection(sel){ return Array.from(sel.selectedOptions).map(o=>parseInt(o.value,10)); }
async function moveSelectedTo(heatIndex){
  if(!heats[heatIndex]){ alert('Nu există atâtea heats. Creează-le mai întâi.'); return; }
  const ids = selection(document.getElementById('pool')); if(!ids.length) return;
  for(const id of ids){ await api('api/heats.php?category_id='+cid+'&op=add_member','POST',{heat_id:heats[heatIndex].id, competitor_id:id}); }
  load();
}
async function addHeat(){ const name=document.getElementById('newHeatName').value.trim(); if(!name) return; await api('api/heats.php?category_id='+cid+'&op=add','POST',{name}); document.getElementById('newHeatName').value=''; load(); }
async function promptAdd(hid){ const id=prompt('ID concurent:'); if(!id) return; await api('api/heats.php?category_id='+cid+'&op=add_member','POST',{heat_id:hid, competitor_id:parseInt(id,10)}); load(); }
async function removeMember(hid,cid2){ await api('api/heats.php?category_id='+cid+'&op=remove_member','POST',{heat_id:hid, competitor_id:cid2}); load(); }
async function moveUp(hid,cid2){ reorderRelative(hid,cid2,-1); }
async function moveDown(hid,cid2){ reorderRelative(hid,cid2,1); }
async function reorderRelative(hid,cid2,delta){
  const h = heats.find(x=>x.id===hid); if(!h) return; const arr=h.members.map(m=>m.id);
  const i=arr.indexOf(cid2); if(i<0) return; const j=i+delta; if(j<0||j>=arr.length) return; const tmp=arr[i]; arr[i]=arr[j]; arr[j]=tmp; await api('api/heats.php?op=reorder_member','POST',{heat_id:hid, order:arr}); load();
}
function attachDrag(li){
  li.addEventListener('dragstart',e=>{ e.dataTransfer.setData('text/plain', JSON.stringify({hid:parseInt(li.dataset.hid,10), cid:parseInt(li.dataset.cid,10)})); });
}
function attachDrop(ol,hid){
  ol.addEventListener('dragover',e=>{ e.preventDefault(); });
  ol.addEventListener('drop', async e=>{ e.preventDefault(); const data=JSON.parse(e.dataTransfer.getData('text/plain')||'{}'); if(!data.cid) return; if(data.hid!==hid){ await api('api/heats.php?category_id='+cid+'&op=add_member','POST',{heat_id:hid, competitor_id:data.cid}); }
    // then reorder according to drop position
    const order = Array.from(ol.querySelectorAll('li')).map(x=>parseInt(x.dataset.cid,10)); await api('api/heats.php?op=reorder_member','POST',{heat_id:hid, order}); load();
  });
}
load();
</script>
</body></html>
