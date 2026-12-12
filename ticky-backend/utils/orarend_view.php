<?php
// utils/orarend_view.php
// Publikus órarend-nézetek az AKTÍV (publikált) adatbázis-verzióból.
//
// Miért van rá szükség: az /osztaly és /tanar oldalak korábban a tanárok.js
// fájlból olvastak, ezért egy frissen publikált órarend nem látszott rajtuk –
// miközben a termek oldalak (amelyek az adatbázisból olvasnak) már az újat
// mutatták. Ez a modul ugyanazt a válaszszerkezetet állítja elő az
// adatbázisból, amit a tanarok_source.php adott, így a frontend változatlan.
//
// A "melyik verzió aktív" kérdést nem külön lekérdezés dönti el, hanem az
// orarendek.aktiv oszlop: a publikálás egyetlen tranzakcióban állítja át.

require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/osztaly.php';
require_once __DIR__ . '/valasz_cache.php';
require_once __DIR__ . '/lyukas_ora.php';

if (is_file(__DIR__ . '/csoport_terkep.php')) {
    require_once __DIR__ . '/csoport_terkep.php';
}

// ─────────────────────────────────────────────────────────────────
// Lekérdezések
// ─────────────────────────────────────────────────────────────────

/** Az aktív órarend sorainak kiválasztása, beágyazott tanár- és teremnévvel. */
function ticky_view_select_columns(): string
{
    return 'het_napja,ora_sorszam,kezdes,vegzes,osztaly,tantargy,csoport,'
        . 'tanarok(rovid_nev,nev),termek(terem_szam)';
}

/**
 * Egy osztály teljes heti órarendje az aktív verzióból.
 *
 * @return array{osztaly:string,sorok:array}|null null, ha az osztály egyáltalán
 *         nem szerepel az aktív órarendben (ilyenkor a hívó a tanárok.js-re esik vissza)
 */
function ticky_view_class_rows(string $requested_class): ?array
{
    $requested_class = trim($requested_class);
    if ($requested_class === '') {
        return null;
    }

    $rows = ticky_view_fetch_class_rows($requested_class);
    if ($rows !== []) {
        return ['osztaly' => $requested_class, 'sorok' => $rows];
    }

    // Kis/nagybetű eltérés esetén megkeressük a tényleges írásmódot.
    $canonical = ticky_view_resolve_class_code($requested_class);
    if ($canonical === null) {
        return null;
    }

    $rows = ticky_view_fetch_class_rows($canonical);

    return $rows === [] ? null : ['osztaly' => $canonical, 'sorok' => $rows];
}

function ticky_view_fetch_class_rows(string $class): array
{
    // Cache-elve: az osztályok száma kicsi és zárt (~35), ezért végigkattintva
    // az egész iskolát is csak ennyi bejegyzés keletkezik. A sorok nyersek,
    // idofüggo mezo nincs bennük.
    return ticky_cache_lekerdez(
        'orarend:osztaly:' . $class,
        TICKY_CACHE_ORAREND_MP,
        static fn(): array => sb_get_all('orarendek', [
            'osztaly' => 'eq.' . $class,
            'aktiv'   => 'eq.true',
            'select'  => ticky_view_select_columns(),
            'order'   => 'het_napja.asc,kezdes.asc',
        ])
    );
}

/** Az aktív órarendben szereplő osztálykód megkeresése kis/nagybetű nélkül. */
function ticky_view_resolve_class_code(string $requested_class): ?string
{
    // Lapozva: az aktív órarend simán túllépi az egy válaszban visszaadható
    // sorszámot, és a hiányzó sorokból hiányzó osztályok lennének.
    // Ez a lekérdezés MINDEN aktív sort letölt (2273 sor, ~42 KB), csak azért,
    // hogy kis/nagybetutol függetlenül megtalálja az osztálykódot. Cache nélkül
    // ez minden elgépelt vagy eltéro írásmódú kérésnél újra lefutna.
    $rows = ticky_cache_lekerdez(
        'orarend:osztaly_kodok',
        TICKY_CACHE_LISTA_MP,
        static fn(): array => sb_get_all('orarendek', [
            'aktiv'  => 'eq.true',
            'select' => 'osztaly',
        ])
    );

    $requested_lower = osztaly_lower($requested_class);
    foreach ($rows as $row) {
        $code = trim((string) ($row['osztaly'] ?? ''));
        if ($code !== '' && osztaly_lower($code) === $requested_lower) {
            return $code;
        }
    }

    return null;
}

