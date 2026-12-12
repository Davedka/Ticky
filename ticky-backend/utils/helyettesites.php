<?php
// utils/helyettesites.php
// Helyettesítési segéd: ki melyik tanórában lyukas, és egy hiányzó tanár
// óráihoz kik a legjobb helyettesítő-jelöltek.
//
// Minden függvény tiszta (nem kérdez adatbázist): a hívó adja át az aznapi
// és a heti órarendsorokat. Így a rangsor teljesen tesztelhető.
//
// Rangsor (szakszerű helyettesítés): 1) szakos – az óra tantárgykódja szerepel
// a tanár szakjai vagy az általa tanított tárgyak között; 2) tanítja az
// osztályt; 3) egyéb. Az oldal csak rangsorol, a döntés a helyettesítést
// kiíróé.

require_once __DIR__ . '/lyukas_ora.php';
require_once __DIR__ . '/tanar_szakok.php';

const TICKY_INDOK_SZAKOS  = 'szakos';
const TICKY_INDOK_OSZTALY = 'osztaly';
const TICKY_INDOK_EGYEB   = 'egyeb';

/** Az indokok sorrendje a rangsorban (kisebb = előrébb). */
const TICKY_INDOK_SORREND = [
    TICKY_INDOK_SZAKOS  => 0,
    TICKY_INDOK_OSZTALY => 1,
    TICKY_INDOK_EGYEB   => 2,
];

/**
 * Egy tantárgy-címke kódjai. A közös címkéket (pl. "any / nny") perjel
 * mentén bontjuk; az ismétlődést kis-/nagybetűtől függetlenül szűrjük.
 *
 * @return array<int,string>
 */
function ticky_targy_tokenek(string $tantargy): array
{
    $tokenek = [];
    foreach (explode('/', $tantargy) as $resz) {
        $token = trim((string) preg_replace('/\s+/u', ' ', $resz));
        if ($token !== '') {
            $tokenek[mb_strtolower($token, 'UTF-8')] ??= $token;
        }
    }

    return array_values($tokenek);
}

/** @return array<string,true> kisbetűs halmaz */
function ticky_kisbetus_halmaz(array $ertekek): array
{
    $halmaz = [];
    foreach ($ertekek as $ertek) {
        $halmaz[mb_strtolower((string) $ertek, 'UTF-8')] = true;
    }

    return $halmaz;
}

/** @return array<string,string> tanar_id → tanárkód */
function ticky_tanar_kod_map(array $tanarok): array
{
    $map = [];
    foreach ($tanarok as $tanar) {
        $kod = trim((string) ($tanar['rovid_nev'] ?? ''));
        if ($kod !== '' && isset($tanar['id'])) {
            $map[(string) $tanar['id']] = $kod;
        }
    }

    return $map;
}

/** Természetes, kis-/nagybetűtől független rendezés (9.a < 10.c). */
function ticky_termeszetes_rendezes(array $ertekek): array
{
    $ertekek = array_values($ertekek);
    usort($ertekek, static fn($a, $b): int => strnatcasecmp((string) $a, (string) $b));

    return $ertekek;
}

/**
 * Tanár-profilok a heti órarendből: név, szakok, tanított tárgyak, osztályok.
 * Csak azok a tanárok kerülnek bele, akiknek a héten van órája.
 *
 * @param array<int,array>                    $het_sorai  a hét aktív sorai
 * @param array<int,array>                    $tanarok    id, rovid_nev, nev
 * @param array<string,array<int,string>>     $szakok_map tanárkód → szakok
 * @return array<string,array{nev:?string,szakok:array,targyak:array,osztalyok:array}>
 */
