<?php
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/_nav.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$route_match = match_route('/tanar/{kod}', $uri);
$selected_kod = $route_match ? (trim(urldecode($route_match['kod'])) ?: null) : null;
?>
<!DOCTYPE html>
<html lang="hu">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="shortcut icon" href="/favicon.ico">
<title>Ticky – <?= $selected_kod ? htmlspecialchars($selected_kod) : 'Tanár kereső' ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  html{scroll-behavior:smooth;}
  body{font-family:'DM Sans',sans-serif;background-color:#060f1e;min-height:100vh;overscroll-behavior:none;transition:background-image .5s ease;
    background-image:radial-gradient(ellipse 70% 55% at 15% 10%,rgba(26,74,138,.55) 0%,transparent 60%),radial-gradient(ellipse 50% 45% at 85% 85%,rgba(200,151,42,.18) 0%,transparent 55%);}
  body.tant{background-image:radial-gradient(ellipse 70% 55% at 15% 10%,rgba(200,16,46,.35) 0%,transparent 60%),radial-gradient(ellipse 50% 45% at 85% 85%,rgba(200,151,42,.15) 0%,transparent 55%);}
  body.szabad{background-image:radial-gradient(ellipse 70% 55% at 15% 10%,rgba(26,138,74,.35) 0%,transparent 60%),radial-gradient(ellipse 50% 45% at 85% 85%,rgba(26,74,138,.20) 0%,transparent 55%);}
  body::before{content:'';position:fixed;inset:0;pointer-events:none;z-index:0;background-image:linear-gradient(rgba(255,255,255,.02) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.02) 1px,transparent 1px);background-size:40px 40px;}
  a{text-decoration:none;}
  .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);border:1px solid rgba(255,255,255,.10);}
  .pulse{animation:pd 2s infinite;}
  @keyframes pd{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(.7)}}
  .slide-up{animation:su .5s cubic-bezier(.22,1,.36,1) both;}
  @keyframes su{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
  .skel{background:linear-gradient(90deg,rgba(255,255,255,.06) 25%,rgba(255,255,255,.10) 50%,rgba(255,255,255,.06) 75%);background-size:200% 100%;animation:sk 1.4s infinite;border-radius:8px;}
  @keyframes sk{0%{background-position:200% 0}100%{background-position:-200% 0}}
  @keyframes spin{to{transform:rotate(360deg)}}
  .spinning{animation:spin .6s linear;}
  .custom-select{width:100%;padding:12px 40px 12px 16px;border-radius:10px;border:1.5px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:white;font-family:'DM Sans',sans-serif;font-size:15px;appearance:none;cursor:pointer;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='rgba(255,255,255,.4)' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 14px center;transition:border-color .2s;}
  .custom-select:focus{outline:none;border-color:rgba(200,151,42,.5);}
  .custom-select option{background:#0b2e59;color:white;}
  .custom-select optgroup{background:#071b3a;color:rgba(255,255,255,.5);font-size:11px;font-weight:700;letter-spacing:.07em;}
  .ora-row{transition:background .15s;border-radius:10px;}
  .ora-row.aktiv{background:rgba(200,16,46,.12);border-left:3px solid #e8334a;border-radius:0 10px 10px 0;}
  .ora-row.mult{opacity:.38;}
  .aktiv-card{animation:cardIn .35s cubic-bezier(.22,1,.36,1) both;}
  @keyframes cardIn{from{opacity:0;transform:scale(.97) translateY(8px)}to{opacity:1;transform:none}}
  .lista-in{animation:listaIn .3s cubic-bezier(.22,1,.36,1) both;}
  @keyframes listaIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
  .csoport-badge{display:inline-flex;align-items:center;gap:4px;padding:1px 6px;border-radius:6px;font-size:9px;font-weight:700;background:rgba(200,151,42,.15);border:1px solid rgba(200,151,42,.3);color:#f0c76b;letter-spacing:.04em;white-space:nowrap;}
  .dur-badge{display:inline-flex;align-items:center;padding:1px 7px;border-radius:6px;font-size:9px;font-weight:700;letter-spacing:.04em;background:rgba(96,165,250,.16);border:1px solid rgba(96,165,250,.3);color:#93c5fd;white-space:nowrap;}
  /* Lyukas óra: két órája között szabad – fehérrel, szaggatott kerettel (mint az osztálynál) */
  .ora-row.lyukas{background:rgba(255,255,255,.04);border:1px dashed rgba(255,255,255,.28);}
  .ora-row.lyukas.most{border-left:3px solid #fff;}
  .lyukas-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:700;letter-spacing:.03em;white-space:nowrap;background:rgba(255,255,255,.10);border:1px dashed rgba(255,255,255,.6);color:#fff;}
  /* Nézetváltó (Mai nap / Hét) */
  .view-toggle{display:inline-flex;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:9999px;padding:3px;gap:2px;}
  .view-tab{font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:rgba(255,255,255,.45);padding:5px 11px;border:none;background:transparent;border-radius:9999px;cursor:pointer;transition:background .15s,color .15s;font-family:'DM Sans',sans-serif;}
  .view-tab:hover{color:rgba(255,255,255,.75);}
  .view-tab.active{background:rgba(200,151,42,.18);color:#f0c76b;}
  .view-tab:focus-visible{outline:2px solid rgba(240,199,107,.7);outline-offset:1px;}
  /* Heti nézet – teljes szélességű, napok egymás mellett */
  .het-panel-head{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;padding:0 6px 14px;flex-wrap:wrap;}
  .het-grid{display:grid;gap:14px;grid-template-columns:repeat(5,minmax(0,1fr));align-items:start;}
  @media(max-width:1280px){.het-grid{grid-template-columns:repeat(3,minmax(0,1fr));}}
  @media(max-width:860px){.het-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
  @media(max-width:560px){.het-grid{grid-template-columns:1fr;}}
  .het-nap{display:flex;flex-direction:column;border:1px solid rgba(255,255,255,.09);border-radius:16px;background:rgba(255,255,255,.035);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);overflow:hidden;}
  .het-nap.ma{border-color:rgba(200,151,42,.4);background:rgba(200,151,42,.06);box-shadow:0 10px 30px rgba(6,15,30,.3);}
  .het-nap-fej{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 14px;border-bottom:1px solid rgba(255,255,255,.07);}
  .het-nap-nev{font-family:'Playfair Display',serif;font-size:16px;font-weight:700;color:rgba(255,255,255,.88);letter-spacing:.02em;}
  .het-nap.ma .het-nap-nev{color:#f0c76b;}
  .het-nap-szam{font-size:10px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:rgba(255,255,255,.3);white-space:nowrap;}
  .het-orak{display:flex;flex-direction:column;padding:6px 8px 10px;gap:1px;}
  .het-empty{padding:18px 12px;font-size:12px;color:rgba(255,255,255,.3);text-align:center;}
  .helyettesites-link{display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-size:12px;color:rgba(240,199,107,.8);}
  .helyettesites-link:hover{color:#f0c76b;}
  .szoveg-gomb{margin-top:10px;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;color:#f0c76b;border:1px solid rgba(200,151,42,.35);background:rgba(200,151,42,.10);cursor:pointer;}
  /* Floating sidebar + mobile bar */
  .mobile-bottom-bar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:150;background:rgba(6,15,30,.95);backdrop-filter:blur(20px);border-top:1px solid rgba(255,255,255,.08);padding:6px 0 max(6px,env(safe-area-inset-bottom));flex-direction:row;justify-content:space-around;align-items:center;}
  .mbb-item{display:flex;flex-direction:column;align-items:center;gap:3px;padding:4px 12px;text-decoration:none;color:rgba(255,255,255,.5);font-size:10px;font-weight:500;}
  .mbb-icon{font-size:19px;line-height:1;}
  .mbb-item.active{color:rgba(200,151,42,.9);}
  @media(max-width:640px){
    .mobile-bottom-bar{display:flex!important;}
    body{padding-bottom:68px;}
    .card-inner{padding:20px 16px!important;}
  }
</style>
</head>
<body>

<?php ticky_nav('tanar', $selected_kod ?: 'Tanár kereső'); ?>

<div class="mobile-bottom-bar">
  <a href="/" class="mbb-item"><span class="mbb-icon">🏠</span>Főoldal</a>
  <a href="/termek" class="mbb-item"><span class="mbb-icon">🏫</span>Termek</a>
  <a href="/tanar" class="mbb-item active"><span class="mbb-icon">👩‍🏫</span>Tanár</a>
  <a href="/osztaly" class="mbb-item"><span class="mbb-icon">🎒</span>Osztály</a>
  <a href="/qr" class="mbb-item"><span class="mbb-icon">🖨️</span>QR</a>
</div>

<div class="relative z-10 flex flex-col items-center px-4 pt-6 sm:pt-8 pb-16">
<div class="w-full max-w-sm slide-up">
  <div class="glass rounded-2xl overflow-hidden">

    <!-- Ticky brand -->
    <div class="px-5 pt-4 pb-0 flex items-center justify-between">
      <a href="/" style="font-family:'Playfair Display',serif;color:rgba(255,255,255,.35);font-size:15px;font-weight:700;display:flex;align-items:center;gap:6px;"
         onmouseover="this.style.color='rgba(200,151,42,.8)'" onmouseout="this.style.color='rgba(255,255,255,.35)'">
        <span style="width:6px;height:6px;border-radius:50%;background:#c8972a;box-shadow:0 0 6px #c8972a;display:inline-block;animation:pd 2s infinite;"></span>
        Ticky
      </a>
      <span class="text-xs" style="color:rgba(255,255,255,.28);">Tanár kereső</span>
    </div>

    <!-- Fejléc + select -->
    <div class="px-5 sm:px-6 pt-4 pb-5 card-inner" style="border-bottom:1px solid rgba(255,255,255,.08);">
      <div class="flex items-center justify-between gap-3 mb-3">
        <p class="text-xs font-semibold tracking-widest uppercase" style="color:rgba(255,255,255,.3);">Válassz tanárt</p>
        <div id="status-pill" class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold flex-shrink-0"
             style="background:rgba(255,255,255,.08);color:rgba(255,255,255,.4);">
          <span class="w-1.5 h-1.5 rounded-full pulse flex-shrink-0" id="sd" style="background:rgba(255,255,255,.3);display:inline-block;"></span>
          <span id="st">–</span>
        </div>
      </div>
      <select id="sel" class="custom-select" onchange="onSelect()" aria-label="Tanár kiválasztása">
        <option value="">— Válassz tanárt —</option>
      </select>
      <a href="/helyettesites" class="helyettesites-link">🔁 Helyettesítés: ki lyukas az adott órában? →</a>
    </div>

    <!-- Aktuális blokk -->
    <div class="px-5 sm:px-6 py-5" id="aktblock" style="border-bottom:1px solid rgba(255,255,255,.08);">
      <div class="text-center py-3">
        <span style="font-size:36px;" class="block mb-2">👆</span>
        <p class="text-sm" style="color:rgba(255,255,255,.4);">Válassz tanárt a legördülő menüből</p>
      </div>
    </div>

    <!-- Mai napirend / Heti nézet -->
    <div class="px-5 sm:px-6 py-5">
      <div class="flex items-center justify-between gap-3 mb-3">
        <p id="lista-cim" class="text-xs font-semibold tracking-widest uppercase" style="color:rgba(255,255,255,.28);">Mai napirend</p>
        <div class="view-toggle" role="tablist" aria-label="Nézet választó">
          <button id="tab-nap" type="button" role="tab" aria-selected="true" class="view-tab active" onclick="setView('nap')">Mai nap</button>
          <button id="tab-het" type="button" role="tab" aria-selected="false" class="view-tab" onclick="setView('het')">Hét</button>
        </div>
      </div>
      <div id="napiblock">
        <p class="text-sm" style="color:rgba(255,255,255,.3);">Nincs kiválasztva tanár</p>
      </div>
    </div>

    <!-- Footer -->
    <div id="card-footer" class="px-5 sm:px-6 py-3 flex items-center justify-between" style="border-top:1px solid rgba(255,255,255,.08);">
      <span class="text-xs" style="color:rgba(255,255,255,.35);" id="ido">–</span>
      <button onclick="refresh()" style="display:flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;font-size:12px;color:rgba(255,255,255,.4);border:1px solid rgba(255,255,255,.10);background:transparent;cursor:pointer;">
        <svg id="ri" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
        Frissít
      </button>
    </div>
  </div>
</div>

<!-- TELJES SZÉLESSÉGŰ HETI NÉZET -->
<div id="het-panel" class="w-full sidebar-hely" style="display:none;max-width:1500px;margin:18px auto 0;">
  <div class="het-panel-head">
    <div>
      <p class="text-xs font-semibold tracking-widest uppercase" style="color:rgba(255,255,255,.3);">Heti órarend</p>
      <h2 id="het-tanar" style="font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:white;line-height:1.1;">–</h2>
    </div>
    <span id="het-frissit" class="text-xs" style="color:rgba(255,255,255,.35);"></span>
  </div>
  <div id="het-grid" class="het-grid"></div>
</div>
</div>

<?php render_time_sync_bootstrap(); ?>
<script>
const REFRESH = 60000
const NAP_NEVEK = ['', 'Hétfő', 'Kedd', 'Szerda', 'Csütörtök', 'Péntek']
let curKod = null
let curView = 'nap'  // 'nap' | 'het'

function escHtml(s){ return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;') }

function updateTime(){ document.getElementById('ido').textContent = window.TickyTime ? window.TickyTime.formatHM() : new Date().toLocaleTimeString('hu-HU',{hour:'2-digit',minute:'2-digit'}) }

function getUrlKod(){
  const p = location.pathname.split('/').filter(Boolean)
  if(p[0]==='tanar' && p[1]) return decodeURIComponent(p[1]).trim()
  return null
}
function getUrlView(){ return new URLSearchParams(location.search).get('nezet') === 'het' ? 'het' : 'nap' }
function updateUrl(){
  const path = curKod ? '/tanar/' + encodeURIComponent(curKod) : '/tanar'
  history.replaceState(null, '', path + (curView === 'het' ? '?nezet=het' : ''))
}

// ── Tanárlista betöltése ─────────────────────────────
async function loadTanarok(){
  try{
    const d = await fetch('/api/tanarok').then(r=>r.json())
    const sel = document.getElementById('sel')
    ;(d.tanarok||[]).forEach(t=>{
      const o = document.createElement('option')
      o.value = t.rovid_nev
      o.textContent = t.nev ? `${t.rovid_nev} – ${t.nev}` : t.rovid_nev
      sel.appendChild(o)
    })
    // Kis-/nagybetűtől függetlenül (a SZiÁ kód nagybetűsítve nem egyezne)
    const url = getUrlKod()
    const opt = url ? Array.from(sel.options).find(o=>o.value && o.value.toLowerCase()===url.toLowerCase()) : null
    if(opt){ sel.value = opt.value; curKod = opt.value; document.title = 'Ticky – ' + curKod }
  }catch(e){}
  showView(getUrlView())
}

function onSelect(){
  const v = document.getElementById('sel').value
  curKod = v || null
  updateUrl()
  if(!curKod){ reset(); return }
  document.title = 'Ticky – ' + curKod
  loadCurrent()
}

function loadCurrent(){ return curView === 'het' ? loadHet() : loadData() }

function reset(){
  document.getElementById('aktblock').innerHTML=`<div class="text-center py-3"><span style="font-size:36px;" class="block mb-2">👆</span><p class="text-sm" style="color:rgba(255,255,255,.4);">Válassz tanárt a legördülő menüből</p></div>`
  document.getElementById('napiblock').innerHTML=`<p class="text-sm" style="color:rgba(255,255,255,.3);">Nincs kiválasztva tanár</p>`
  document.getElementById('het-tanar').textContent = '–'
  document.getElementById('het-grid').innerHTML = `<div class="het-empty" style="grid-column:1/-1;">Válassz tanárt a fenti menüből a heti órarendhez.</div>`
  setAllapot('idle')
}

function setAllapot(a){
  const pill=document.getElementById('status-pill'),dot=document.getElementById('sd'),txt=document.getElementById('st')
  if(a==='tant'){
    document.body.className='tant'
    pill.style.cssText='display:flex;align-items:center;gap:6px;padding:5px 11px;border-radius:99px;font-size:10px;font-weight:600;background:rgba(200,16,46,.25);color:#ff6b82;border:1px solid rgba(200,16,46,.4);flex-shrink:0;'
    dot.style.background='#ff6b82'; txt.textContent='TANÍT'
  }else if(a==='szabad'){
    document.body.className='szabad'
    pill.style.cssText='display:flex;align-items:center;gap:6px;padding:5px 11px;border-radius:99px;font-size:10px;font-weight:600;background:rgba(26,138,74,.25);color:#4ade80;border:1px solid rgba(26,138,74,.4);flex-shrink:0;'
    dot.style.background='#4ade80'; txt.textContent='SZABAD'
  }else{
    document.body.className=''
    pill.style.cssText='display:flex;align-items:center;gap:6px;padding:5px 11px;border-radius:99px;font-size:10px;font-weight:600;background:rgba(255,255,255,.08);color:rgba(255,255,255,.4);flex-shrink:0;'
    dot.style.background='rgba(255,255,255,.3)'; txt.textContent='–'
  }
}

function toMin(t){ const[h,m]=String(t||'').split(':').map(Number); return h*60+m }
function nowMin(){ return window.TickyTime ? window.TickyTime.nowMinutes() : (new Date().getHours()*60+new Date().getMinutes()) }
function isAktiv(k,v){ const c=nowMin(); return c>=toMin(k)&&c<=toMin(v) }
function isMult(v){ return nowMin()>toMin(v) }
function calcPct(k,v){ const c=nowMin(); return Math.min(100,Math.max(0,Math.round(((c-toMin(k))/(toMin(v)-toMin(k)))*100))) }

// Hány tanórát fog át egy (összevont) blokk, és a sorszám felirata ("1–2").
function oraSzam(o){ return Math.max(1, parseInt(o.ora_szam || 1, 10)) }
function sorszamLabel(o, fallback){
  const tol = o.ora_sorszam || fallback
  return (oraSzam(o) > 1 && o.ora_sorszam_ig) ? `${tol}–${o.ora_sorszam_ig}` : `${tol}`
}
function durBadgeHtml(o){ return oraSzam(o) > 1 ? `<span class="dur-badge">${oraSzam(o)} óra</span>` : '' }

// Az órák és a lyukas órák egy listában, kezdési idő szerint.
// A lyukas órákat a szerver számolja (ugyanaz a függvény, mint a helyettesítésnél).
function sorokLyukassal(orak, lyukas, oraHtml, lyukasHtml){
  const elemek = orak.map((o,i)=>({kezdes:String(o.kezdes||''), html:oraHtml(o,i)}))
    .concat((lyukas||[]).map(l=>({kezdes:String(l.kezdes||''), html:lyukasHtml(l)})))
  return elemek.sort((a,b)=>a.kezdes.localeCompare(b.kezdes)).map(e=>e.html).join('')
}

function uzenetHtml(ikon, szoveg, extra=''){
  return `<div class="aktiv-card text-center py-4"><span style="font-size:28px;" class="block mb-2">${ikon}</span><p class="text-sm" style="color:rgba(255,255,255,.4);">${escHtml(szoveg)}</p>${extra}</div>`
}

async function loadData(){
  if(!curKod) return
  const aktEl = document.getElementById('aktblock'), listaEl = document.getElementById('napiblock')
  aktEl.innerHTML=`<div class="flex flex-col gap-2 py-1"><div class="skel h-3 w-2/5"></div><div class="skel h-6 w-3/5"></div><div class="skel h-3 w-full mt-1"></div></div>`

  try{
    const d = await fetch(`/api/tanar/${encodeURIComponent(curKod)}/orarend`).then(r=>r.json())

    if(d.error){
      aktEl.innerHTML = uzenetHtml('⚠️', d.error)
      listaEl.innerHTML = ''
      setAllapot('idle'); return
    }

    // Szünet kezelés
    if(d.szunet){
      aktEl.innerHTML=`
        <div class="aktiv-card text-center py-4">
          <div style="font-size:40px;margin-bottom:10px;">🌙</div>
          <p style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:#f0c76b;margin-bottom:4px;">${escHtml(d.szunet)}</p>
          <p class="text-sm" style="color:rgba(255,255,255,.45);">Szünet idején nincs tanítás</p>
        </div>`
      listaEl.innerHTML=''
      setAllapot('idle'); return
    }

    // Hétvége: a heti órarend ilyenkor is megnézhető
    if(d.uzenet && !d.orak?.length){
      aktEl.innerHTML = uzenetHtml('🌙', d.uzenet, `<button type="button" class="szoveg-gomb" onclick="setView('het')">Heti órarend →</button>`)
      listaEl.innerHTML=''
      setAllapot('idle'); return
    }

    const orak   = d.orak||[]
    const lyukas = d.lyukas||[]
    const akt  = orak.find(o=>isAktiv(o.kezdes,o.vegzes))
    const kov  = orak.find(o=>!isMult(o.vegzes)&&!isAktiv(o.kezdes,o.vegzes))
    const most = akt ? null : (lyukas.find(l=>isAktiv(l.kezdes,l.vegzes)) || null)

    setAllapot(akt?'tant':orak.length>0?'szabad':'idle')
    renderAkt(akt, kov, most)
    renderLista(orak, lyukas)

    if(d.tanar_nev){
      const opt = Array.from(document.getElementById('sel').options).find(o=>o.value===curKod)
      if(opt && !opt.textContent.includes('–')) opt.textContent = `${curKod} – ${d.tanar_nev}`
    }
  }catch(e){
    aktEl.innerHTML = uzenetHtml('⚠️', 'Betöltési hiba')
    setAllapot('idle')
  }
  updateTime()
}

function progressHtml(a){
  const p = calcPct(a.kezdes,a.vegzes)
  return `<div>
    <div style="height:5px;border-radius:3px;overflow:hidden;background:rgba(255,255,255,.08);">
      <div style="height:100%;width:${p}%;background:linear-gradient(90deg,#e8334a,#ff6b82);transition:width .6s;"></div>
    </div>
    <div class="flex justify-between mt-1" style="font-size:11px;color:rgba(255,255,255,.35);">
      <span>${escHtml(a.kezdes)}</span><span style="color:#ff6b82;font-weight:600;">${escHtml(a.vegzes)}-ig</span><span>${escHtml(a.vegzes)}</span>
    </div>
  </div>`
}

// a: most tartó óra, k: következő óra, ly: most tartó lyukas óra (vagy null)
function renderAkt(a, k, ly){
  const el = document.getElementById('aktblock')
  if(a){
    if(a.is_csoport){
      const csoportRows = a.csoportok.map((c,i)=>`
        <div class="flex items-center justify-between gap-2 py-1.5 px-3 rounded-lg" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.07);">
          <div style="display:flex;align-items:center;gap:8px;min-width:0;flex-wrap:wrap;">
            <span class="csoport-badge" style="font-size:10px;padding:2px 8px;">${i+1}. csoport</span>
            <span class="text-sm font-medium" style="color:rgba(255,255,255,.82);">${escHtml(c.osztaly)}</span>
            <span class="text-xs" style="color:rgba(255,255,255,.38);">${escHtml(c.terem)}. terem</span>
          </div>
          <span class="text-xs" style="color:rgba(255,255,255,.42);">${escHtml(c.tantargy || a.tantargy)}</span>
        </div>`).join('')

      el.innerHTML=`<div class="aktiv-card flex flex-col gap-3">
        <div class="flex items-center justify-between gap-3">
          <div>
            <p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.3);">Most tanítja</p>
            <p style="font-family:'Playfair Display',serif;font-size:24px;font-weight:700;color:white;line-height:1.1;">${escHtml(a.tantargy)}</p>
          </div>
          <span class="csoport-badge" style="font-size:11px;padding:4px 10px;border-radius:999px;">Csoportbontás</span>
        </div>
        <div class="flex flex-col gap-2">${csoportRows}</div>
        ${progressHtml(a)}
      </div>`
      return
    }

    el.innerHTML=`<div class="aktiv-card flex flex-col gap-3">
      <div>
        <p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.3);">Most itt van</p>
        <p style="font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:white;line-height:1.1;">${escHtml(a.terem)}. terem</p>
      </div>
      <div class="grid grid-cols-2 gap-2">
        <div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.3);">Osztály</p><p style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:white;">${escHtml(a.osztaly)}</p></div>
        <div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.3);">Tantárgy</p><p style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:white;">${escHtml(a.tantargy)}</p></div>
      </div>
      ${progressHtml(a)}
    </div>`
    return
  }

  const kovHtml = k
    ? `<p style="font-size:12px;margin-top:2px;color:rgba(255,255,255,.4);">Következő: <strong style="color:rgba(255,255,255,.7);">${escHtml(k.is_csoport ? `${k.tantargy} · ${k.osztaly} · ${k.terem}. terem` : `${k.terem}. terem`)}</strong> · ${escHtml(k.kezdes)}–${escHtml(k.vegzes)}</p>`
    : ''

  if(ly){
    el.innerHTML=`<div class="aktiv-card flex items-center gap-3 py-1">
      <span style="font-size:26px;">⏸️</span>
      <div>
        <p style="font-weight:600;color:#fff;">Lyukas óra <span style="font-size:13px;font-weight:500;color:rgba(255,255,255,.7);">· ${escHtml(ly.ora_sorszam)}. óra, ${escHtml(ly.kezdes)}–${escHtml(ly.vegzes)}</span></p>
        ${kovHtml}
      </div>
    </div>`
  }else if(k){
    el.innerHTML=`<div class="aktiv-card flex items-center gap-3 py-1">
      <span style="font-size:26px;">☕</span>
      <div>
        <p style="font-weight:600;color:rgba(255,255,255,.8);">Jelenleg szabad</p>
        ${kovHtml}
      </div>
    </div>`
  }else{
    el.innerHTML=`<div class="aktiv-card flex items-center gap-3 py-1">
      <span style="font-size:26px;">✅</span>
      <div><p style="font-weight:600;color:#4ade80;">Szabad</p><p style="font-size:12px;margin-top:2px;color:rgba(255,255,255,.4);">Ma már nincs több óra</p></div>
    </div>`
  }
}

// Egy óra sora (a napi listában és a heti rácsban is). maiNap: csak ma jelöljük a tartó/elmúlt órát.
function oraSorHtml(o, i, maiNap){
  const ak = maiNap && isAktiv(o.kezdes,o.vegzes), mu = maiNap && isMult(o.vegzes)
  const fo = mu ? 'rgba(255,255,255,.3)' : 'rgba(255,255,255,.8)'
  let body = ''
  if(o.is_csoport){
    const csRows = o.csoportok.map((c,ci)=>`
      <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <span class="csoport-badge">${ci+1}.</span>
        <span style="font-size:12px;font-weight:500;color:${mu?'rgba(255,255,255,.3)':'rgba(255,255,255,.78)'};">${escHtml(c.osztaly)}</span>
        <span style="font-size:11px;color:rgba(255,255,255,.35);">${escHtml(c.terem)}. terem · ${escHtml(c.tantargy || o.tantargy)}</span>
      </div>`).join('')
    body = `
      <div style="display:flex;align-items:baseline;gap:6px;flex-wrap:wrap;margin-bottom:2px;">
        <span style="font-size:13px;font-weight:500;color:${fo};">${escHtml(o.tantargy)}</span>
        <span class="csoport-badge">csoport</span>
        ${durBadgeHtml(o)}
      </div>
      <div style="display:flex;flex-direction:column;gap:2px;">${csRows}</div>
      <p style="font-size:11px;color:rgba(255,255,255,.28);">${escHtml(o.kezdes)} – ${escHtml(o.vegzes)}</p>`
  } else {
    body = `
      <div style="display:flex;align-items:baseline;gap:6px;flex-wrap:wrap;">
        <span style="font-size:13px;font-weight:500;color:${fo};">${escHtml(o.terem)}. terem</span>
        <span style="font-size:11px;color:rgba(255,255,255,.35);">${escHtml(o.osztaly)} · ${escHtml(o.tantargy)}</span>
        ${durBadgeHtml(o)}
      </div>
      <p style="font-size:11px;color:rgba(255,255,255,.28);">${escHtml(o.kezdes)} – ${escHtml(o.vegzes)}</p>`
  }
  const multi = oraSzam(o) > 1
  return `<div class="ora-row${ak?' aktiv':mu?' mult':''}" style="display:flex;align-items:flex-start;gap:10px;padding:9px 8px;margin:0 -4px;">
    <span style="font-family:'Playfair Display',serif;font-weight:700;font-size:${multi?'13px':'16px'};color:${mu?'rgba(255,255,255,.2)':'rgba(255,255,255,.8)'};min-width:20px;text-align:right;flex-shrink:0;white-space:nowrap;">${escHtml(sorszamLabel(o, i+1))}</span>
    <div style="flex:1;min-width:0;">${body}</div>
    ${ak?`<span style="width:7px;height:7px;border-radius:50%;background:#ff6b82;display:inline-block;animation:pd 2s infinite;flex-shrink:0;"></span>`:''}
  </div>`
}

function lyukasSorHtml(l, maiNap){
  const most = maiNap && isAktiv(l.kezdes,l.vegzes), mu = maiNap && isMult(l.vegzes)
  return `<div class="ora-row lyukas${most?' most':mu?' mult':''}" style="display:flex;align-items:center;gap:10px;padding:8px 8px;margin:2px -4px;">
    <span style="font-family:'Playfair Display',serif;font-weight:700;font-size:16px;color:#fff;min-width:20px;text-align:right;flex-shrink:0;">${escHtml(l.ora_sorszam)}</span>
    <div style="flex:1;min-width:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      <span class="lyukas-badge">Lyukas óra</span>
      <span style="font-size:11px;color:rgba(255,255,255,.7);">${escHtml(l.kezdes)} – ${escHtml(l.vegzes)}</span>
    </div>
  </div>`
}

function renderLista(orak, lyukas){
  const el = document.getElementById('napiblock')
  if(!orak.length){ el.innerHTML=`<p class="text-sm" style="color:rgba(255,255,255,.35);">Nincs mai óra</p>`; return }
  el.innerHTML = '<div class="lista-in">' + sorokLyukassal(orak, lyukas, (o,i)=>oraSorHtml(o,i,true), l=>lyukasSorHtml(l,true)) + '</div>'
}

// ── Nézetváltás ─────────────────────────────────────
// A gomb az URL-be is beírja a nézetet (?nezet=het), így a heti nézet linkelhető.
function setView(v){
  if(showView(v)) updateUrl()
}

function showView(v){
  if(v !== 'nap' && v !== 'het') return false
  curView = v
  const het = v === 'het'
  for(const [id, aktiv] of [['tab-nap', !het], ['tab-het', het]]){
    const tab = document.getElementById(id)
    tab.classList.toggle('active', aktiv)
    tab.setAttribute('aria-selected', aktiv ? 'true' : 'false')
  }
  document.getElementById('lista-cim').textContent = het ? 'Heti órarend' : 'Mai napirend'
  // Heti nézetben a keskeny kártyából csak a választó és a váltó marad;
  // a teljes szélességű napi rács veszi át a helyet (mint az osztálynál).
  document.getElementById('aktblock').style.display = het ? 'none' : ''
  document.getElementById('card-footer').style.display = het ? 'none' : ''
  document.getElementById('napiblock').style.display = het ? 'none' : ''
  document.getElementById('het-panel').style.display = het ? 'block' : 'none'

  if(curKod) loadCurrent()
  else reset()
  return true
}

// ── Heti nézet ──────────────────────────────────────
async function loadHet(){
  if(!curKod) return
  const grid = document.getElementById('het-grid')
  const cim = document.getElementById('het-tanar')
  const opt = Array.from(document.getElementById('sel').options).find(o=>o.value===curKod)
  cim.textContent = opt ? opt.textContent : curKod
  grid.innerHTML = [1,2,3,4,5].map(()=>`
    <div class="het-nap"><div class="het-nap-fej"><span class="skel h-4 w-16"></span></div>
    <div class="het-orak"><div class="skel h-10 w-full" style="margin:6px 0"></div><div class="skel h-10 w-full" style="margin:6px 0"></div></div></div>`).join('')
  try{
    const r = await fetch(`/api/tanar/${encodeURIComponent(curKod)}/het`)
    const d = await r.json()
    if(!r.ok || d.error){
      grid.innerHTML = `<div class="het-empty" style="grid-column:1/-1;">${escHtml(d.error || 'Heti betöltési hiba')}</div>`
    }else if(d.szunet){
      grid.innerHTML = `<div class="het-empty" style="grid-column:1/-1;">🌙 ${escHtml(d.szunet)} – szünet idején nincs tanítás</div>`
    }else{
      if(d.tanar_nev) cim.textContent = `${curKod} – ${d.tanar_nev}`
      renderHet(d.het || [])
    }
  }catch(e){
    grid.innerHTML = `<div class="het-empty" style="grid-column:1/-1;">Heti betöltési hiba</div>`
  }
  const f = document.getElementById('het-frissit')
  if(f) f.textContent = (window.TickyTime ? window.TickyTime.formatHM() + ' • ' : '') + 'frissítve'
}

function renderHet(het){
  const grid = document.getElementById('het-grid')
  if(!het.length){
    grid.innerHTML = `<div class="het-empty" style="grid-column:1/-1;">Nincs heti adat</div>`
    return
  }
  // Hétvégén egyik nap sem "ma".
  const hetNapja = window.TickyTime ? window.TickyTime.weekdayIndex() : new Date().getDay()
  const ma = hetNapja >= 1 && hetNapja <= 5 ? hetNapja : 0

  grid.innerHTML = het.map(nap=>{
    const maiNap = nap.nap === ma
    const orak = nap.orak || [], lyukas = nap.lyukas || []
    const oraDb = orak.reduce((s,o)=>s + oraSzam(o), 0)
    const szamlalo = `${oraDb} óra` + (lyukas.length ? ` · ${lyukas.length} lyukas` : '')
    const orakHtml = orak.length
      ? sorokLyukassal(orak, lyukas, (o,i)=>oraSorHtml(o,i,maiNap), l=>lyukasSorHtml(l,maiNap))
      : `<div class="het-empty">Nincs óra</div>`
    return `
      <section class="het-nap${maiNap?' ma':''} lista-in">
        <header class="het-nap-fej">
          <span class="het-nap-nev">${escHtml(NAP_NEVEK[nap.nap] || (nap.nap + '.'))}${maiNap?' • Ma':''}</span>
          <span class="het-nap-szam">${escHtml(szamlalo)}</span>
        </header>
        <div class="het-orak">${orakHtml}</div>
      </section>`
  }).join('')
}

function refresh(){ const ic=document.getElementById('ri'); ic.classList.add('spinning'); loadCurrent().finally(()=>setTimeout(()=>ic.classList.remove('spinning'),600)) }

updateTime()
setInterval(updateTime, 60000)
loadTanarok()
setInterval(()=>{ if(curKod) loadCurrent() }, REFRESH)
</script>
</body>
</html>
