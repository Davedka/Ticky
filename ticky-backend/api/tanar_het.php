<?php
// api/tanar_het.php
// Egy tanár teljes hete (hétfő–péntek) a lyukas órákkal.
// GET /api/tanar/{kod}/het
//
// Válasz: { tanar, tanar_nev, het: [{nap, orak, lyukas}], szunet }
// A lyukas órákat ugyanaz a függvény számolja (utils/lyukas_ora.php), mint a
// helyettesítési oldalét, így a két nézet mindig egyezik.
require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/szunet.php';
require_once __DIR__ . '/../utils/tanarok_source.php';
require_once __DIR__ . '/../utils/orarend_view.php';
require_once __DIR__ . '/../utils/lyukas_ora.php';
require_once __DIR__ . '/../utils/orarend_nap_cache.php';

handle_cors(['GET', 'OPTIONS']);

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$params = match_route('/api/tanar/{kod}/het', $uri);
if ($params === false || empty($params['kod'])) {
    json_error('Hiányzó tanár kód', 400);
}

$kod = trim(urldecode((string) $params['kod']));
if (!preg_match('/^[\p{L}\p{N}._-]{1,32}$/u', $kod)) {
    json_error('Érvénytelen tanár kód', 400);
}
// A tárolt alak (pl. SZiÁ – a nagybetűs SZIÁ nem találná meg); ismeretlennél nagybetűs.
$kod = ticky_tanar_kod_kanonikus($kod, ticky_tanarok_mind()) ?? mb_strtoupper($kod, 'UTF-8');

// Szünet idején nincs órarend: üres hét + a szünet neve (mint az osztálynál).
$aktiv_szunet = ticky_aktiv_szunet_nev();
if ($aktiv_szunet !== null) {
    json_response(['tanar' => $kod, 'tanar_nev' => null, 'het' => [], 'szunet' => $aktiv_szunet]);
}

$source_teacher_names = function_exists('ticky_source_teacher_names') ? ticky_source_teacher_names() : [];

// ELSŐDLEGES: az aktív, publikált órarend az adatbázisból.
try {
    $result = ticky_view_teacher_week($kod);
    if ($result !== null) {
        json_response([
            'tanar'     => $result['tanar'],
            'tanar_nev' => $result['tanar_nev'] ?? ($source_teacher_names[$result['tanar']] ?? null),
            'het'       => $result['het'],
            'szunet'    => null,
        ]);
    }
} catch (\Throwable $e) {
    // Folytatás a tanárok.js tartalékkal
}

// MÁSODLAGOS: tanárok.js (amíg nincs publikált verzió). Naponként a napi
// tartalék-függvényt hívjuk, és ugyanúgy összevonunk, illetve lyukast számolunk.
try {
    $het = [];
    $tanar_nev = null;
    $van_ora = false;
    for ($nap = 1; $nap <= 5; $nap++) {
        $result = ticky_source_teacher_day_schedule($kod, $nap);
        $orak = $result['orak'] ?? [];
        $tanar_nev ??= $result['tanar_nev'] ?? null;
        $van_ora = $van_ora || $orak !== [];

        $het[] = [
            'nap'    => $nap,
            'orak'   => merge_consecutive_orak($orak),
            'lyukas' => ticky_tanar_lyukas_orak($orak),
        ];
    }

    if ($van_ora) {
        json_response([
            'tanar'     => $kod,
            'tanar_nev' => $tanar_nev ?? ($source_teacher_names[$kod] ?? null),
            'het'       => $het,
            'szunet'    => null,
        ]);
    }
} catch (\Throwable $e) {
    // Nincs tartalék adat
}

json_error('Nincs órarend ehhez a tanárhoz: ' . $kod, 404);
