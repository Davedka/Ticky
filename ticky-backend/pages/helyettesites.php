<?php
// pages/helyettesites.php – Helyettesítési segéd (nyilvános, csak olvas).
// Óránként: kinek van lyukas órája (két órája között bent van), ki nincs bent.
// Hiányzó tanár kiválasztásakor az ő órái mellé rangsorolt jelöltek:
// szakos → tanítja az osztályt → egyéb. Az adatok: /api/helyettesites.
// Megosztható URL: /helyettesites?nap=1..5&hianyzo=KOD
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/_nav.php';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="shortcut icon" href="/favicon.ico">
<title>Ticky – Helyettesítés</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
  html{scroll-behavior:smooth;}
  body{font-family:'DM Sans',sans-serif;background-color:#060f1e;min-height:100vh;overscroll-behavior:none;
    background-image:radial-gradient(ellipse 70% 55% at 15% 10%,rgba(26,74,138,.55) 0%,transparent 60%),radial-gradient(ellipse 50% 45% at 85% 85%,rgba(200,151,42,.18) 0%,transparent 55%);}
  body::before{content:'';position:fixed;inset:0;pointer-events:none;z-index:0;background-image:linear-gradient(rgba(255,255,255,.02) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.02) 1px,transparent 1px);background-size:40px 40px;}
  a{text-decoration:none;}
  .glass{background:rgba(255,255,255,.05);backdrop-filter:blur(24px);-webkit-backdrop-filter:blur(24px);border:1px solid rgba(255,255,255,.10);}
  .slide-up{animation:su .5s cubic-bezier(.22,1,.36,1) both;}
  @keyframes su{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:none}}
  .skel{background:linear-gradient(90deg,rgba(255,255,255,.06) 25%,rgba(255,255,255,.10) 50%,rgba(255,255,255,.06) 75%);background-size:200% 100%;animation:sk 1.4s infinite;border-radius:8px;}
  @keyframes sk{0%{background-position:200% 0}100%{background-position:-200% 0}}
  .eyebrow{font-size:11px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:rgba(255,255,255,.35);}
  .oldal-cim{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;color:white;line-height:1.15;margin-top:4px;}
  .alcim{font-size:13px;color:rgba(255,255,255,.5);margin-top:6px;max-width:62ch;line-height:1.5;}
  /* Vezérlők: naptabok + hiányzó tanár */
  .vezerlok{display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px 20px;margin-top:18px;}
  .mezo-cimke{display:block;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.35);margin-bottom:6px;}
  .nap-tabok{display:inline-flex;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10);border-radius:9999px;padding:3px;gap:2px;}
  .nap-tab{position:relative;font-size:12px;font-weight:600;letter-spacing:.03em;color:rgba(255,255,255,.5);padding:7px 13px;border:none;background:transparent;border-radius:9999px;cursor:pointer;transition:background .15s,color .15s;font-family:'DM Sans',sans-serif;}
  .nap-tab:hover{color:rgba(255,255,255,.8);}
  .nap-tab.active{background:rgba(200,151,42,.18);color:#f0c76b;}
  .nap-tab:focus-visible{outline:2px solid rgba(240,199,107,.7);outline-offset:1px;}
  .nap-tab .ma-jel{display:inline-block;width:5px;height:5px;border-radius:50%;background:#f0c76b;margin-left:5px;vertical-align:middle;box-shadow:0 0 6px #c8972a;}
  .nap-tab .rovid{display:none;}
  @media(max-width:520px){ .nap-tab .hosszu{display:none;} .nap-tab .rovid{display:inline;} .nap-tab{padding:7px 12px;} }
  .hianyzo-mezo{flex:1 1 260px;max-width:420px;}
  .custom-select{width:100%;padding:10px 40px 10px 14px;border-radius:10px;border:1.5px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:white;font-family:'DM Sans',sans-serif;font-size:14px;appearance:none;cursor:pointer;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='rgba(255,255,255,.4)' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right 14px center;transition:border-color .2s;}
  .custom-select:focus{outline:none;border-color:rgba(200,151,42,.5);}
  .custom-select option{background:#0b2e59;color:white;}
  .megjegyzes{margin-top:14px;padding:10px 14px;border-radius:12px;font-size:13px;line-height:1.45;color:#f0c76b;background:rgba(200,151,42,.08);border:1px solid rgba(200,151,42,.3);}
  .megjegyzes.info{color:rgba(255,255,255,.65);background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.12);}
  /* Órakártyák */
  .ora-grid{display:grid;gap:14px;grid-template-columns:repeat(3,minmax(0,1fr));align-items:start;}
  @media(max-width:1100px){.ora-grid{grid-template-columns:repeat(2,minmax(0,1fr));}}
  @media(max-width:700px){.ora-grid{grid-template-columns:1fr;}}
  .ora-kartya{border:1px solid rgba(255,255,255,.09);border-radius:16px;background:rgba(255,255,255,.035);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);overflow:hidden;transition:opacity .2s;}
  .ora-kartya.most{border-color:rgba(200,151,42,.5);background:rgba(200,151,42,.07);box-shadow:0 10px 30px rgba(6,15,30,.35);}
  .ora-kartya.mult{opacity:.55;}
  .ora-fej{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid rgba(255,255,255,.07);}
  .ora-cim{font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:rgba(255,255,255,.92);line-height:1.2;}
  .ora-kartya.most .ora-cim{color:#f0c76b;}
  .ora-ido{font-size:11px;font-weight:600;letter-spacing:.05em;color:rgba(255,255,255,.4);margin-top:2px;}
  .ora-reszlet{font-size:12px;color:rgba(255,255,255,.65);margin-top:4px;line-height:1.4;}
  .fej-jelek{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0;}
  .most-jel{display:none;padding:2px 8px;border-radius:6px;font-size:10px;font-weight:700;letter-spacing:.08em;color:#060f1e;background:#f0c76b;}
  .ora-kartya.most .most-jel{display:inline-block;}
  .lyukas-badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:700;letter-spacing:.03em;white-space:nowrap;background:rgba(255,255,255,.10);border:1px dashed rgba(255,255,255,.6);color:#fff;}
  .szurke-badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:600;white-space:nowrap;color:rgba(255,255,255,.4);border:1px solid rgba(255,255,255,.12);}
  .tanar-lista{list-style:none;margin:0;padding:6px 6px 8px;display:flex;flex-direction:column;gap:1px;}
  .tanar-sor{display:flex;align-items:flex-start;gap:10px;padding:7px 8px;border-radius:10px;}
  .tanar-sor:hover{background:rgba(255,255,255,.04);}
  .tanar-kod{flex:0 0 auto;min-width:48px;text-align:center;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:700;color:rgba(255,255,255,.9);padding:3px 6px;border-radius:7px;background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.14);}
  .tanar-kod:hover{border-color:rgba(200,151,42,.5);color:#f0c76b;}
  .tanar-adat{min-width:0;display:flex;flex-direction:column;gap:2px;}
  .tanar-nev-sor{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;}
  .tanar-nev{font-size:13px;color:rgba(255,255,255,.88);}
  .tanar-szak{font-size:11px;color:rgba(255,255,255,.45);overflow-wrap:anywhere;line-height:1.4;}
  .indok{display:inline-flex;align-items:center;padding:1px 7px;border-radius:6px;font-size:10px;font-weight:700;letter-spacing:.03em;white-space:nowrap;}
  .indok.szakos{background:rgba(200,151,42,.16);border:1px solid rgba(200,151,42,.4);color:#f0c76b;}
  .indok.osztaly{background:rgba(96,165,250,.16);border:1px solid rgba(96,165,250,.32);color:#93c5fd;}
  .ures{padding:16px 14px;font-size:12px;color:rgba(255,255,255,.38);text-align:center;}
  .nincs-bent{border-top:1px solid rgba(255,255,255,.06);padding:8px 14px 12px;}
  .nincs-bent summary{cursor:pointer;font-size:12px;color:rgba(255,255,255,.45);}
  .nincs-bent summary:hover{color:rgba(255,255,255,.7);}
  .nincs-bent .rovid-lista{font-size:12px;color:rgba(255,255,255,.5);margin-top:6px;line-height:1.55;}
  .nincs-bent .tanar-lista{padding:4px 0 0;}
  .hianyzo-fej{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-radius:16px;margin-bottom:14px;}
  .hianyzo-cim{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:white;line-height:1.2;margin-top:2px;}
  .szoveg-gomb{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:8px;font-size:12px;font-weight:600;color:#f0c76b;border:1px solid rgba(200,151,42,.35);background:rgba(200,151,42,.10);cursor:pointer;font-family:'DM Sans',sans-serif;}
  .szoveg-gomb:hover{background:rgba(200,151,42,.18);}
  .jelmagyarazat{margin-top:18px;font-size:12px;color:rgba(255,255,255,.38);line-height:1.6;}
  /* Mobil alsó sáv (mint a többi oldalon) */
  .mobile-bottom-bar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:150;background:rgba(6,15,30,.95);backdrop-filter:blur(20px);border-top:1px solid rgba(255,255,255,.08);padding:6px 0 max(6px,env(safe-area-inset-bottom));flex-direction:row;justify-content:space-around;align-items:center;}
  .mbb-item{display:flex;flex-direction:column;align-items:center;gap:3px;padding:4px 12px;text-decoration:none;color:rgba(255,255,255,.5);font-size:10px;font-weight:500;}
  .mbb-icon{font-size:19px;line-height:1;}
  @media(max-width:640px){
    .mobile-bottom-bar{display:flex!important;}
    body{padding-bottom:68px;}
    .oldal-cim{font-size:24px;}
  }
</style>
</head>
<body>

<?php ticky_nav('helyettesites', 'Helyettesítés'); ?>

<div class="mobile-bottom-bar">
  <a href="/" class="mbb-item"><span class="mbb-icon">🏠</span>Főoldal</a>
  <a href="/termek" class="mbb-item"><span class="mbb-icon">🏫</span>Termek</a>
  <a href="/tanar" class="mbb-item"><span class="mbb-icon">👩‍🏫</span>Tanár</a>
  <a href="/osztaly" class="mbb-item"><span class="mbb-icon">🎒</span>Osztály</a>
  <a href="/qr" class="mbb-item"><span class="mbb-icon">🖨️</span>QR</a>
</div>

<main class="relative z-10 px-4 pt-6 sm:pt-8 pb-16 sidebar-hely">
<div class="mx-auto w-full" style="max-width:1200px;">

  <section class="glass rounded-2xl p-5 sm:p-6 slide-up">
    <p class="eyebrow">Helyettesítési segéd</p>
    <h1 class="oldal-cim">Ki lyukas az adott órában?</h1>
    <p class="alcim">Lyukas óra: a tanár két órája közötti szabad óra – ilyenkor bent van az iskolában. Ha valaki hiányzik, válaszd ki: az óráihoz rangsorolt helyettesítőket mutatunk.</p>

    <div class="vezerlok">
      <div>
        <span class="mezo-cimke" id="nap-cimke">Nap</span>
        <div id="nap-tabok" class="nap-tabok" role="tablist" aria-labelledby="nap-cimke"></div>
      </div>
      <label class="hianyzo-mezo">
        <span class="mezo-cimke">Hiányzó tanár</span>
        <select id="hianyzo-valaszto" class="custom-select">
          <option value="">— Nincs: óránkénti áttekintés —</option>
        </select>
      </label>
    </div>
    <div id="figyelmeztetesek"></div>
  </section>

  <div id="tartalom" class="mt-5" aria-live="polite"></div>

  <p class="jelmagyarazat">
    <strong style="color:rgba(255,255,255,.55);">Lyukas</strong>: aznap két órája között szabad, tehát bent van.
    <strong style="color:rgba(255,255,255,.55);">Nincs bent</strong>: aznap még nem kezdett, vagy már végzett.
    A <strong style="color:#f0c76b;">Szakos</strong> jelölés a tanár szakjain és az órarendben tanított tárgyain alapul.
    Ez csak javaslat, a döntés a helyettesítést kiíróé.
  </p>
</div>
</main>

<?php render_time_sync_bootstrap(); ?>
<script>
const NAPOK = [
  { nap: 1, hosszu: 'Hétfő',     rovid: 'H',  ragos: 'hétfőn' },
  { nap: 2, hosszu: 'Kedd',      rovid: 'K',  ragos: 'kedden' },
  { nap: 3, hosszu: 'Szerda',    rovid: 'Sze', ragos: 'szerdán' },
  { nap: 4, hosszu: 'Csütörtök', rovid: 'Cs', ragos: 'csütörtökön' },
  { nap: 5, hosszu: 'Péntek',    rovid: 'P',  ragos: 'pénteken' },
]
const INDOK_CIMKE = { szakos: 'Szakos', osztaly: 'Tanítja az osztályt' }
const IDOJELOLES_FRISSITES_MS = 60000

const allapot = {
  nap: null,          // 1..5; null = a szerver dönt (ma, hétvégén hétfő)
  hianyzo: null,      // tanárkód vagy null
  adat: null,         // az utolsó sikeres API-válasz
  megjegyzes: null,   // egyszeri tájékoztató (pl. ismeretlen tanár az URL-ben)
  keresSorszam: 0,    // a lassú, elavult válaszok eldobásához
  tanarListaKesz: false,
}

const tartalomEl = document.getElementById('tartalom')
const valasztoEl = document.getElementById('hianyzo-valaszto')

function escHtml(s){ return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;') }
function toMin(t){ const [h, m] = String(t || '').split(':').map(Number); return h * 60 + m }
function maiHetnap(){ return window.TickyTime ? window.TickyTime.weekdayIndex() : new Date().getDay() }
function mostPerc(){ return window.TickyTime ? window.TickyTime.nowMinutes() : (new Date().getHours() * 60 + new Date().getMinutes()) }
function napAdat(nap){ return NAPOK.find(n => n.nap === nap) || NAPOK[0] }
function tanarLink(kod){ return '/tanar/' + encodeURIComponent(kod) + '?nezet=het' }
function mondatkent(s){ const t = String(s).trim(); return /[.!?]$/.test(t) ? t : t + '.' }

// ── URL (megosztható: ?nap=1..5&hianyzo=KOD) ─────────────
function urlbolOlvas(){
  const p = new URLSearchParams(location.search)
  const nap = /^[1-5]$/.test(p.get('nap') || '') ? Number(p.get('nap')) : null
  const hianyzo = (p.get('hianyzo') || '').trim() || null
  return { nap, hianyzo }
}
function urlFrissit(){
  const p = new URLSearchParams()
  if (allapot.nap) p.set('nap', String(allapot.nap))
  if (allapot.hianyzo) p.set('hianyzo', allapot.hianyzo)
  const keres = p.toString()
  history.replaceState(null, '', '/helyettesites' + (keres ? '?' + keres : ''))
}

// ── Betöltés ─────────────────────────────────────────────
function vazHtml(){
  const kartya = `<div class="ora-kartya" style="padding:14px;"><div class="skel h-5 w-1/3"></div><div class="skel h-3 w-1/4 mt-2"></div><div class="skel h-8 w-full mt-4"></div><div class="skel h-8 w-full mt-2"></div></div>`
  return `<div class="ora-grid">${kartya.repeat(3)}</div>`
}

async function betolt(){
  const sorszam = ++allapot.keresSorszam
  const p = new URLSearchParams()
  if (allapot.nap) p.set('nap', String(allapot.nap))
  if (allapot.hianyzo) p.set('hianyzo', allapot.hianyzo)
  tartalomEl.innerHTML = vazHtml()

  let valasz, adat
  try {
    valasz = await fetch('/api/helyettesites' + (p.toString() ? '?' + p : ''))
    adat = await valasz.json()
  } catch (e) {
    if (sorszam === allapot.keresSorszam) hibaRajzol('Nem sikerült betölteni az adatokat. Ellenőrizd a kapcsolatot, és próbáld újra.')
    return
  }
  if (sorszam !== allapot.keresSorszam) return   // közben újabb kérés indult

  // Érvénytelen (400) vagy a héten nem tanító (404) tanár az URL-ben: áttekintés helyette.
  // (A napot a kliens már ellenőrizte, így a 400 csak a kódból jöhet.)
  if ((valasz.status === 404 || valasz.status === 400) && allapot.hianyzo) {
    allapot.megjegyzes = mondatkent(adat.error || 'Ehhez a tanárhoz nincs óra a héten')
    allapot.hianyzo = null
    urlFrissit()
    return betolt()
  }
  if (!valasz.ok) {
    hibaRajzol(adat.error || 'Hiba történt a betöltéskor.')
    return
  }

  allapot.adat = adat
  allapot.nap = adat.nap
  allapot.hianyzo = adat.hianyzo ? adat.hianyzo.kod : null   // a szerver a kódot egységesíti (pl. kn → KN)
  tanarValasztoFeltolt(adat.tanarok || {})
  rajzol()
}

function hibaRajzol(szoveg){
  tartalomEl.innerHTML = `<div class="glass rounded-2xl ures" style="padding:28px 18px;">
    <p style="font-size:14px;color:rgba(255,255,255,.6);">${escHtml(szoveg)}</p>
    <button type="button" class="szoveg-gomb" style="margin-top:12px;" onclick="betolt()">Újrapróbálom</button>
  </div>`
}

// ── Vezérlők ─────────────────────────────────────────────
function napTabokRajzol(){
  const ma = maiHetnap()
  document.getElementById('nap-tabok').innerHTML = NAPOK.map(n => {
    const aktiv = n.nap === allapot.nap
    const maJel = n.nap === ma ? '<span class="ma-jel" aria-hidden="true"></span>' : ''
    const felirat = n.hosszu + (n.nap === ma ? ' (ma)' : '')
    return `<button type="button" role="tab" class="nap-tab${aktiv ? ' active' : ''}" aria-selected="${aktiv}" aria-label="${escHtml(felirat)}" data-nap="${n.nap}">`
      + `<span class="hosszu">${escHtml(n.hosszu)}</span><span class="rovid">${escHtml(n.rovid)}</span>${maJel}</button>`
  }).join('')
}

function tanarValasztoFeltolt(tanarok){
  if (!allapot.tanarListaKesz) {
    const kodok = Object.keys(tanarok).sort((a, b) => a.localeCompare(b, 'hu'))
    for (const kod of kodok) {
      const opt = document.createElement('option')
      opt.value = kod
      opt.textContent = tanarok[kod] && tanarok[kod].nev ? `${kod} – ${tanarok[kod].nev}` : kod
      valasztoEl.appendChild(opt)
    }
    allapot.tanarListaKesz = kodok.length > 0
  }
  valasztoEl.value = allapot.hianyzo || ''
}

document.getElementById('nap-tabok').addEventListener('click', e => {
  const gomb = e.target.closest('[data-nap]')
  if (!gomb) return
  const nap = Number(gomb.dataset.nap)
  if (nap === allapot.nap) return
  allapot.nap = nap
  allapot.megjegyzes = null
  urlFrissit()
  napTabokRajzol()
  betolt()
})

valasztoEl.addEventListener('change', () => {
  allapot.hianyzo = valasztoEl.value || null
  allapot.megjegyzes = null
  urlFrissit()
  betolt()
})

// ── Megjelenítés ─────────────────────────────────────────
function tanarSzakSzoveg(tanar){
  if (tanar && tanar.szakok && tanar.szakok.length) return 'Szak: ' + tanar.szakok.join(', ')
  if (tanar && tanar.targyak && tanar.targyak.length) return 'Tanítja: ' + tanar.targyak.join(', ')
  return ''
}

function tanarSorHtml(kod, tanar, indok){
  const szak = tanarSzakSzoveg(tanar)
  const indokJel = INDOK_CIMKE[indok] ? `<span class="indok ${indok}">${INDOK_CIMKE[indok]}</span>` : ''
  return `<li class="tanar-sor">
    <a class="tanar-kod" href="${escHtml(tanarLink(kod))}" title="${escHtml(kod)} heti órarendje">${escHtml(kod)}</a>
    <div class="tanar-adat">
      <div class="tanar-nev-sor"><span class="tanar-nev">${escHtml((tanar && tanar.nev) || kod)}</span>${indokJel}</div>
      ${szak ? `<span class="tanar-szak">${escHtml(szak)}</span>` : ''}
    </div>
  </li>`
}

function tanarRovidHtml(kod, tanar){
  return escHtml(kod) + (tanar && tanar.nev ? ` <span style="color:rgba(255,255,255,.32);">(${escHtml(tanar.nev)})</span>` : '')
}

function oraFejHtml(o, cim, reszlet, jelHtml){
  return `<header class="ora-fej">
    <div>
      <h2 class="ora-cim">${escHtml(cim)}</h2>
      <p class="ora-ido">${escHtml(o.kezdes)}–${escHtml(o.vegzes)}</p>
      ${reszlet ? `<p class="ora-reszlet">${escHtml(reszlet)}</p>` : ''}
    </div>
    <div class="fej-jelek"><span class="most-jel">MOST</span>${jelHtml}</div>
  </header>`
}

function attekintoKartyaHtml(o, tanarok){
  const jel = o.lyukas.length ? `<span class="lyukas-badge">${o.lyukas.length} lyukas</span>` : '<span class="szurke-badge">nincs lyukas</span>'
  const lista = o.lyukas.length
    ? `<ul class="tanar-lista">${o.lyukas.map(kod => tanarSorHtml(kod, tanarok[kod])).join('')}</ul>`
    : '<p class="ures">Ebben az órában senkinek sincs lyukas órája.</p>'
  const kint = o.nincs_bent.length
    ? `<details class="nincs-bent"><summary>Nincs bent (${o.nincs_bent.length})</summary><p class="rovid-lista">${o.nincs_bent.map(kod => tanarRovidHtml(kod, tanarok[kod])).join(', ')}</p></details>`
    : ''
  return `<article class="ora-kartya" data-kezdes="${escHtml(o.kezdes)}" data-vegzes="${escHtml(o.vegzes)}">${oraFejHtml(o, o.ora_sorszam + '. óra', '', jel)}${lista}${kint}</article>`
}

function hianyzoKartyaHtml(o, tanarok){
  const reszlet = [o.osztaly, o.tantargy, o.terem && o.terem !== '?' ? 'terem: ' + o.terem : ''].filter(Boolean).join(' · ')
  const jel = o.jeloltek.length ? `<span class="lyukas-badge">${o.jeloltek.length} jelölt</span>` : '<span class="szurke-badge">nincs jelölt</span>'
  const lista = o.jeloltek.length
    ? `<ol class="tanar-lista">${o.jeloltek.map(j => tanarSorHtml(j.kod, tanarok[j.kod], j.indok)).join('')}</ol>`
    : '<p class="ures">Ebben az órában senkinek sincs lyukas órája.</p>'
  // A nem bent lévők közül csak a szakosok és az osztályt tanítók érdekesek (őket esetleg be lehet hívni).
  const kintiJeloltek = o.nincs_bent.filter(j => j.indok !== 'egyeb')
  const kint = kintiJeloltek.length
    ? `<details class="nincs-bent"><summary>Szakos vagy az osztályt tanítja, de nincs bent (${kintiJeloltek.length})</summary><ul class="tanar-lista">${kintiJeloltek.map(j => tanarSorHtml(j.kod, tanarok[j.kod], j.indok)).join('')}</ul></details>`
    : ''
  return `<article class="ora-kartya" data-kezdes="${escHtml(o.kezdes)}" data-vegzes="${escHtml(o.vegzes)}">${oraFejHtml(o, o.ora_sorszam + '. óra', reszlet, jel)}${lista}${kint}</article>`
}

function attekintesHtml(d){
  if (!d.orak.length) return `<div class="glass rounded-2xl ures">${escHtml(d.nap_neve)}: az órarend szerint nincs tanítás.</div>`
  return `<div class="ora-grid">${d.orak.map(o => attekintoKartyaHtml(o, d.tanarok)).join('')}</div>`
}

function hianyzoHtml(d){
  const h = d.hianyzo
  const nev = h.nev ? ' – ' + h.nev : ''
  const osszegzes = h.orak.length
    ? `${napAdat(d.nap).ragos} ${h.orak.length} órája van. Óránként a bent lévő, lyukas tanárok, rangsorolva.`
    : `${napAdat(d.nap).ragos} nincs órája, nincs mit helyettesíteni.`
  const fej = `<div class="hianyzo-fej glass">
    <div>
      <p class="eyebrow">Hiányzó tanár · ${escHtml(d.nap_neve)}</p>
      <h2 class="hianyzo-cim">${escHtml(h.kod + nev)}</h2>
      <p class="alcim" style="margin-top:4px;">${escHtml(osszegzes.charAt(0).toUpperCase() + osszegzes.slice(1))}</p>
    </div>
    <a class="szoveg-gomb" href="${escHtml(tanarLink(h.kod))}">Heti órarendje →</a>
  </div>`
  if (!h.orak.length) return fej
  return fej + `<div class="ora-grid">${h.orak.map(o => hianyzoKartyaHtml(o, d.tanarok)).join('')}</div>`
}

function figyelmeztetesekRajzol(d){
  const sorok = []
  if (allapot.megjegyzes) sorok.push(`<div class="megjegyzes">${escHtml(allapot.megjegyzes)} Az óránkénti áttekintést mutatjuk.</div>`)
  if (d.szunet) sorok.push(`<div class="megjegyzes info">Most szünet van (${escHtml(d.szunet)}). A lista a tanítási hetek órarendjét mutatja.</div>`)
  if (!d.szakok_elerheto) sorok.push('<div class="megjegyzes info">A tanárok szakjai még nincsenek felvive (Admin → Tanárok). Addig a „Szakos” jelölés az órarendben tanított tárgyakon alapul.</div>')
  document.getElementById('figyelmeztetesek').innerHTML = sorok.join('')
}

// A mai napon a folyó óra kiemelve, a már lezajlottak halványítva.
// Csak osztályokat vált, így a lenyitott „Nincs bent” listák nyitva maradnak.
function idoJelolesFrissit(){
  const ma = allapot.nap === maiHetnap()
  const most = mostPerc()
  for (const kartya of tartalomEl.querySelectorAll('.ora-kartya[data-kezdes]')) {
    const kezdes = toMin(kartya.dataset.kezdes), vegzes = toMin(kartya.dataset.vegzes)
    kartya.classList.toggle('most', ma && most >= kezdes && most <= vegzes)
    kartya.classList.toggle('mult', ma && most > vegzes)
  }
}

function rajzol(){
  const d = allapot.adat
  if (!d) return
  napTabokRajzol()
  figyelmeztetesekRajzol(d)
  tartalomEl.innerHTML = d.hianyzo ? hianyzoHtml(d) : attekintesHtml(d)
  idoJelolesFrissit()
}

// ── Indulás ──────────────────────────────────────────────
;(function indul(){
  const url = urlbolOlvas()
  allapot.nap = url.nap
  allapot.hianyzo = url.hianyzo
  napTabokRajzol()
  betolt()
  setInterval(() => { if (allapot.adat) { napTabokRajzol(); idoJelolesFrissit() } }, IDOJELOLES_FRISSITES_MS)
})()
</script>
</body>
</html>
