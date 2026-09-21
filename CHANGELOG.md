# Changelog

A projekt összes jelentős változása ebben a fájlban van dokumentálva.

---

## [1.3.0] – 2026-09-20

### 🚀 Teljesítmény
- OPcache bekapcsolva (`opcache.enable_cli`), fájl alapú válasz-cache a forró
  olvasási utakon (`termek`, `osztályok`, `tanárok`, `orarend_view`).
- `PHP_CLI_SERVER_WORKERS=4` – 20 párhuzamos kérés 3,62 s helyett 0,56 s.
- Supabase kérésekre explicit időkorlát, hogy egy beragadt kérés ne
  fagyassza le az egész szolgáltatást.

### ✨ Hozzáadva
- **Support rendszer valódi beküldéssel**: a `/support` űrlap eddig
  `mailto:`-ra navigált (nem küldött semmit beállított levelező nélkül).
  Most `POST /api/support/uzenet` – adatbázisba ment, majd emailben is
  továbbít (Resend API); admin felületen `Support` fül a kezeléshez.
- **Mobil réteg** (`utils/_mobil.php`): érintőfelület-méret, iOS
  zoom-csapda javítás beviteli mezőkön, safe-area kezelés – mérve
  (iPhone 12/SE), az asztali nézet bizonyítottan változatlan maradt.
- `LICENSE.md` – a szerzői jogi állapot rögzítve.

### 🐛 Javítva
- **Rácscella-elemzés**: a csoportbontásos órarend celláknál (pl. nyelvi
  csoportok) az importer az utolsó sorszámot teremkódnak olvasta, a többi
  csoport óráját elnyelte a tantárgynévbe – egy 2279 cellás órarendből
  1545 óra jött ki 198 hamis ütközéssel. Javítás után 1636 óra, 28 valódi
  ütközés.
- A tanár/terem ütközés hibából figyelmeztetéssé vált – az iskola valós
  órarendjén 591 találatból 527 szándékos (összevont csoport, kísért óra)
  volt, hibaként kezelve az egész órarend publikálhatatlan volt.

### 🔒 Biztonság
- `SECURITY.md` kitöltve (korábban a GitHub gyári sablonja volt).
- CI: explicit PHP telepítés a build lépésben, a hiányzó PHP CI-ban
  hibát dob ahelyett, hogy csendben kihagyná a 120+ PHP tesztet.
- `.gitignore` egy hatástalan, félrevezető szabálya eltávolítva
  (`config/supabase.php` – a fájl szándékosan trackelt, nyers kulcsot
  sosem tartalmaz, csak `getenv()` hívásokat).

### 📝 Dokumentáció
- `README.md` teljesen frissítve: valós projektszerkezet, valós API
  végpontlista, valós adatbázis-séma, működő CI badge.
- `docs/uj-iskola-telepitese.md` – lépésről lépésre runbook egy második
  iskola telepítéséhez.

---

## [1.2.4] – 2026-06-29

### 📝 Dokumentáció
- A README elavult volt, teljesen újraírva – a legutóbbi változtatások és
  fejlesztések bekerültek, hogy naprakész legyen.
- Elkészült az első teljes `Ticky` dokumentáció.

### 🎨 Változott
- Frissített design/UI-UX az egész oldalon.
- Az `órarend_csoportonként` excel export frissítve: minden csoport minden
  osztályhoz hozzákerült.

### 🐛 Javítva
- **`tanárok.js` hiányos lista**: minden ismételt importnál egyre több
  osztály/tanár/terem hiányzott a kapcsolódó órákból – javítva, és teszt
  védi, hogy akár excelből, akár `tanárok.js`-ből importálva minden
  létező terem, tanár és osztály biztosan bekerüljön.
- Az `órarend_csoportonként` excel exportnál, ha egy osztály egyik
  csoportjának nincs órája aznap, most kiírja, hogy „csak az X. csoportnak
  van órája” – ez előzi meg, hogy a merge átugorjon egy közbenső órát
  (pl. egyből a 3. órára ugorjon a 2. helyett).
- A szünetek megjelenítése hiányos volt, mostantól az összes szünet
  látszik.
- Amíg aktív a szünet, egyik nézet sem mutatja az órarendet – a szünet
  végével automatikusan visszaáll.
- **„Tanárok órája egybecsúszott” hiba**: Osztálynézet, Termek és Kijelző
  nézetben egybecsúszott két egymást követő óra, ha ugyanaz a tanár,
  ugyanaz az osztály és ugyanaz a terem volt mindkettőnél. Mindhárom
  nézetben javítva.
- **Napirend nézet** (Termek → adott terem → Napirend): ha egy órán
  véletlenül két osztály volt ugyanabban a teremben, a kiírás hibás volt;
  most helyesen jelenik meg `xy osztály/xy osztály` formában.
- **QR generátor**: egy korábbi frissítés után a QR-kódok nem töltődtek be
  a Cloudbase-re állás után – mostantól minden terem QR-kódja megjelenik.
- **Osztálynézet – csoportbontás óraszámozási hiba**: amikor bevezettük,
  hogy egymást követő azonos órákat külön órának vegyen a rendszer (ne
  vonja össze), a csoportbontás logikája elcsúszott: ha egy csoportbontott
  óra két egymást követő órán át tartott, a rendszer óraszámozása
  elcsúszott (pl. a 6. és 7. óra helyett két 6. óraként jelent meg).
  Javítva.
- **Termek lista és Kijelző sorrendje**: mostantól az iskola tényleges
  bejárási útvonala szerint van rendezve, nem tetszőleges sorrendben.

