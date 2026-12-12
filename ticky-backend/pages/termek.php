<!DOCTYPE html>
<html lang="hu">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ticky – Termek</title>
<link rel="icon" href="/favicon.ico" type="image/x-icon">
<link rel="icon" href="/favicon.png" type="image/png" sizes="64x64">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root{
    --gold:#c8972a; --gold-l:#f0c76b;
    --green:#4ade80; --red:#ff6b82; --red-deep:#e8334a;
    --dim:rgba(255,255,255,.55); --faint:rgba(255,255,255,.3);
    --border:rgba(255,255,255,.10); --border-strong:rgba(255,255,255,.20);
  }
  *{box-sizing:border-box;}
  body { font-family:'DM Sans',sans-serif; background-color:#060f1e; margin:0; background-image: radial-gradient(ellipse 70% 55% at 15% 10%, rgba(26,74,138,.55) 0%, transparent 60%), radial-gradient(ellipse 50% 45% at 85% 85%, rgba(200,151,42,.18) 0%, transparent 55%); min-height:100vh; color:#fff; }
  body::before { content:''; position:fixed; inset:0; pointer-events:none; z-index:0; background-image: linear-gradient(rgba(255,255,255,.02) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.02) 1px, transparent 1px); background-size:40px 40px; }
  .top-line { position:fixed; top:0; left:0; right:0; height:1px; background:linear-gradient(90deg,transparent,rgba(200,151,42,.5),transparent); z-index:200; }
  a { text-decoration:none; }
  svg{display:block;}

  a:focus-visible, button:focus-visible, [tabindex]:focus-visible, input:focus-visible { outline:2px solid rgba(200,151,42,.6); outline-offset:2px; border-radius:8px; }
  @media (prefers-reduced-motion: reduce){ *{animation:none!important; transition:none!important;} }

  .glass { background:rgba(255,255,255,.05); backdrop-filter:blur(24px); -webkit-backdrop-filter:blur(24px); border:1px solid var(--border); position:relative; }
  .glass::before{content:'';position:absolute;inset:0 0 auto 0;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.14),transparent);pointer-events:none;border-radius:inherit;}
  .pulse { animation:pulseDot 2s infinite; }
  @keyframes pulseDot { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.7)} }
  .card-in { animation:cardIn .4s cubic-bezier(.22,1,.36,1) both; }
  @keyframes cardIn { from{opacity:0;transform:translateY(14px) scale(.98)} to{opacity:1;transform:none} }
  .skeleton { background:linear-gradient(90deg,rgba(255,255,255,.06) 25%,rgba(255,255,255,.10) 50%,rgba(255,255,255,.06) 75%); background-size:200% 100%; animation:shimmer 1.4s infinite; border-radius:8px; }
  @keyframes shimmer { 0%{background-position:200% 0} 100%{background-position:-200% 0} }
  @keyframes spin { to{transform:rotate(360deg)} }
  .spinning { animation:spin .6s linear; }
  .room-card { transition:transform .15s ease, border-color .15s ease; cursor:pointer; }
  .room-card:hover { transform:translateY(-2px); border-color:var(--border-strong) !important; }
  .filter-btn { transition:all .15s ease; border:1px solid rgba(255,255,255,.12); background:rgba(255,255,255,.05); color:var(--dim); border-radius:10px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer; display:flex; align-items:center; gap:8px; width:auto; margin-top:0; font-family:'DM Sans',sans-serif; }
  .filter-btn:hover { background:rgba(255,255,255,.09); color:white; }
  .filter-btn .ct{font-family:'Playfair Display',serif;font-weight:700;font-size:14px;}
  .filter-btn.active { background:rgba(255,255,255,.12); color:white; border-color:rgba(255,255,255,.25); }
  .filter-btn.active-szabad { background:rgba(26,138,74,.2); color:var(--green); border-color:rgba(26,138,74,.4); }
  .filter-btn.active-foglalt { background:rgba(200,16,46,.2); color:var(--red); border-color:rgba(200,16,46,.4); }
  .filter-btn.active-tipus { background:rgba(200,151,42,.16); color:var(--gold-l); border-color:rgba(200,151,42,.4); }
  .tipus-sor { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-top:10px; }
  .tipus-sor .cim { font-size:11px; font-weight:600; letter-spacing:.08em; text-transform:uppercase; color:var(--faint); margin-right:2px; }
  .tipus-tag { display:inline-flex; align-items:center; gap:4px; margin-top:6px; padding:1px 7px; border-radius:6px; font-size:10px; font-weight:700; letter-spacing:.04em; white-space:nowrap; }
  .tipus-tag.informatika { background:rgba(96,165,250,.14); border:1px solid rgba(96,165,250,.35); color:#93c5fd; }
  .tipus-tag.muhely { background:rgba(200,151,42,.14); border:1px solid rgba(200,151,42,.35); color:var(--gold-l); }
  input[type=search] { background:rgba(255,255,255,.06); border:1.5px solid rgba(255,255,255,.10); color:white; border-radius:10px; padding:8px 16px 8px 36px; font-size:13px; width:100%; transition:border-color .2s; font-family:'DM Sans',sans-serif; }
  input[type=search]::placeholder { color:rgba(255,255,255,.3); }
  input[type=search]:focus { outline:none; border-color:rgba(200,151,42,.4); }
  input[type=search]::-webkit-search-cancel-button { display:none; }
  .nav-btn{display:flex;align-items:center;gap:6px;padding:8px 13px;border-radius:9px;font-size:12px;color:var(--dim);border:1px solid var(--border);background:rgba(255,255,255,.03);cursor:pointer;font-family:'DM Sans',sans-serif;transition:background .15s,color .15s;width:auto;margin-top:0;}
  .nav-btn:hover{background:rgba(255,255,255,.08);color:#fff;}
  .nav-btn svg{width:13px;height:13px;}
  .mono{font-family:'DM Mono',monospace;}
  @keyframes modalIn { from{opacity:0;transform:translateY(24px) scale(.97)} to{opacity:1;transform:none} }
</style>
</head>
<body>
<div class="top-line"></div>

<!-- Navbar -->
<nav style="background:rgba(6,15,30,.7);backdrop-filter:blur(20px);border-bottom:1px solid rgba(255,255,255,.07);" class="sticky top-0 z-50 px-5 h-16 flex items-center justify-between">
  <div class="flex items-center gap-3">
    <a href="/" style="font-family:'Playfair Display',serif;color:white;font-size:18px;font-weight:700;" class="flex items-center gap-2">
      <span class="w-2 h-2 rounded-full pulse flex-shrink-0" style="background:#c8972a;box-shadow:0 0 8px #c8972a;display:inline-block;"></span>
      Ticky
    </a>
    <span style="color:rgba(255,255,255,.2);">·</span>
    <span class="text-sm" style="color:rgba(255,255,255,.45);">Összes terem</span>
  </div>
  <button onclick="refresh()" class="nav-btn">
    <svg id="refresh-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
    <span class="mono" id="footer-ido">–</span>
  </button>
</nav>

<!-- Szünet banner (közös szerver-oldali helper: név + visszaszámlálás) -->
<?php if (function_exists('render_szunet_banner')) render_szunet_banner(); ?>

<!-- Filter bar -->
<div class="relative z-10 max-w-5xl mx-auto px-4 pt-5 pb-3">
  <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
    <div class="flex items-center gap-2 flex-wrap">
      <button class="filter-btn active" id="btn-mind" onclick="setFilter('mind')">
        Összes <span id="cnt-mind" class="ct">–</span>
      </button>
      <button class="filter-btn" id="btn-szabad" onclick="setFilter('szabad')">
        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:#4ade80;display:inline-block;"></span>
        Szabad <span id="cnt-szabad" class="ct">–</span>
      </button>
      <button class="filter-btn" id="btn-foglalt" onclick="setFilter('foglalt')">
        <span class="w-2 h-2 rounded-full flex-shrink-0" style="background:#ff6b82;display:inline-block;"></span>
        Foglalt <span id="cnt-foglalt" class="ct">–</span>
      </button>
    </div>
    <div class="relative w-full sm:w-48">
      <svg class="absolute left-3 top-1/2 -translate-y-1/2" style="color:rgba(255,255,255,.3);" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="search" id="search-input" placeholder="Terem…" oninput="filterRooms()">
    </div>
  </div>
  <div class="tipus-sor" role="group" aria-label="Teremtípus">
    <span class="cim">Típus</span>
    <button class="filter-btn active-tipus" id="tipus-mind" onclick="setTipus('mind')" aria-pressed="true">Mind</button>
    <button class="filter-btn" id="tipus-informatika" onclick="setTipus('informatika')" aria-pressed="false">
      💻 Infós termek <span id="cnt-informatika" class="ct">–</span>
    </button>
    <button class="filter-btn" id="tipus-muhely" onclick="setTipus('muhely')" aria-pressed="false">
      🔧 Műhelyek <span id="cnt-muhely" class="ct">–</span>
    </button>
  </div>
</div>

<!-- Grid -->
<main class="relative z-10 max-w-5xl mx-auto px-4 pb-16">
  <div id="skeleton-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
    <div class="skeleton h-32 rounded-2xl"></div><div class="skeleton h-32 rounded-2xl"></div>
    <div class="skeleton h-32 rounded-2xl"></div><div class="skeleton h-32 rounded-2xl"></div>
    <div class="skeleton h-32 rounded-2xl"></div><div class="skeleton h-32 rounded-2xl"></div>
    <div class="skeleton h-32 rounded-2xl"></div><div class="skeleton h-32 rounded-2xl"></div>
  </div>
  <div id="rooms-grid" class="hidden grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3"></div>
  <div id="empty-state" class="hidden text-center py-20">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="width:44px;height:44px;margin:0 auto 12px;color:rgba(255,255,255,.4);"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
    <p class="font-semibold" style="color:rgba(255,255,255,.7);">Nincs találat</p>
  </div>
</main>

<!-- Modal -->
<div id="modal-overlay" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4" style="background:rgba(6,15,30,.7);backdrop-filter:blur(8px);" onclick="handleOverlayClick(event)">
  <div id="modal-box" class="glass w-full max-w-sm rounded-2xl overflow-hidden" style="animation:modalIn .3s cubic-bezier(.22,1,.36,1);">
    <div id="modal-content"></div>
  </div>
</div>

<script>
let allRooms=[], curFilter='mind', curSearch=''
// Teremtípus-szűrő (a szerver adja: informatika | muhely | egyeb); ?tipus= a könyvjelzőhöz.
const TIPUSOK=['mind','informatika','muhely']
const TIPUS_CIMKE={informatika:'Infó', muhely:'Műhely'}
let curTipus=(()=>{ const t=new URLSearchParams(location.search).get('tipus'); return TIPUSOK.includes(t)?t:'mind' })()
function escHtml(s){ return String(s??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;') }
function tipusSzerint(rooms){ return curTipus==='mind' ? rooms : rooms.filter(r=>r.tipus===curTipus) }

const IC_CHECK='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:34px;height:34px;margin:0 auto 8px;display:block;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>'
const IC_ALERT='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:36px;height:36px;margin:0 auto 12px;display:block;"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4M12 17h.01"/></svg>'

async function fetchRooms() {
  try {
    const d=await fetch('/api/termek?allapot=1').then(r=>r.json())
    if(d.error){showError(d.error);return}
    const szunetBanner=document.getElementById('szunet-banner')
    if(d.szunet&&szunetBanner){
      szunetBanner.classList.remove('hidden')
      szunetBanner.querySelector('span').textContent=d.szunet+' – jelenleg szünet van, nincs tanítás.'
    } else if(szunetBanner){ szunetBanner.classList.add('hidden') }
    allRooms=(d.termek||[]).map(r=>({
      ...r,
      allapot: r.allapot ?? 'szabad',
      aktualis: r.aktualis ?? null,
    }))
    updateCounts(); renderGrid()
    document.getElementById('footer-ido').textContent=new Date().toLocaleTimeString('hu-HU',{hour:'2-digit',minute:'2-digit'})
  } catch(e){showError('Nem sikerült csatlakozni')}
}

function updateCounts() {
  const rooms=tipusSzerint(allRooms)
  const sz=rooms.filter(r=>r.allapot==='szabad').length
  const fo=rooms.filter(r=>r.allapot==='foglalt').length
  document.getElementById('cnt-mind').textContent=rooms.length
  document.getElementById('cnt-szabad').textContent=sz
  document.getElementById('cnt-foglalt').textContent=fo
  document.getElementById('cnt-informatika').textContent=allRooms.filter(r=>r.tipus==='informatika').length
  document.getElementById('cnt-muhely').textContent=allRooms.filter(r=>r.tipus==='muhely').length
}

function setTipus(t) {
  if(!TIPUSOK.includes(t)) return
  curTipus=t
  TIPUSOK.forEach(k=>{
    const b=document.getElementById('tipus-'+k)
    b.className='filter-btn'+(k===t?' active-tipus':'')
    b.setAttribute('aria-pressed', k===t?'true':'false')
  })
  const url=new URL(location.href)
  if(t==='mind') url.searchParams.delete('tipus'); else url.searchParams.set('tipus', t)
  history.replaceState(null,'',url.pathname+url.search)
  updateCounts(); renderGrid()
}

function setFilter(f) {
  curFilter=f
  ;['mind','szabad','foglalt'].forEach(k=>{
    const b=document.getElementById('btn-'+k)
    b.className='filter-btn'+(k===f?(f==='szabad'?' active-szabad':f==='foglalt'?' active-foglalt':' active'):'')
  })
  renderGrid()
}

function filterRooms() {
  curSearch=(document.getElementById('search-input').value||'').toLowerCase()
  renderGrid()
}

function calcPct(k,v){const n=new Date();const[kh,km]=k.split(':').map(Number);const[vh,vm]=v.split(':').map(Number);const c=n.getHours()*60+n.getMinutes();return Math.min(100,Math.max(0,Math.round(((c-kh*60-km)/((vh*60+vm)-(kh*60+km)))*100)))}

function renderGrid() {
  const grid=document.getElementById('rooms-grid'), empty=document.getElementById('empty-state')
  document.getElementById('skeleton-grid').classList.add('hidden')
  let rooms=tipusSzerint(allRooms)
  if(curFilter!=='mind') rooms=rooms.filter(r=>r.allapot===curFilter)
  if(curSearch) rooms=rooms.filter(r=>r.terem_szam.toLowerCase().includes(curSearch))
  if(!rooms.length){grid.classList.add('hidden');empty.classList.remove('hidden');return}
  empty.classList.add('hidden'); grid.classList.remove('hidden')
  grid.innerHTML=rooms.map((r,i)=>{
    const sz=r.allapot==='szabad'
    let body=''
    if(sz){
      body=`<p class="text-xs mt-2" style="color:rgba(255,255,255,.3);">Nincs óra</p>`
    } else {
      const a=r.aktualis, pct=calcPct(a.kezdes,a.vegzes)
      body=`<p class="text-xs font-medium mt-2 truncate" style="color:rgba(255,255,255,.7);">${escHtml(a.tanar)} · ${escHtml(a.osztaly)}</p><p class="text-xs truncate mono" style="color:rgba(255,255,255,.35);">${escHtml(a.tantargy)} · ${escHtml(a.kezdes)}–${escHtml(a.vegzes)}</p><div class="mt-2 h-1 rounded-full overflow-hidden" style="background:rgba(255,255,255,.1);"><div class="h-full rounded-full" style="width:${pct}%;background:linear-gradient(90deg,#e8334a,#ff6b82);"></div></div>`
    }
    const pillBg=sz?'rgba(26,138,74,.2)':'rgba(200,16,46,.2)'
    const pillColor=sz?'#4ade80':'#ff6b82'
    const dotBg=sz?'#4ade80':'#ff6b82'
    const pillTxt=sz?'SZABAD':'FOGLALT'
    const tag=TIPUS_CIMKE[r.tipus] ? `<span class="tipus-tag ${r.tipus}">${TIPUS_CIMKE[r.tipus]}</span>` : ''
    return `<div class="room-card glass card-in rounded-2xl p-4" style="animation-delay:${i*25}ms;" data-terem="${escHtml(r.terem_szam)}" onclick="openModal(this.dataset.terem)" tabindex="0">
      <div class="flex items-start justify-between gap-1">
        <div>
          <p class="text-xs font-semibold tracking-widest uppercase" style="color:rgba(255,255,255,.3);">Terem</p>
          <h2 style="font-family:'Playfair Display',serif;font-size:26px;font-weight:700;color:white;line-height:1.1;">${escHtml(r.terem_szam)}</h2>
          ${tag}
        </div>
        <div class="flex items-center gap-1 px-2 py-1 rounded-full flex-shrink-0" style="background:${pillBg};border:1px solid ${pillColor}33;font-size:9px;font-weight:700;color:${pillColor};letter-spacing:.05em;">
          <span class="w-1.5 h-1.5 rounded-full pulse flex-shrink-0" style="background:${dotBg};display:inline-block;"></span>
          ${pillTxt}
        </div>
      </div>
      ${body}
    </div>`
  }).join('')
}

async function openModal(szam) {
  const overlay=document.getElementById('modal-overlay'), content=document.getElementById('modal-content')
  overlay.classList.remove('hidden')
  content.innerHTML=`<div class="px-6 py-6"><div class="flex justify-between items-center mb-4"><div><p class="text-xs font-semibold tracking-widest uppercase" style="color:rgba(255,255,255,.3);">Terem</p><h2 style="font-family:'Playfair Display',serif;font-size:40px;font-weight:700;color:white;line-height:1;">${escHtml(szam)}</h2></div><button onclick="closeModal()" style="background:rgba(255,255,255,.08);border:none;color:rgba(255,255,255,.5);width:32px;height:32px;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div><div class="flex flex-col gap-2"><div class="skeleton h-5 w-2/5"></div><div class="skeleton h-7 w-4/5"></div><div class="skeleton h-4 w-1/2"></div></div></div>`
  try {
    const data=await fetch(`/api/terem/${encodeURIComponent(szam)}`).then(r=>r.json())
    renderModal(data)
  } catch(e) {
    content.innerHTML=`<div class="px-6 py-8 text-center"><p style="color:rgba(255,255,255,.4);">Hiba a betöltésnél</p></div>`
  }
}

function renderModal(data) {
  const c=document.getElementById('modal-content'), sz=data.allapot==='szabad'
  let main=''
  if(sz){
    main=`<div class="text-center py-3" style="color:#4ade80;">${IC_CHECK}<p style="font-family:'Playfair Display',serif;font-size:20px;font-weight:700;color:#4ade80;">Szabad terem</p><p class="text-sm mt-1" style="color:rgba(255,255,255,.4);">Nincs aktív foglalás</p></div>`
  } else {
    const a=data.aktualis, pct=calcPct(a.kezdes,a.vegzes)
    main=`<div class="flex flex-col gap-3"><div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.35);">Tanár</p><p style="font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:white;">${a.tanar_nev||a.tanar}</p></div><div class="grid grid-cols-2 gap-3"><div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.35);">Osztály</p><p style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:white;">${a.osztaly}</p></div><div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.35);">Tantárgy</p><p style="font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:white;">${a.tantargy}</p></div></div><div><div class="h-1.5 rounded-full overflow-hidden" style="background:rgba(255,255,255,.1);"><div class="h-full rounded-full" style="width:${pct}%;background:linear-gradient(90deg,#e8334a,#ff6b82);"></div></div><div class="flex justify-between mt-1.5 text-xs mono" style="color:rgba(255,255,255,.4);"><span>${a.kezdes}</span><span style="color:#ff6b82;font-weight:600;">még ${a.perc_maradt} perc</span><span>${a.vegzes}</span></div></div></div>`
  }
  let kov=''
  if(data.kovetkezo){const k=data.kovetkezo;kov=`<div class="mt-4 rounded-xl px-4 py-3" style="background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.08);"><p class="text-xs font-semibold tracking-widest uppercase mb-1.5" style="color:rgba(255,255,255,.3);">Következő</p><div class="flex items-center justify-between gap-2 flex-wrap"><span class="text-sm font-medium" style="color:rgba(255,255,255,.7);">${k.tanar} · ${k.osztaly} · ${k.tantargy}</span><span class="text-xs mono" style="color:rgba(255,255,255,.35);">${k.kezdes}–${k.vegzes}</span></div></div>`}
  const pillBg=sz?'rgba(26,138,74,.2)':'rgba(200,16,46,.2)'
  const pillColor=sz?'#4ade80':'#ff6b82'
  c.innerHTML=`<div class="px-6 pt-6 pb-2"><div class="flex items-start justify-between mb-5"><div><p class="text-xs font-semibold tracking-widest uppercase mb-0.5" style="color:rgba(255,255,255,.3);">Terem</p><h2 style="font-family:'Playfair Display',serif;font-size:40px;font-weight:700;color:white;line-height:1;">${data.terem}</h2></div><div class="flex items-center gap-2 mt-1"><div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold" style="background:${pillBg};border:1px solid ${pillColor}55;color:${pillColor};"><span class="w-1.5 h-1.5 rounded-full pulse flex-shrink-0" style="background:${pillColor};display:inline-block;"></span>${sz?'SZABAD':'FOGLALT'}</div><button onclick="closeModal()" style="background:rgba(255,255,255,.08);border:none;color:rgba(255,255,255,.5);width:32px;height:32px;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div></div>${main}${kov}</div><div class="px-6 py-4 flex items-center justify-between" style="border-top:1px solid rgba(255,255,255,.08);"><a href="/terem/${data.terem}" class="text-sm font-medium" style="color:#f0c76b;">Napirend nézet →</a><span style="font-family:'Playfair Display',serif;color:rgba(255,255,255,.2);font-size:13px;font-weight:700;">Ticky</span></div>`
}

function closeModal() { document.getElementById('modal-overlay').classList.add('hidden') }
function handleOverlayClick(e) { if(e.target===document.getElementById('modal-overlay')) closeModal() }

function showError(msg) {
  document.getElementById('skeleton-grid').classList.add('hidden')
  document.getElementById('rooms-grid').innerHTML=`<div class="col-span-4 text-center py-16" style="color:rgba(255,255,255,.5);">${IC_ALERT}<p style="color:rgba(255,255,255,.5);">${msg}</p></div>`
  document.getElementById('rooms-grid').classList.remove('hidden')
}

function refresh() {
  const icon=document.getElementById('refresh-icon')
  icon.classList.add('spinning')
  fetchRooms().finally(()=>setTimeout(()=>icon.classList.remove('spinning'),600))
}

if(curTipus!=='mind') setTipus(curTipus)
fetchRooms()
setInterval(fetchRooms, 60_000)
</script>
</body>
</html>