function ticky_tanar_profilok(array $het_sorai, array $tanarok, array $szakok_map): array
{
    $kod_by_id = ticky_tanar_kod_map($tanarok);

    $nev_by_kod = [];
    foreach ($tanarok as $tanar) {
        $kod = trim((string) ($tanar['rovid_nev'] ?? ''));
        $nev = trim((string) ($tanar['nev'] ?? ''));
        if ($kod !== '') {
            $nev_by_kod[$kod] = $nev === '' ? null : $nev;
        }
    }

    $targyak = $osztalyok = [];
    foreach ($het_sorai as $sor) {
        $kod = $kod_by_id[(string) ($sor['tanar_id'] ?? '')] ?? null;
        if ($kod === null) {
            continue;
        }

        $targyak[$kod] ??= [];
        $osztalyok[$kod] ??= [];
        foreach (ticky_targy_tokenek((string) ($sor['tantargy'] ?? '')) as $targy) {
            $targyak[$kod][mb_strtolower($targy, 'UTF-8')] ??= $targy;
        }
        $osztaly = trim((string) ($sor['osztaly'] ?? ''));
        if ($osztaly !== '') {
            $osztalyok[$kod][mb_strtolower($osztaly, 'UTF-8')] ??= $osztaly;
        }
    }

    $profilok = [];
    foreach ($targyak as $kod => $tanar_targyai) {
        $kod = (string) $kod;
        $profilok[$kod] = [
            'nev'       => $nev_by_kod[$kod] ?? null,
            'szakok'    => array_values($szakok_map[$kod] ?? []),
            'targyak'   => ticky_termeszetes_rendezes($tanar_targyai),
            'osztalyok' => ticky_termeszetes_rendezes($osztalyok[$kod] ?? []),
        ];
    }
    uksort($profilok, static fn($a, $b): int => strnatcasecmp((string) $a, (string) $b));

    return $profilok;
}

/**
 * Miért jó egy tanár helyettesítőnek erre az órára.
 *
 * @param array             $profil          ticky_tanar_profilok() egy eleme
 * @param array<int,string> $targy_tokenek   az óra tantárgykódjai
 * @param array<int,string> $osztalyok       az óra osztályai
 * @return string TICKY_INDOK_*
 */
function ticky_helyettesito_indok(array $profil, array $targy_tokenek, array $osztalyok): string
{
    $tanar_targyai = (array) ($profil['targyak'] ?? []);
    foreach ((array) ($profil['szakok'] ?? []) as $szak) {
        array_push($tanar_targyai, ...ticky_targy_tokenek((string) $szak));
    }

    if (array_intersect_key(ticky_kisbetus_halmaz($tanar_targyai), ticky_kisbetus_halmaz($targy_tokenek)) !== []) {
        return TICKY_INDOK_SZAKOS;
    }

    $tanar_osztalyai = ticky_kisbetus_halmaz((array) ($profil['osztalyok'] ?? []));
    if (array_intersect_key($tanar_osztalyai, ticky_kisbetus_halmaz($osztalyok)) !== []) {
        return TICKY_INDOK_OSZTALY;
    }

    return TICKY_INDOK_EGYEB;
}

/**
 * Tanárok rangsorolva egy órára: indok szerint, azon belül kód szerint.
 *
 * @param array<int,string> $kodok
 * @return array<int,array{kod:string,indok:string}>
 */
function ticky_helyettesitok_rangsorolva(array $kodok, array $profilok, array $targy_tokenek, array $osztalyok): array
{
    $lista = [];
    foreach ($kodok as $kod) {
        $lista[] = [
            'kod'   => (string) $kod,
            'indok' => ticky_helyettesito_indok($profilok[$kod] ?? [], $targy_tokenek, $osztalyok),
        ];
    }

    usort($lista, static fn(array $a, array $b): int =>
        (TICKY_INDOK_SORREND[$a['indok']] <=> TICKY_INDOK_SORREND[$b['indok']])
            ?: strnatcasecmp($a['kod'], $b['kod']));

    return $lista;
}

/**
 * Egy nap helyettesítési táblája.
 *
 * @param array<int,array>   $nap_sorai   a nap aktív sorai (tanar_id, terem_id, osztaly, tantargy, kezdes, vegzes, ora_sorszam)
 * @param array<string,array> $profilok   ticky_tanar_profilok() – csak a héten tanítók
 * @param array<string,string> $kod_by_id tanar_id → tanárkód
 * @param array<string,string> $terem_by_id terem_id → teremszám
 * @param string|null        $hianyzo     a hiányzó tanár kódja; null = nincs
 * @return array{orak:array,hianyzo:?array}
 */