### ✨ Hozzáadva
- **Osztálynézet**: „Mai nap” / „Hét” gomb – korábban egy tanár teljes heti
  menetrendjének megnézéséhez napokat kellett volna várni; a két gombbal
  bármelyik osztály órarendje azonnal megnézhető akár napi, akár heti
  bontásban.
- **Osztálynézet**: a csoportbontásos óráknál kiemelő keret jelzi a
  csoportbontást, és az óra tetején látszik, hány csoportra van bontva.

### ⚙️ Akkor folyamatban [2026-09-01 – 2026-11-01]
Ez egy korabeli állapotjelzés, tájékoztató jelleggel megtartva:

- Az iskola érettségi előtt épületbővítésen esett át, a következő tanévtől
  új termek várhatók.
- Terv: néhány tesztelő bevonása, hozzá egy tesztelési felület, hogy
  fejlesztés közben is biztonságosan próbálható legyen minden újdonság.
- Terv: rendes support email elérhetőség és összekötése az admin
  dashboarddal — **azóta megvalósult, lásd [1.3.0]**.
- Terv: tester oldal és admin oldal bővítése, analitika, teljes
  felhasználói és fejlesztői dokumentáció magyarul és angolul.

### 💡 Tervek
- **Lyukasóra-kezelés**: fontos funkció mind a tanároknak, mind a
  diákoknak – a következő tanévre tervezve. Az első lépésként az
  Osztálynézetnél több osztálynál kellett kalibrálni a lyukasóra-logikát
  az excel-adatok alapján.

---

## [1.2.0] – 2026-04-19

### 🐛 Javítva
- **Időzóna bug:** a tanár nézetben az aktuális óra elcsúszva jelent meg, mert a szerver és a kliens idő nem volt szinkronban. A backend most már `DateTime` objektumokkal dolgozik az `Europe/Budapest` időzóna alapján.
- **Dupla óra határeset:** ha két óra közvetlenül egymás után következett (pl. 08:00–08:45 és 08:45–09:30), a 08:45-ös pillanatban az algoritmus már a következő órát mutatta. A fix: ha `ido === vegzes` és van következő óra amelynek `kezdes === vegzes`, az előző óra marad aktív a záró pillanatban.
- **`13.c_du` és hasonló kódok** mostantól az „Egyéb" kategóriába kerülnek, nem pedig a 13. évfolyamba.
- **Admin link a navbarban:** korábban mindenki látta, most csak az jelentkezett admin számára jelenik meg.

### ✨ Hozzáadva
- **Szünetek Supabase-ben:** hardcoded lista helyett `szunetek` tábla, teljes CRUD az admin panelen.
- **Szünet banner minden oldalon:** tanár, osztály, terem, termek, napirend és kijelző oldal is mutatja ha aktív szünet van.
- **Osztály oldal teljesen újraírva:** kártyás layout, élő státusz pill, csoportbontás megjelenítése.
- **Tanár oldal újraírva:** ugyanolyan kártyás UI mint az osztály, heti napirend lista, progress bar az aktuális óránál.
- **Felhasználók tab admin panelen:** bcrypt jelszó, szerep (admin/user), aktív toggle, jelszó csere modal.
- **Mobil hamburger menü** a navbarban.

### 🚀 Teljesítmény
- **Lighthouse Desktop:** Performance 99, Accessibility 96, Best Practices 100, SEO 90
- **Lighthouse Mobile:** Performance 83, Accessibility 96, Best Practices 100, SEO 90

---

## [1.1.0] – 2026-04-05

### ✨ Hozzáadva
- **Admin panel:** Dashboard (élő foglalt termek), Tanárok kezelése (teljes név hozzáadása rövid kódhoz).
- **QR generátor:** nyomtatható QR kódok az összes teremhez, tömeges kiválasztás.
- **Kijelző mód (`/kijelzo`):** folyosói monitorra tervezett teljes képernyős nézet az összes terem élő állapotával.
- **Support oldal** egyszerű űrlappal + GitHub issue link.

### 🎨 Változott
- Glassmorphism design rendszer: sötét navy háttér, arany accent, Playfair Display + DM Sans fontok.
- Floating oldal-sidebar + mobilon bottom bar.

---

## [1.0.0] – 2026-03-20

### ✨ Első kiadás
- **QR-alapú teremnézet:** `/terem/{szám}` – élő foglaltság, aktuális óra, következő óra, progress bar.
- **Teljes heti órarend nézet:** `/terem/{szám}/nap` – desktop grid + mobil tabs.
- **Termek lista:** `/termek` – élő foglalt/szabad státusz minden teremnél, szűrés + kereső.
- **Tanár kereső** és **osztály kereső** oldalak.
- **PHP 8 + Supabase PostgreSQL** backend Render.com-on.
- **Órarendek, tanárok, termek, osztályok** Supabase táblákban.

---

## Jelmagyarázat

- `✨ Hozzáadva` – új funkciók
- `⚙️ WIP` – dolgozás van rajta
- `💡 Tervek` – még nem elkezdett ötletek, tervek
- `🎨 Változott` – meglévő funkciók módosítása
- `🐛 Javítva` – hibajavítások
- `🗑️ Eltávolítva` – törölt funkciók
- `🔒 Biztonság` – biztonsági javítások
- `🚀 Teljesítmény` – gyorsítás, méret-csökkentés
- `📝 Dokumentáció` – README, docs változás

---

_Az aktuális fejlesztést a [`main`](https://github.com/Davedka/Ticky) branchen követheted._
