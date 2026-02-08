
# v6.1 Hotfix

This hotfix addresses:
1) Live Control – competitors not showing on category change (added listener + initial load).
2) Heats – cannot create groups (added `api/heats.php` for add+list).
3) Start Order – new page `manage_start_order.php` (drag&drop reorder `entry_order`).
4) Theme toggle – added across new pages; recommend adding `<span class="themeToggle" onclick="toggleTheme()">Tema</span>` + `toggleTheme()` script to all `manage_*` pages.
5) Registrations 404 – added `manage_registrations.php`.
6) Categories – show/hide Group Size only for types that require groups (JS snippet below).
7) Start Numbers print – new layout options (1, 2 or 4 per page) and strong page-break CSS.

## Patches you can apply manually

### A) manage_categories.php – show Group Size only for types that need groups
Add this inline script at the bottom of the page:
```html
<script>
(function(){
  function needsGroup(t){ return t==='x' || t==='skating'; }
  document.querySelectorAll('form').forEach(function(f){
    const sel=f.querySelector('select[name="type"]'); if(!sel) return;
    const grp=f.querySelector('input[name="group_size"]').closest('label');
    function upd(){ grp.style.display = needsGroup(sel.value)? 'inline-block':'none'; }
    sel.addEventListener('change', upd); upd();
  });
})();
</script>
```

### B) Add Theme Toggle
Ensure your pages include:
```html
<span class="themeToggle" onclick="toggleTheme()">Tema</span>
<script>function toggleTheme(){const th=document.documentElement.getAttribute('data-theme')==='light'?'dark':'light'; document.documentElement.setAttribute('data-theme',th); try{localStorage.setItem('theme',th)}catch(e){}}</script>
```

### C) Navigation – add Start Order
Add a link to `manage_start_order.php` in your Admin nav.
```
<a href="manage_start_order.php">Start Order</a>
```

