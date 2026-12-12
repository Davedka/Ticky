<?php
// utils/lyukas_ora.php
// Egy tanár lyukas órái: az aznapi első és utolsó órája közé eső üres tanórák.
//
// Egyetlen helyen számoljuk, hogy a tanári nézet és a helyettesítési oldal
// biztosan ugyanazt mutassa. Az első óra előtti és az utolsó utáni szabad idő
// NEM lyukas óra: akkor a tanár jellemzően még nincs, vagy már nincs bent.
//
// A csengetési rend a helpers.php kanonikus táblázata – ugyanaz, amit az
// órarend-importer is kikényszerít, így az adatbázis sorai illeszkednek rá.

require_once __DIR__ . '/helpers.php';

/**
 * A tanórák sorszáma és időpontja, sorszám szerint rendezve.
 *
 * @return array<int,array{kezdes:string,vegzes:string}>
 */
function ticky_csengetesi_rend(): array
{
    static $rend = null;
    if ($rend !== null) {
        return $rend;
    }

    $vegek = array_flip(ticky_period_index_by_end());
    $rend = [];
    foreach (ticky_period_index_by_start() as $kezdes => $sorszam) {
        if (isset($vegek[$sorszam])) {
            $rend[(int) $sorszam] = ['kezdes' => (string) $kezdes, 'vegzes' => (string) $vegek[$sorszam]];
        }
    }
    ksort($rend);

    return $rend;
}

/**
 * Egy órarendsor (vagy összevont óra) által lefedett tanórák sorszáma.
 *
 * Elsősorban az időpontok döntenek, mert egy sor több tanórát is átfoghat
 * (pl. 12:05–13:35 = 6. és 7. óra). Ha az időpont nem illik a csengetési
 * rendre, az ora_sorszam; ha az sem érvényes, a sor nem helyezhető el.
 *
 * @return array<int,int>
 */
function ticky_sor_orai(array $sor): array
{
    $elso   = ticky_period_index_by_start()[substr((string) ($sor['kezdes'] ?? ''), 0, 5)] ?? null;
    $utolso = ticky_period_index_by_end()[substr((string) ($sor['vegzes'] ?? ''), 0, 5)] ?? null;
    if ($elso !== null && $utolso !== null && $utolso >= $elso) {
        return range((int) $elso, (int) $utolso);
    }

    $sorszam = filter_var($sor['ora_sorszam'] ?? null, FILTER_VALIDATE_INT);
    if ($sorszam !== false && isset(ticky_csengetesi_rend()[$sorszam])) {
        return [$sorszam];
    }

    return [];
}

/**
 * Egy tanár EGY napjának lyukas órái.
 *
 * @param array<int,array> $orak a tanár aznapi órái (adatbázis-sorok vagy összevont órák)
 * @return array<int,array{ora_sorszam:int,kezdes:string,vegzes:string}>
 */
function ticky_tanar_lyukas_orak(array $orak): array
{
    $foglalt = [];
    foreach ($orak as $ora) {
        if (!is_array($ora)) {
            continue;
        }
        foreach (ticky_sor_orai($ora) as $sorszam) {
            $foglalt[$sorszam] = true;
        }
    }

    if (count($foglalt) < 2) {
        return [];
    }

    $elso   = min(array_keys($foglalt));
    $utolso = max(array_keys($foglalt));

    $lyukas = [];
    foreach (ticky_csengetesi_rend() as $sorszam => $idopont) {
        if ($sorszam > $elso && $sorszam < $utolso && !isset($foglalt[$sorszam])) {
            $lyukas[] = [
                'ora_sorszam' => $sorszam,
                'kezdes'      => $idopont['kezdes'],
                'vegzes'      => $idopont['vegzes'],
            ];
        }
    }

    return $lyukas;
}