/**
 * Egy tanár órái az aktív verzióból.
 *
 * @return array{tanar:string,tanar_nev:?string,sorok:array}|null
 */
function ticky_view_teacher_rows(string $requested_teacher): ?array
{
    $requested_teacher = trim($requested_teacher);
    if ($requested_teacher === '') {
        return null;
    }

    $teachers = ticky_cache_lekerdez(
        'tanar:kod:' . $requested_teacher,
        TICKY_CACHE_LISTA_MP,
        static fn(): array => sb_get('tanarok', [
            'rovid_nev' => 'eq.' . $requested_teacher,
            'select'    => 'id,rovid_nev,nev',
            'limit'     => '1',
        ])
    );

    if (!is_array($teachers) || $teachers === []) {
        return null;
    }

    $teacher = $teachers[0];
    // 66 tanár = 66 cache-bejegyzés, ez is zárt halmaz.
    $rows = ticky_cache_lekerdez(
        'orarend:tanar:' . $teacher['id'],
        TICKY_CACHE_ORAREND_MP,
        static fn(): array => sb_get_all('orarendek', [
            'tanar_id' => 'eq.' . $teacher['id'],
            'aktiv'    => 'eq.true',
            'select'   => ticky_view_select_columns(),
            'order'    => 'het_napja.asc,kezdes.asc',
        ])
    );

    if ($rows === []) {
        return null;
    }

    return [
        'tanar'     => (string) ($teacher['rovid_nev'] ?? $requested_teacher),
        'tanar_nev' => $teacher['nev'] ?? null,
        'sorok'     => $rows,
    ];
}

// ─────────────────────────────────────────────────────────────────
// Sor → nézet mezők
// ─────────────────────────────────────────────────────────────────

function ticky_view_row_teacher(array $row): string
{
    return trim((string) ($row['tanarok']['rovid_nev'] ?? '?'));
}

function ticky_view_row_teacher_name(array $row): ?string
{
    $name = $row['tanarok']['nev'] ?? null;
    if (is_string($name) && trim($name) !== '') {
        return trim($name);
    }

    // A tanárok.js TEACHER_NAMES blokkja pótolja, ha az adatbázisban nincs név.
    if (function_exists('ticky_source_teacher_names')) {
        $names = ticky_source_teacher_names();
        return $names[ticky_view_row_teacher($row)] ?? null;
    }

    return null;
}

function ticky_view_row_room(array $row): string
{
    return trim((string) ($row['termek']['terem_szam'] ?? '?'));
}

function ticky_view_row_time(array $row, string $field): string
{
    return substr((string) ($row[$field] ?? ''), 0, 5);
}

// ─────────────────────────────────────────────────────────────────
// Csoportbontás
//
// Az importer az orarendek.csoport oszlopba háromféle számot ír:
//   - az osztály két felét ("1. csoport", "2. csoport"): fél-bontás;
//   - az angol/német nyelvi bontás csoportjait (1–4, néhol 5);
//   - más párhuzamos órák (géai, Szm, fakultációk) puszta sorszámát.
// A 3. és 4. csoport csak angol és német órán létezik. Máshol a sorszámot
// nem írjuk ki, és az osztály csoportjai – a "csak az 1. csoport" és a
// "2. csoport: lyukas óra" jelzés alapja – kizárólag a két fél.
// ─────────────────────────────────────────────────────────────────

/** Angol és német nyelv: csak ezeknél van 3. és 4. (nyelvi) csoport. */
const TICKY_VIEW_NYELVI_TANTARGYAK = ['any', 'nny'];

/** Egy idősáv csoportszámainak jelentése. */
const TICKY_VIEW_BONTAS_NINCS      = 'nincs';       // nincs csoportszám
const TICKY_VIEW_BONTAS_FEL        = 'fel';         // az osztály két fele (1., 2.)
const TICKY_VIEW_BONTAS_NYELVI     = 'nyelvi';      // angol/német csoportok (1–4)
const TICKY_VIEW_BONTAS_FELSOROLAS = 'felsorolas';  // párhuzamos órák sorszáma

