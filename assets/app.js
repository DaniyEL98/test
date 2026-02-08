
(function(){
  const KEY='dj_theme';
  function apply(t){ document.documentElement.setAttribute('data-theme', t); }
  window.toggleTheme=function(){ const cur=localStorage.getItem(KEY)||'dark'; const next=(cur==='dark')?'light':'dark'; localStorage.setItem(KEY,next); apply(next); };
  apply(localStorage.getItem(KEY)||'dark');
})();
