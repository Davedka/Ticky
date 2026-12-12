<?php
// api/admin_tanar.php


require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../utils/valasz_cache.php';
require_once __DIR__ . '/../utils/tanar_szakok.php';
require_once __DIR__ . '/../utils/orarend_nap_cache.php';

if (!admin_can_see_ui()) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['hiba' => 'Bejelentkezés szükséges']);
    exit;
}

require_admin_api_request(['POST']);

// ── Body ────────────────────────────────────────────
$raw_body = file_get_contents('php://input') ?: '';
$body     = json_decode($raw_body, true);

if (!is_array($body)) {
    json_error('Érvénytelen JSON', 400);
}

$kod_bemenet = $body['kod'] ?? '';
if (!is_string($kod_bemenet) || trim($kod_bemenet) === '') {
    json_error('Hiányzó tanár kód', 400);
}

$kod = trim($kod_bemenet);
if (!preg_match('/^[\p{L}\p{N}._\-]{1,32}$/u', $kod)) {
    json_error('Érvénytelen tanár kód', 400);
}
// A tárolt alak (pl. SZiÁ): a nagybetűsített kód ezt a tanárt nem találná meg.
$kod = ticky_tanar_kod_kanonikus($kod, ticky_tanarok_mind()) ?? $kod;

$frissites = ticky_admin_tanar_frissites(array_intersect_key($body, ['nev' => true, 'szakok' => true]));
if ($frissites['hiba'] !== null) {
    json_error($frissites['hiba'], 400);
}

// ── Tanár ID keresés ────────────────────────────────
$tanarok = sb_get('tanarok', [
    'rovid_nev' => 'eq.' . $kod,
    'select'    => 'id,rovid_nev',
]);
// Pontos egyezés híján a korábbi, nagybetűs alak (pl. "kn" → "KN").
if (empty($tanarok) && mb_strtoupper($kod, 'UTF-8') !== $kod) {
    $kod = mb_strtoupper($kod, 'UTF-8');
    $tanarok = sb_get('tanarok', ['rovid_nev' => 'eq.' . $kod, 'select' => 'id,rovid_nev']);
}

if (empty($tanarok)) {
    json_error('Tanár nem található: ' . $kod, 404);
}

// ── Supabase PATCH ───────────────────────────────────
$valasz = sb_update('tanarok', $frissites['update'], ['id' => 'eq.' . $tanarok[0]['id']], 'service');

if (!$valasz['success']) {
    if (array_key_exists('szakok', $frissites['update']) && ticky_supabase_hianyzo_oszlop_hiba($valasz['error'])) {
        json_error('A szakok mentéséhez előbb futtasd le a sql/004_tanar_szakok.sql fájlt a Supabase SQL szerkesztőjében.', 409);
    }

    // A nyers adatbázis-hibát nem adjuk ki, csak a naplóba írjuk.
    error_log('admin_tanar: Supabase frissítési hiba (' . $kod . '): ' . substr((string) $valasz['error'], 0, 500));
    json_error('Nem sikerült menteni a tanár adatait. Próbáld újra később.', 502);
}

// A tanarok tábla cache-elve van a publikus végpontokon.
ticky_cache_urit();

json_response(array_merge(['ok' => true, 'kod' => $kod], $frissites['update']));
