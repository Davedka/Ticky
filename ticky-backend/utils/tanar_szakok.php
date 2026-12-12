<?php
// utils/tanar_szakok.php


require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/valasz_cache.php';

const TICKY_SZAK_MAX_DARAB  = 30;
const TICKY_SZAK_MAX_HOSSZ  = 40;
const TICKY_TANAR_NEV_MAX_HOSSZ = 120;


const TICKY_SZAK_MINTA = '/^[\p{L}\p{N} .\/+\-]+$/u';

function ticky_szakok_normalizal(mixed $bemenet): array
{
    if ($bemenet === null || $bemenet === '' || $bemenet === []) {
        return ['szakok' => [], 'hiba' => null];
    }

    if (is_string($bemenet)) {
        $elemek = explode(',', $bemenet);
    } elseif (is_array($bemenet) && array_is_list($bemenet)) {
        $elemek = $bemenet;
    } else {
        return ['szakok' => [], 'hiba' => 'A szakokat vesszővel elválasztott szövegként vagy listaként kell megadni.'];
    }

    $szakok = [];
    foreach ($elemek as $elem) {
        if (!is_string($elem)) {
            return ['szakok' => [], 'hiba' => 'Minden szak szöveg legyen.'];
        }

        $szak = trim((string) preg_replace('/\s+/u', ' ', $elem));
        if ($szak === '') {
            continue;
        }
        if (mb_strlen($szak, 'UTF-8') > TICKY_SZAK_MAX_HOSSZ) {
            return ['szakok' => [], 'hiba' => 'Egy szak legfeljebb ' . TICKY_SZAK_MAX_HOSSZ . ' karakter lehet.'];
        }
        if (preg_match(TICKY_SZAK_MINTA, $szak) !== 1) {
            return ['szakok' => [], 'hiba' => 'A szakban csak betű, szám, szóköz és . / + - szerepelhet.'];
        }

        $szakok[mb_strtolower($szak, 'UTF-8')] ??= $szak;
    }

    if (count($szakok) > TICKY_SZAK_MAX_DARAB) {
        return ['szakok' => [], 'hiba' => 'Legfeljebb ' . TICKY_SZAK_MAX_DARAB . ' szak adható meg.'];
    }

    return ['szakok' => array_values($szakok), 'hiba' => null];
}

function ticky_admin_tanar_frissites(array $body): array
{
    $update = [];

    if (array_key_exists('nev', $body)) {
        if ($body['nev'] !== null && !is_string($body['nev'])) {
            return ['update' => [], 'hiba' => 'A név szöveg legyen.'];
        }

        $nev = trim((string) $body['nev']);
        if (mb_strlen($nev, 'UTF-8') > TICKY_TANAR_NEV_MAX_HOSSZ) {
            return ['update' => [], 'hiba' => 'A név legfeljebb ' . TICKY_TANAR_NEV_MAX_HOSSZ . ' karakter lehet.'];
        }
        $update['nev'] = $nev === '' ? null : $nev;
    }

    if (array_key_exists('szakok', $body)) {
        $eredmeny = ticky_szakok_normalizal($body['szakok']);
        if ($eredmeny['hiba'] !== null) {
            return ['update' => [], 'hiba' => $eredmeny['hiba']];
        }
        $update['szakok'] = $eredmeny['szakok'];
    }

    if ($update === []) {
        return ['update' => [], 'hiba' => 'Nincs módosítandó adat (név vagy szakok).'];
    }

    return ['update' => $update, 'hiba' => null];
}


function ticky_tanar_szakok_map_sorokbol(array $sorok): array
{
    $map = [];
    foreach ($sorok as $sor) {
        $kod = trim((string) ($sor['rovid_nev'] ?? ''));
        if ($kod === '') {
            continue;
        }

        $szakok = [];
        foreach ((array) ($sor['szakok'] ?? []) as $szak) {
            if (!is_string($szak) || trim($szak) === '') {
                continue;
            }
            $szakok[mb_strtolower(trim($szak), 'UTF-8')] ??= trim($szak);
        }
        $map[$kod] = array_values($szakok);
    }

    return $map;
}


function ticky_tanar_szakok_map(): array
{
    $sorok = ticky_cache_lekerdez(
        'tanarok:szakok',
        TICKY_CACHE_LISTA_MP,
        static fn(): array => sb_get('tanarok', ['select' => 'rovid_nev,szakok'])
    );

    return ticky_tanar_szakok_map_sorokbol(is_array($sorok) ? $sorok : []);
}

/**
 * A PostgREST hibaválasza arról szól-e, hogy a szakok oszlop hiányzik
 * (a sql/004 migráció még nincs lefuttatva).
 */
function ticky_supabase_hianyzo_oszlop_hiba(mixed $valasz): bool
{
    $adat = is_string($valasz) ? json_decode($valasz, true) : $valasz;
    if (!is_array($adat)) {
        return false;
    }

    return in_array((string) ($adat['code'] ?? ''), ['PGRST204', '42703'], true);
}