/** Nyelvóra-e: "any", "nny" vagy ezek "any / nny" alakú párja. */
function ticky_view_is_language_subject(string $subject): bool
{
    $tokens = array_filter(
        array_map('trim', explode('/', $subject)),
        static fn(string $token): bool => $token !== ''
    );
    if ($tokens === []) {
        return false;
    }

    foreach ($tokens as $token) {
        if (!in_array(strtolower($token), TICKY_VIEW_NYELVI_TANTARGYAK, true)) {
            return false;
        }
    }

    return true;
}

/** Hordoz-e legalább egy sor importált csoportszámot. */
function ticky_view_rows_have_groups(array $rows): bool
{
    foreach ($rows as $row) {
        if (($row['csoport'] ?? null) !== null) {
            return true;
        }
    }

    return false;
}

/**
 * Egy idősáv csoportszámainak jelentése (TICKY_VIEW_BONTAS_*).
 *
 * @param array<int,int>    $numbers  a sávban előforduló csoportszámok
 * @param array<int,string> $subjects a csoportszámos sorok tantárgyai
 */
function ticky_view_slot_group_kind(array $numbers, array $subjects): string
{
    if ($numbers === []) {
        return TICKY_VIEW_BONTAS_NINCS;
    }
    if (max($numbers) <= 2) {
        return TICKY_VIEW_BONTAS_FEL;
    }
    if ($subjects === []) {
        return TICKY_VIEW_BONTAS_FELSOROLAS;
    }

    foreach ($subjects as $subject) {
        if (!ticky_view_is_language_subject($subject)) {
            return TICKY_VIEW_BONTAS_FELSOROLAS;
        }
    }

    return TICKY_VIEW_BONTAS_NYELVI;
}

/**
 * A csoportszámos sorok idősávonként: csoportszámok és tantárgyak.
 *
 * @return array<string,array{szamok:array<int,int>,tantargyak:array<int,string>}>
 */
function ticky_view_numbered_slots(array $rows): array
{
    $slots = [];
    foreach ($rows as $row) {
        if (($row['csoport'] ?? null) === null) {
            continue;
        }

        $key = (int) ($row['het_napja'] ?? 0) . '|'
            . ticky_view_row_time($row, 'kezdes') . '|'
            . ticky_view_row_time($row, 'vegzes');

        $slots[$key]['szamok'][(int) $row['csoport']] = (int) $row['csoport'];
        $slots[$key]['tantargyak'][] = (string) ($row['tantargy'] ?? '');
    }

    foreach ($slots as &$slot) {
        $slot['szamok'] = array_values($slot['szamok']);
        $slot['tantargyak'] = array_values(array_unique($slot['tantargyak']));
    }
    unset($slot);

    return $slots;
}

/**
 * Az osztály csoportjai: a fél-bontás csoportszámai (jellemzően [1, 2]).
 *
 * Elsődlegesen az importált adatból (orarendek.csoport); a nyelvi és a
 * felsorolásos sorszám nem osztálycsoport. Ha az osztálynak nincs
 * csoportadata, és a régi térkép használható (csoportadat nélküli, a
 * tanárok.js-ből készült verzió), a csoport_terkep.php-ra esünk vissza.
 *
 * @return array<int,int>
 */
function ticky_view_class_group_numbers(array $rows, string $class, bool $use_static_map = true): array
{
    if (ticky_view_rows_have_groups($rows)) {
        $halves = [];
        foreach (ticky_view_numbered_slots($rows) as $slot) {
            if (ticky_view_slot_group_kind($slot['szamok'], $slot['tantargyak']) === TICKY_VIEW_BONTAS_FEL) {
                foreach ($slot['szamok'] as $number) {
                    $halves[$number] = true;
                }
            }
        }

        $list = array_keys($halves);
        sort($list);
        return count($list) < 2 ? [] : $list;
    }

    if ($use_static_map && function_exists('ticky_csoport_osztaly_csoportszamok')) {
        $list = ticky_csoport_osztaly_csoportszamok($class);
        return count($list) < 2 ? [] : $list;
    }

    return [];
}

/**
 * Egy sorhoz tartozó csoportszám(ok).
 * Az importált érték az elsődleges; hiányában – ha szabad – a régi térkép.
 *
 * @return array<int,int> üres tömb = nincs csoportszám
 */
function ticky_view_row_groups(
    array $row,
    string $class,
    int $day,
    string $start,
    bool $use_static_map = true
): array {
    if (($row['csoport'] ?? null) !== null) {
        return [(int) $row['csoport']];
    }

    if ($use_static_map && function_exists('ticky_csoport_szam_tanarbol')) {
        return ticky_csoport_szam_tanarbol($class, $day, $start, ticky_view_row_teacher($row));
    }

    return [];
}

