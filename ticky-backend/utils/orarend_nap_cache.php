<?php
// utils/orarend_nap_cache.php


require_once __DIR__ . '/../config/supabase.php';
require_once __DIR__ . '/valasz_cache.php';

function ticky_nap_orai(int $nap): array
{
    if ($nap < 1 || $nap > 5) {
        return [];
    }

    return ticky_cache_lekerdez(
        'orarend:nap:' . $nap,
        TICKY_CACHE_ORAREND_MP,
        static fn(): array => sb_get_all('orarendek', [
            'het_napja' => 'eq.' . $nap,
            'aktiv'     => 'eq.true',
            'select'    => 'id,terem_id,tanar_id,osztaly,tantargy,kezdes,vegzes,ora_sorszam,het_napja',
            'order'     => 'kezdes.asc',
        ])
    );
}


function ticky_tanarok_mind(): array
{
    return ticky_cache_lekerdez(
        'tanarok:id_rovid_nev',
        TICKY_CACHE_LISTA_MP,
        static fn(): array => sb_get('tanarok', ['select' => 'id,rovid_nev,nev'])
    );
}


function ticky_tanar_kod_kanonikus(string $kod, array $tanarok): ?string
{
    $kod = trim($kod);
    if ($kod === '') {
        return null;
    }

    $kisbetus = mb_strtolower($kod, 'UTF-8');
    $talalat  = null;
    foreach ($tanarok as $tanar) {
        $rovid = trim((string) ($tanar['rovid_nev'] ?? ''));
        if ($rovid === $kod) {
            return $rovid;
        }
        if ($talalat === null && $rovid !== '' && mb_strtolower($rovid, 'UTF-8') === $kisbetus) {
            $talalat = $rovid;
        }
    }

    return $talalat;
}

/**
 * A termek tábla teljes listája (52 sor), cache-elve.
 */
function ticky_termek_lista(): array
{
    $termek = ticky_cache_lekerdez(
        'termek:lista',
        TICKY_CACHE_LISTA_MP,
        static fn(): array => sb_get('termek', [
            'select' => 'id,terem_szam,emelet',
            'order'  => 'terem_szam.asc',
        ])
    );

    return is_array($termek) ? $termek : [];
}

/**
 * Egyetlen terem sora terem_szam alapján.
 *
 * A hívó nagybetűsíti a bemenetet, és az adatbázis is nagybetűs kódokat tárol,
 * ezért pontos egyezést keresünk – ugyanúgy, ahogy a korábbi eq. szűrő tette.
 *
 * @return array|null
 */
function ticky_terem_sor(string $terem_szam): ?array
{
    foreach (ticky_termek_lista() as $terem) {
        if ((string) ($terem['terem_szam'] ?? '') === $terem_szam) {
            return $terem;
        }
    }

    return null;
}
