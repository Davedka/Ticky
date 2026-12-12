<?php
// api/tanarok.php
// GET /api/tanarok – összes tanár listája
// GET /api/tanarok?szakok=1 – a szakokkal együtt (admin, helyettesítés).
//   A szakok külön, cache-elt lekérdezésből jönnek; ha a sql/004 még nincs
//   lefuttatva, minden tanárnál üres lista, és szakok_elerheto = false.

require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/tanarok_source.php';
require_once __DIR__ . '/../utils/valasz_cache.php';
require_once __DIR__ . '/../utils/tanar_szakok.php';

handle_cors(['GET', 'OPTIONS']);

$szakokkal = ($_GET['szakok'] ?? '') === '1';

// A tanárok listája ritkán változik, és minden oldalbetöltéskor kell.
$tanarok = ticky_cache_lekerdez('tanarok:nev_lista', TICKY_CACHE_LISTA_MP, static fn(): array => sb_get('tanarok', [
    'select' => 'rovid_nev,nev',
    'order'  => 'rovid_nev.asc',
]));

$source_names = function_exists('ticky_source_teacher_names') ? ticky_source_teacher_names() : [];
$merged = [];

foreach ($tanarok as $tanar) {
    $rovid = trim((string) ($tanar['rovid_nev'] ?? ''));
    if ($rovid === '') {
        continue;
    }

    $merged[$rovid] = [
        'rovid_nev' => $rovid,
        'nev' => $tanar['nev'] ?? ($source_names[$rovid] ?? null),
    ];
}

foreach ($source_names as $rovid => $nev) {
    if (!isset($merged[$rovid])) {
        $merged[$rovid] = [
            'rovid_nev' => $rovid,
            'nev' => $nev,
        ];
    } elseif (empty($merged[$rovid]['nev'])) {
        $merged[$rovid]['nev'] = $nev;
    }
}

$tanarok = array_values($merged);
usort($tanarok, static fn(array $left, array $right): int => strnatcasecmp($left['rovid_nev'], $right['rovid_nev']));

if (!$szakokkal) {
    json_response([
        'tanarok' => $tanarok,
        'count'   => count($tanarok),
    ]);
}

// Az oszlop megléte esetén a térképben minden tanár szerepel (üres listával is).
$szakok_map = ticky_tanar_szakok_map();
foreach ($tanarok as &$tanar) {
    $tanar['szakok'] = $szakok_map[$tanar['rovid_nev']] ?? [];
}
unset($tanar);

json_response([
    'tanarok'         => $tanarok,
    'count'           => count($tanarok),
    'szakok_elerheto' => $szakok_map !== [],
]);
