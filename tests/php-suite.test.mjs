// tests/php-suite.test.mjs
// A PHP oldali tesztek futtatása a Node teszt-sorozatból.
//
// Helyi fejlesztésen, ha a gépen nincs PHP, a suite kihagyja magát (nem
// buktatja el a buildet) – egy PHP nélküli géppel dolgozó közreműködő így is
// tudja futtatni az npm test-et. A kihagyást hangosan kiírja, hogy ne tűnjön
// zöldnek egy meg nem futott teszt.
//
// A CI-ban ez a leniency vakfolt lenne: ha a futtatókörnyezet PHP-ja eltűnik
// vagy inkompatibilis verzióra vált, a build ZÖLD maradna, holott a 120+ PHP
// teszt egyáltalán nem futott le. A CI_HARD_FAIL_NO_PHP=1 (a .github/workflows
// /ci.yml állítja be, ahol a PHP telepítés explicit lépés) ezt zárja ki:
// CI-ban a hiányzó PHP hibával állítja meg a buildet.

import { spawnSync } from 'node:child_process'
import { resolve } from 'node:path'

const ROOT = resolve(import.meta.dirname, '..')
const SUITES = [
  'tests/php/timetable_import.test.php',
  'tests/php/orarend_view.test.php',
  'tests/php/supabase_paging.test.php',
  'tests/php/valasz_cache.test.php',
  'tests/php/terem_nev.test.php',
  'tests/php/room_sort.test.php',
  'tests/php/tanarnevek.test.php',
  'tests/php/terem_allapot.test.php',
  'tests/php/orarend_nap_cache.test.php',
  'tests/php/support_repo.test.php',
  'tests/php/lyukas_ora.test.php',
  'tests/php/helyettesites.test.php',
]

const probe = spawnSync('php', ['--version'], { encoding: 'utf8' })

if (probe.error || probe.status !== 0) {
  if (process.env.CI_HARD_FAIL_NO_PHP === '1') {
    console.error('HIBA: nincs elérhető php parancs a CI futtatókörnyezetben – ez nem hagyható ki.')
    process.exit(1)
  }
  console.warn('FIGYELEM: nincs elérhető php parancs, a PHP tesztek KIMARADTAK.')
  process.exit(0)
}

for (const suite of SUITES) {
  const result = spawnSync('php', [suite], { cwd: ROOT, stdio: 'inherit' })

  if (result.status !== 0) {
    console.error(`PHP teszt elbukott: ${suite}`)
    process.exit(result.status ?? 1)
  }
}