/**
 * Hordoz-e az aktív verzió importált csoportadatot.
 *
 * A csoport_terkep.php a RÉGI Excelből generált térkép. Egy új, Excelből
 * importált órarendnél elavult: egy egész osztályos órát például
 * "csak a 2. csoport"-nak mutatna. Ezért csak csoportadat nélküli verzióhoz
 * használható. Lekérdezési hibánál "van"-t felelünk: inkább ne legyen
 * címke, mint hogy rossz legyen.
 */
function ticky_view_active_version_has_groups(): bool
{
    $result = ticky_cache_lekerdez(
        'orarend:van_csoportadat',
        TICKY_CACHE_ORAREND_MP,
        static function (): array {
            $response = sb_request('GET', 'orarendek', null, [
                'aktiv'   => 'eq.true',
                'csoport' => 'not.is.null',
                'select'  => 'csoport',
                'limit'   => '1',
            ], 'anon');

            if (!$response['success'] || !is_array($response['data'])) {
                return []; // hiba: nem cache-eljük
            }

            return ['van_csoportadat' => $response['data'] !== []];
        }
    );

    return ($result['van_csoportadat'] ?? true) === true;
}

/** A régi csoporttérkép csak csoportadat nélküli aktív verzióhoz használható. */
function ticky_view_static_map_usable(array $class_rows): bool
{
    return !ticky_view_rows_have_groups($class_rows) && !ticky_view_active_version_has_groups();
}

// ─────────────────────────────────────────────────────────────────
// Osztály nézet
// ─────────────────────────────────────────────────────────────────

/**
 * Egy nap órái egy osztálynak, a tanarok_source.php-val azonos szerkezetben.
 *
 * @param array<int,int> $class_groups   az osztály csoportjai (a két fél)
 * @param bool           $use_static_map szabad-e a régi csoporttérkép
 */
function ticky_view_class_day_lessons(
    array $rows,
    string $class,
    int $day,
    array $class_groups,
    bool $use_static_map = true
): array {
    // Ha az osztálynak van importált csoportadata, a csoport nélküli sor az
    // egész osztályé – a régi térkép ilyenkor már nem érvényes.
    $use_static_map = $use_static_map && !ticky_view_rows_have_groups($rows);

    $slots = [];

    foreach ($rows as $row) {
        if ((int) ($row['het_napja'] ?? 0) !== $day) {
            continue;
        }

        $start = ticky_view_row_time($row, 'kezdes');
        $end   = ticky_view_row_time($row, 'vegzes');
        $key   = $start . '_' . $end;

        if (!isset($slots[$key])) {
            $slots[$key] = [
                'kezdes'               => $start,
                'vegzes'               => $end,
                'ora_sorszam'          => $row['ora_sorszam'] ?? null,
                'csoportok'            => [],
                'jelenlevo'            => [],
                'szamozott_tantargyak' => [],
                'ismeretlen'           => false,
            ];
        }

        $group = [
            'tanar'     => ticky_view_row_teacher($row),
            'tanar_nev' => ticky_view_row_teacher_name($row),
            'osztaly'   => $class,
            'terem'     => ticky_view_row_room($row),
            'tantargy'  => (string) ($row['tantargy'] ?? ''),
        ];

        if (ticky_view_group_exists($slots[$key]['csoportok'], $group)) {
            continue;
        }

        $numbers = ticky_view_row_groups($row, $class, $day, $start, $use_static_map);
        if ($numbers === []) {
            $slots[$key]['ismeretlen'] = true;
        } else {
            $group['csoport_szam'] = count($numbers) === 1 ? (int) $numbers[0] : $numbers;
            foreach ($numbers as $number) {
                $slots[$key]['jelenlevo'][(int) $number] = true;
            }
            $slots[$key]['szamozott_tantargyak'][] = $group['tantargy'];
        }

        $slots[$key]['csoportok'][] = $group;
    }

    ksort($slots);

    $lessons = [];
    foreach ($slots as $slot) {
        $lessons[] = ticky_view_finalize_class_slot($slot, $class_groups);
    }

    return $lessons;
}

