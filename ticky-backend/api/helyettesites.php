<?php
// api/helyettesites.php


require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/tanarok_source.php';
require_once __DIR__ . '/../utils/orarend_nap_cache.php';
require_once __DIR__ . '/../utils/tanar_szakok.php';
require_once __DIR__ . '/../utils/helyettesites.php';

handle_cors(['GET', 'OPTIONS']);

const TICKY_HELYETTESITES_NAP_NEVEK = [1 => 'Hétfő', 2 => 'Kedd', 3 => 'Szerda', 4 => 'Csütörtök', 5 => 'Péntek'];

// ── Bemenet ─────────────────────────────────────────
$ma = mai_nap();
$nap_bemenet = $_GET['nap'] ?? '';
if ($nap_bemenet === '') {
    $nap = $ma >= 1 ? $ma : 1;
} elseif (is_string($nap_bemenet) && preg_match('/^[1-5]$/', $nap_bemenet) === 1) {
    $nap = (int) $nap_bemenet;
} else {
    json_error('Érvénytelen nap: 1 (hétfő) és 5 (péntek) között adható meg.', 400);
}

$hianyzo = null;
$hianyzo_bemenet = $_GET['hianyzo'] ?? '';
if ($hianyzo_bemenet !== '') {
    if (!is_string($hianyzo_bemenet)) {
        json_error('Érvénytelen tanár kód', 400);
    }
    $hianyzo = trim($hianyzo_bemenet);
    if (preg_match('/^[\p{L}\p{N}._-]{1,32}$/u', $hianyzo) !== 1) {
        json_error('Érvénytelen tanár kód', 400);
    }
}

// ── Adatok (mind cache-elve, közösek a többi végponttal) ──
$het_sorai = [];
for ($het_napja = 1; $het_napja <= 5; $het_napja++) {
    $het_sorai[$het_napja] = ticky_nap_orai($het_napja);
}
$tanarok = ticky_tanarok_mind();
$minden_sor = array_merge(...array_values($het_sorai));

if ($minden_sor === [] || $tanarok === []) {
    json_error('Az órarend most nem érhető el (még nincs publikált órarend, vagy az adatbázis nem válaszol).', 503);
}

$szakok_map  = ticky_tanar_szakok_map();
$kod_by_id   = ticky_tanar_kod_map($tanarok);
$terem_by_id = [];
foreach (ticky_termek_lista() as $terem) {
    if (isset($terem['id'])) {
        $terem_by_id[(string) $terem['id']] = (string) ($terem['terem_szam'] ?? '?');
    }
}

$profilok = ticky_tanar_profilok($minden_sor, $tanarok, $szakok_map);
if ($hianyzo !== null) {
    $hianyzo = ticky_tanar_kod_kanonikus($hianyzo, $tanarok) ?? $hianyzo;
}

if ($hianyzo !== null && !isset($profilok[$hianyzo])) {
    json_error('Ennek a tanárnak nincs órája a héten: ' . $hianyzo, 404);
}

$tabla = ticky_helyettesites_nap($het_sorai[$nap], $profilok, $kod_by_id, $terem_by_id, $hianyzo);

// A tanárok adatai egyszer, kód szerint; az óránkénti listák csak kódokat tartalmaznak.
$forras_nevek = function_exists('ticky_source_teacher_names') ? ticky_source_teacher_names() : [];
$tanarok_valasz = [];
foreach ($profilok as $kod => $profil) {
    $tanarok_valasz[$kod] = [
        'nev'     => $profil['nev'] ?? ($forras_nevek[$kod] ?? null),
        'szakok'  => $profil['szakok'],
        'targyak' => $profil['targyak'],
    ];
}

if ($tabla['hianyzo'] !== null) {
    $tabla['hianyzo']['nev'] = $tanarok_valasz[$hianyzo]['nev'];
}

json_response([
    'nap'             => $nap,
    'nap_neve'        => TICKY_HELYETTESITES_NAP_NEVEK[$nap],
    'ma'              => $ma,
    'szunet'          => ticky_aktiv_szunet_nev(),
    'szakok_elerheto' => $szakok_map !== [],
    'orak'            => $tabla['orak'],
    'tanarok'         => (object) $tanarok_valasz,
    'hianyzo'         => $tabla['hianyzo'],
]);