function ticky_helyettesites_nap(
    array $nap_sorai,
    array $profilok,
    array $kod_by_id,
    array $terem_by_id,
    ?string $hianyzo
): array {
    $tanar_sorai = [];
    foreach ($nap_sorai as $sor) {
        $kod = $kod_by_id[(string) ($sor['tanar_id'] ?? '')] ?? null;
        if ($kod !== null && isset($profilok[$kod])) {
            $tanar_sorai[$kod][] = $sor;
        }
    }

    $foglalt = $lyukas = [];
    foreach ($tanar_sorai as $kod => $sorok) {
        foreach ($sorok as $sor) {
            foreach (ticky_sor_orai($sor) as $sorszam) {
                $foglalt[$kod][$sorszam] = true;
            }
        }
        foreach (ticky_tanar_lyukas_orak($sorok) as $ora) {
            $lyukas[$kod][$ora['ora_sorszam']] = true;
        }
    }

    $orak = [];
    foreach (ticky_csengetesi_rend() as $sorszam => $idopont) {
        $lyukas_lista = $kint_lista = [];
        foreach (array_keys($profilok) as $kod) {
            $kod = (string) $kod;
            if ($kod === $hianyzo || isset($foglalt[$kod][$sorszam])) {
                continue;
            }
            if (isset($lyukas[$kod][$sorszam])) {
                $lyukas_lista[] = $kod;
            } else {
                $kint_lista[] = $kod;
            }
        }

        $orak[$sorszam] = [
            'ora_sorszam' => $sorszam,
            'kezdes'      => $idopont['kezdes'],
            'vegzes'      => $idopont['vegzes'],
            'lyukas'      => $lyukas_lista,
            'nincs_bent'  => $kint_lista,
        ];
    }

    return [
        'orak'    => array_values($orak),
        'hianyzo' => $hianyzo === null ? null : [
            'kod'  => $hianyzo,
            'orak' => ticky_hianyzo_orai($tanar_sorai[$hianyzo] ?? [], $orak, $profilok, $terem_by_id),
        ],
    ];
}

/**
 * A hiányzó tanár órái tanóránként, rangsorolt helyettesítőkkel.
 *
 * @param array<int,array> $sorok    a hiányzó tanár aznapi sorai
 * @param array<int,array> $napi_orak tanóra-sorszám → lyukas / nincs_bent listák
 * @return array<int,array>
 */
function ticky_hianyzo_orai(array $sorok, array $napi_orak, array $profilok, array $terem_by_id): array
{
    $tanora_sorok_by_sorszam = [];
    foreach ($sorok as $sor) {
        foreach (ticky_sor_orai($sor) as $sorszam) {
            $tanora_sorok_by_sorszam[$sorszam][] = $sor;
        }
    }
    ksort($tanora_sorok_by_sorszam);

    $eredmeny = [];
    foreach ($tanora_sorok_by_sorszam as $sorszam => $tanora_sorai) {
        if (!isset($napi_orak[$sorszam])) {
            continue;
        }

        $osztalyok = $cimkek = $termek = $tokenek = [];
        foreach ($tanora_sorai as $sor) {
            $osztaly = trim((string) ($sor['osztaly'] ?? ''));
            $cimke   = trim((string) ($sor['tantargy'] ?? ''));
            $terem   = $terem_by_id[(string) ($sor['terem_id'] ?? '')] ?? '?';
            if ($osztaly !== '') {
                $osztalyok[$osztaly] = $osztaly;
            }
            if ($cimke !== '') {
                $cimkek[$cimke] = $cimke;
            }
            $termek[(string) $terem] = (string) $terem;
            array_push($tokenek, ...ticky_targy_tokenek($cimke));
        }

        $osztaly_lista = array_values($osztalyok);
        $ora = $napi_orak[$sorszam];
        $eredmeny[] = [
            'ora_sorszam' => $sorszam,
            'kezdes'      => $ora['kezdes'],
            'vegzes'      => $ora['vegzes'],
            'osztaly'     => implode(', ', $osztaly_lista),
            'tantargy'    => implode(' / ', $cimkek),
            'terem'       => implode(' / ', $termek),
            'jeloltek'    => ticky_helyettesitok_rangsorolva($ora['lyukas'], $profilok, $tokenek, $osztaly_lista),
            'nincs_bent'  => ticky_helyettesitok_rangsorolva($ora['nincs_bent'], $profilok, $tokenek, $osztaly_lista),
        ];
    }

    return $eredmeny;
}