/** Már felvettük ezt a (tanár, terem, tantárgy) hármast ebben a sávban? */
function ticky_view_group_exists(array $groups, array $candidate): bool
{
    foreach ($groups as $existing) {
        if (
            $existing['tanar'] === $candidate['tanar']
            && $existing['terem'] === $candidate['terem']
            && $existing['tantargy'] === $candidate['tantargy']
        ) {
            return true;
        }
    }

    return false;
}

/** Egy idősáv lezárása: aggregált mezők, csoportcímkék, részleges/lyukas jelzés. */
function ticky_view_finalize_class_slot(array $slot, array $class_groups): array
{
    $groups = $slot['csoportok'];

    $present = array_keys($slot['jelenlevo']);
    sort($present);

    $kind = ticky_view_slot_group_kind($present, $slot['szamozott_tantargyak'] ?? []);

    // Részleges csoport CSAK fél-bontásnál, ha minden alóra csoportja ismert,
    // az osztálynak két fele van, és nincs mind jelen. A hiányzó félnek ez
    // lyukas óra (az Excel csoportlapján világos cella).
    $partial = [];
    $missing = [];
    if (
        $kind === TICKY_VIEW_BONTAS_FEL
        && !$slot['ismeretlen']
        && count($class_groups) > 1
        && count($present) < count($class_groups)
    ) {
        $partial = $present;
        $missing = array_values(array_diff($class_groups, $present));
    }

    // Ha pontosan egy fél van jelen, a szám nélküli alórákat is hozzá kötjük.
    if ($kind === TICKY_VIEW_BONTAS_FEL && count($present) === 1) {
        foreach ($groups as &$group) {
            if (!isset($group['csoport_szam'])) {
                $group['csoport_szam'] = (int) $present[0];
            }
        }
        unset($group);
    }

    // Sorszám szerinti sorrend; a felsorolásnál is ez az Excel sorrendje.
    usort($groups, static function (array $left, array $right): int {
        $a = is_array($left['csoport_szam'] ?? null) ? min($left['csoport_szam']) : ($left['csoport_szam'] ?? 999);
        $b = is_array($right['csoport_szam'] ?? null) ? min($right['csoport_szam']) : ($right['csoport_szam'] ?? 999);
        return $a <=> $b;
    });

    // Nem nyelvi párhuzamos órák (géai, Szm, fakultáció): a sorszám csak
    // felsorolás, nem csoport – nem írjuk ki "3. csoport"-ként.
    if ($kind === TICKY_VIEW_BONTAS_FELSOROLAS) {
        foreach ($groups as &$group) {
            unset($group['csoport_szam']);
        }
        unset($group);
    }

    $rooms = $teachers = $subjects = [];
    foreach ($groups as $group) {
        if (!in_array($group['terem'], $rooms, true)) {
            $rooms[] = $group['terem'];
        }
        if (!in_array($group['tanar'], $teachers, true)) {
            $teachers[] = $group['tanar'];
        }
        if ($group['tantargy'] !== '' && !in_array($group['tantargy'], $subjects, true)) {
            $subjects[] = $group['tantargy'];
        }
    }

    return [
        'kezdes'              => $slot['kezdes'],
        'vegzes'              => $slot['vegzes'],
        'ora_sorszam'         => $slot['ora_sorszam'],
        'is_csoport'          => count($groups) > 1,
        'terem'               => implode(' / ', $rooms),
        'tanar'               => implode(' / ', $teachers),
        'tanar_nev'           => count($groups) === 1 ? ($groups[0]['tanar_nev'] ?? null) : null,
        'tantargy'            => implode(' / ', $subjects),
        'csoportok'           => $groups,
        'reszleges_csoport'   => $partial !== [],
        'reszleges_csoportok' => $partial,
        'reszleges_szoveg'    => ($partial !== [] && function_exists('ticky_reszleges_szoveg'))
            ? ticky_reszleges_szoveg($partial) : '',
        'hianyzo_szoveg'      => osztaly_csoport_lyukas_szoveg($missing),
    ];
}


function ticky_view_class_day(string $requested_class, int $day): ?array
{
    $data = ticky_view_class_rows($requested_class);
    if ($data === null) {
        return null;
    }

    $class = $data['osztaly'];
    $use_static_map = ticky_view_static_map_usable($data['sorok']);

    return [
        'osztaly' => $class,
        'orak'    => ticky_view_class_day_lessons(
            $data['sorok'],
            $class,
            $day,
            ticky_view_class_group_numbers($data['sorok'], $class, $use_static_map),
            $use_static_map
        ),
    ];
}


function ticky_view_class_week(string $requested_class): ?array
{
    $data = ticky_view_class_rows($requested_class);
    if ($data === null) {
        return null;
    }

    $class = $data['osztaly'];
    $use_static_map = ticky_view_static_map_usable($data['sorok']);
    $class_groups = ticky_view_class_group_numbers($data['sorok'], $class, $use_static_map);

    $week = [];
    for ($day = 1; $day <= 5; $day++) {
        $lessons = ticky_view_class_day_lessons($data['sorok'], $class, $day, $class_groups, $use_static_map);
        if (function_exists('merge_consecutive_orak')) {
            $lessons = merge_consecutive_orak($lessons);
        }

        $week[] = ['nap' => $day, 'orak' => $lessons];
    }

    return ['osztaly' => $class, 'het' => $week];
}


function ticky_view_teacher_day_lessons(array $rows, int $day): array
{
    $slots = [];
    foreach ($rows as $row) {
        if ((int) ($row['het_napja'] ?? 0) !== $day) {
            continue;
        }

        $start = ticky_view_row_time($row, 'kezdes');
        $end   = ticky_view_row_time($row, 'vegzes');
        $key   = $start . '_' . $end;

        if (!isset($slots[$key])) {
            $slots[$key] = [
                'kezdes'      => $start,
                'vegzes'      => $end,
                'ora_sorszam' => $row['ora_sorszam'] ?? null,
                'csoportok'   => [],
            ];
        }

        $group = [
            'terem'    => ticky_view_row_room($row),
            'osztaly'  => trim((string) ($row['osztaly'] ?? '?')),
            'tantargy' => (string) ($row['tantargy'] ?? ''),
        ];

        $exists = false;
        foreach ($slots[$key]['csoportok'] as $existing) {
            if (
                $existing['terem'] === $group['terem']
                && $existing['osztaly'] === $group['osztaly']
                && $existing['tantargy'] === $group['tantargy']
            ) {
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $slots[$key]['csoportok'][] = $group;
        }
    }

    ksort($slots);

    $lessons = [];
    foreach ($slots as $slot) {
        $groups = $slot['csoportok'];
        $rooms = $classes = $subjects = [];

        foreach ($groups as $group) {
            if (!in_array($group['terem'], $rooms, true)) {
                $rooms[] = $group['terem'];
            }
            if (!in_array($group['osztaly'], $classes, true)) {
                $classes[] = $group['osztaly'];
            }
            if ($group['tantargy'] !== '' && !in_array($group['tantargy'], $subjects, true)) {
                $subjects[] = $group['tantargy'];
            }
        }

        $lessons[] = [
            'kezdes'      => $slot['kezdes'],
            'vegzes'      => $slot['vegzes'],
            'ora_sorszam' => $slot['ora_sorszam'],
            'tantargy'    => implode(' / ', $subjects),
            'is_csoport'  => count($groups) > 1,
            'terem'       => implode(' / ', $rooms),
            'osztaly'     => implode('/', $classes),
            'csoportok'   => $groups,
        ];
    }

    return $lessons;
}


function ticky_view_teacher_day(string $requested_teacher, int $day): ?array
{
    $data = ticky_view_teacher_rows($requested_teacher);
    if ($data === null) {
        return null;
    }

    return [
        'tanar'     => $data['tanar'],
        'tanar_nev' => $data['tanar_nev'],
        'orak'      => ticky_view_teacher_day_lessons($data['sorok'], $day),
    ];
}


function ticky_view_teacher_week_days(array $rows): array
{
    $week = [];
    for ($day = 1; $day <= 5; $day++) {
        $day_rows = array_values(array_filter(
            $rows,
            static fn(array $row): bool => (int) ($row['het_napja'] ?? 0) === $day
        ));

        $week[] = [
            'nap'    => $day,
            'orak'   => merge_consecutive_orak(ticky_view_teacher_day_lessons($day_rows, $day)),
            'lyukas' => ticky_tanar_lyukas_orak($day_rows),
        ];
    }

    return $week;
}


function ticky_view_teacher_week(string $requested_teacher): ?array
{
    $data = ticky_view_teacher_rows($requested_teacher);
    if ($data === null) {
        return null;
    }

    return [
        'tanar'     => $data['tanar'],
        'tanar_nev' => $data['tanar_nev'],
        'het'       => ticky_view_teacher_week_days($data['sorok']),
    ];
}
