<?php
// tests/php/helyettesites.test.php
// Helyettesítési segéd és a tanárok szakjai
// (utils/helyettesites.php, utils/tanar_szakok.php).
// Futtatás: php tests/php/helyettesites.test.php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/ticky-backend/utils/helyettesites.php';

$tests_run = 0;
$failures = [];

function test(string $name, callable $body): void
{
    global $tests_run, $failures;
    $tests_run++;
    try {
        $body();
        echo '  ok   – ' . $name . PHP_EOL;
    } catch (Throwable $error) {
        $failures[] = $name;
        echo '  HIBA – ' . $name . PHP_EOL . '         ' . $error->getMessage() . PHP_EOL;
    }
}

function assert_same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($message !== '' ? $message . ' – ' : '')
            . 'várt: ' . json_encode($expected, JSON_UNESCAPED_UNICODE)
            . ', kapott: ' . json_encode($actual, JSON_UNESCAPED_UNICODE));
    }
}

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// ─── Fixtúra ─────────────────────────────────────────────────────────
// Kedd (2. nap):
//   AB: 1. óra 9.a mt, 4. óra 9.b mt          → lyukas: 2., 3.
//   CD: 2. óra 9.a any / nny, 3. óra 10.c fi  → nincs lyukas
//   EF: 1. óra 10.c dk, 5. óra 11.a dk        → lyukas: 2., 3., 4.
//   IJ: kedden nincs órája (csak szerdán)
// GH: egész héten nincs órája → sehol sem szerepelhet.

function sor(int $tanar_id, int $nap, int $sorszam, string $osztaly, string $tantargy, int $terem_id): array
{
    $rend = ticky_csengetesi_rend();

    return [
        'tanar_id'    => $tanar_id,
        'terem_id'    => $terem_id,
        'het_napja'   => $nap,
        'ora_sorszam' => $sorszam,
        'kezdes'      => $rend[$sorszam]['kezdes'] . ':00',
        'vegzes'      => $rend[$sorszam]['vegzes'] . ':00',
        'osztaly'     => $osztaly,
        'tantargy'    => $tantargy,
    ];
}

function het_sorai(): array
{
    return [
        sor(1, 2, 1, '9.a', 'mt', 10),
        sor(1, 2, 4, '9.b', 'mt', 10),
        sor(2, 2, 2, '9.a', 'any / nny', 11),
        sor(2, 2, 3, '10.c', 'fi', 11),
        sor(2, 3, 1, '9.b', 'mt', 10),
        sor(3, 2, 1, '10.c', 'dk', 11),
        sor(3, 2, 5, '11.a', 'dk', 11),
        sor(5, 3, 2, '9.a', 'tö.', 10),
    ];
}

function tanarok(): array
{
    return [
        ['id' => 1, 'rovid_nev' => 'AB', 'nev' => 'Alfa Béla'],
        ['id' => 2, 'rovid_nev' => 'CD', 'nev' => 'Cecil Dóra'],
        ['id' => 3, 'rovid_nev' => 'EF', 'nev' => null],
        ['id' => 4, 'rovid_nev' => 'GH', 'nev' => 'Gábor Hanna'],
        ['id' => 5, 'rovid_nev' => 'IJ', 'nev' => 'Ida János'],
    ];
}

function profilok(): array
{
    return ticky_tanar_profilok(het_sorai(), tanarok(), ['AB' => ['nny'], 'GH' => ['mt']]);
}

function kedd(?string $hianyzo = null): array
{
    $kedd = array_values(array_filter(het_sorai(), static fn(array $sor): bool => $sor['het_napja'] === 2));

    return ticky_helyettesites_nap(
        $kedd,
        profilok(),
        ticky_tanar_kod_map(tanarok()),
        [10 => '101', 11 => '210'],
        $hianyzo
    );
}

/** Egy tanóra listái a napi táblából. */
function tanora(array $nap, int $sorszam): array
{
    foreach ($nap['orak'] as $ora) {
        if ($ora['ora_sorszam'] === $sorszam) {
            return $ora;
        }
    }

    throw new RuntimeException('nincs ilyen tanóra: ' . $sorszam);
}

echo PHP_EOL . 'Tantárgy-tokenek' . PHP_EOL;

test('közös címke bontása', function (): void {
    assert_same(['any', 'nny'], ticky_targy_tokenek('any / nny'));
});

test('a pont a kód része marad', function (): void {
    assert_same(['tö.'], ticky_targy_tokenek(' tö. '));
});

test('kis-/nagybetűtől független egyediség, az első írásmód marad', function (): void {
    assert_same(['Szm'], ticky_targy_tokenek('Szm / szm'));
    assert_same([], ticky_targy_tokenek(' / '));
});

echo PHP_EOL . 'Szakok normalizálása' . PHP_EOL;

test('vesszős szöveg és tömb egyaránt', function (): void {
    assert_same(['szakok' => ['mt', 'fi'], 'hiba' => null], ticky_szakok_normalizal(' mt ,fi'));
    assert_same(['szakok' => ['mt', 'fi'], 'hiba' => null], ticky_szakok_normalizal(['mt', 'fi']));
});

test('üres elemek, szóközök, duplikátumok', function (): void {
    assert_same(
        ['szakok' => ['magyar nyelv', 'mt'], 'hiba' => null],
        ticky_szakok_normalizal('magyar   nyelv, , mt, MT, Magyar nyelv')
    );
});

test('üres bemenet: nincs szak', function (): void {
    assert_same(['szakok' => [], 'hiba' => null], ticky_szakok_normalizal(''));
    assert_same(['szakok' => [], 'hiba' => null], ticky_szakok_normalizal(null));
    assert_same(['szakok' => [], 'hiba' => null], ticky_szakok_normalizal([]));
});

test('tiltott karakter → hiba', function (): void {
    $eredmeny = ticky_szakok_normalizal('mt, <script>');
    assert_same([], $eredmeny['szakok']);
    assert_true(is_string($eredmeny['hiba']) && $eredmeny['hiba'] !== '', 'hibaüzenet kell');
});

test('41 karakteres szak → hiba, 40 még jó', function (): void {
    assert_same(null, ticky_szakok_normalizal(str_repeat('á', 40))['hiba']);
    assert_true(ticky_szakok_normalizal(str_repeat('á', 41))['hiba'] !== null, '41 karakter túl hosszú');
});

test('31 szak → hiba, 30 még jó (a mostani órarendben is van 20 tárgyat tanító tanár)', function (): void {
    $harminc = array_map(static fn(int $i): string => 'szak' . $i, range(1, 30));
    assert_same(30, count(ticky_szakok_normalizal($harminc)['szakok']));
    assert_true(ticky_szakok_normalizal([...$harminc, 'szak31'])['hiba'] !== null, '31 szak túl sok');
});

test('rossz típus → hiba', function (): void {
    assert_true(ticky_szakok_normalizal(12)['hiba'] !== null, 'szám nem jó');
    assert_true(ticky_szakok_normalizal(['mt', 5])['hiba'] !== null, 'nem szöveg elem');
    assert_true(ticky_szakok_normalizal(['a' => 'mt'])['hiba'] !== null, 'asszociatív tömb nem jó');
});

test('adatbázis-sorokból: csak érvényes szöveges szakok', function (): void {
    $map = ticky_tanar_szakok_map_sorokbol([
        ['rovid_nev' => 'AB', 'szakok' => ['mt', ' fi ', 7]],
        ['rovid_nev' => 'CD', 'szakok' => null],
        ['rovid_nev' => '', 'szakok' => ['mt']],
    ]);
    assert_same(['AB' => ['mt', 'fi'], 'CD' => []], $map);
});

echo PHP_EOL . 'Admin tanár-módosítás' . PHP_EOL;

test('csak a megadott mezők kerülnek a módosításba', function (): void {
    assert_same(['update' => ['szakok' => ['mt']], 'hiba' => null], ticky_admin_tanar_frissites(['kod' => 'AB', 'szakok' => 'mt']));
    assert_same(['update' => ['nev' => 'Alfa Béla'], 'hiba' => null], ticky_admin_tanar_frissites(['nev' => ' Alfa Béla ']));
});

test('üres név → null (törlés), hiányzó mezők → hiba', function (): void {
    assert_same(['update' => ['nev' => null], 'hiba' => null], ticky_admin_tanar_frissites(['nev' => '']));
    assert_true(ticky_admin_tanar_frissites(['kod' => 'AB'])['hiba'] !== null, 'nincs mit módosítani');
});

test('rossz típusú név vagy hibás szak → hiba, nincs módosítás', function (): void {
    assert_same([], ticky_admin_tanar_frissites(['nev' => ['x']])['update']);
    assert_same([], ticky_admin_tanar_frissites(['nev' => 'Jó Név', 'szakok' => '<b>'])['update']);
});

echo PHP_EOL . 'Tanár-profilok' . PHP_EOL;

test('csak a héten tanító tanárok, kód szerint rendezve', function (): void {
    assert_same(['AB', 'CD', 'EF', 'IJ'], array_keys(profilok()));
});

test('profil: név, szakok, tanított tárgyak, osztályok', function (): void {
    $profilok = profilok();
    assert_same(
        ['nev' => 'Cecil Dóra', 'szakok' => [], 'targyak' => ['any', 'fi', 'mt', 'nny'], 'osztalyok' => ['9.a', '9.b', '10.c']],
        $profilok['CD']
    );
    assert_same(['nny'], $profilok['AB']['szakok']);
    assert_same(null, $profilok['EF']['nev']);
});

echo PHP_EOL . 'Helyettesítő indoka' . PHP_EOL;

test('szakos a szak alapján (a szak is bontható)', function (): void {
    $profil = ['szakok' => ['Any/Nny'], 'targyak' => [], 'osztalyok' => []];
    assert_same('szakos', ticky_helyettesito_indok($profil, ['nny'], ['9.a']));
});

test('szakos a tanított tárgy alapján', function (): void {
    $profil = ['szakok' => [], 'targyak' => ['mt'], 'osztalyok' => []];
    assert_same('szakos', ticky_helyettesito_indok($profil, ['MT'], ['9.a']));
});

test('tanítja az osztályt', function (): void {
    $profil = ['szakok' => ['fi'], 'targyak' => ['fi'], 'osztalyok' => ['9.a']];
    assert_same('osztaly', ticky_helyettesito_indok($profil, ['mt'], ['9.a']));
});

test('egyéb', function (): void {
    $profil = ['szakok' => [], 'targyak' => ['dk'], 'osztalyok' => ['11.a']];
    assert_same('egyeb', ticky_helyettesito_indok($profil, ['mt'], ['9.a']));
});

echo PHP_EOL . 'Napi tábla' . PHP_EOL;

test('minden tanóra szerepel, a csengetési rend szerint', function (): void {
    assert_same([1, 2, 3, 4, 5, 6, 7, 8], array_column(kedd()['orak'], 'ora_sorszam'));
    assert_same('09:15', tanora(kedd(), 3)['kezdes']);
});

test('lyukas: csak az első és utolsó óra között', function (): void {
    $nap = kedd();
    assert_same([], tanora($nap, 1)['lyukas']);
    assert_same(['AB', 'EF'], tanora($nap, 2)['lyukas']);
    assert_same(['AB', 'EF'], tanora($nap, 3)['lyukas']);
    assert_same(['EF'], tanora($nap, 4)['lyukas']);
    assert_same([], tanora($nap, 5)['lyukas']);
});

test('nincs bent: még nem kezdett, már végzett, vagy aznap nincs órája', function (): void {
    $nap = kedd();
    assert_same(['CD', 'IJ'], tanora($nap, 1)['nincs_bent']);
    assert_same(['IJ'], tanora($nap, 2)['nincs_bent']);
    assert_same(['CD', 'IJ'], tanora($nap, 4)['nincs_bent']);
    assert_same(['AB', 'CD', 'EF', 'IJ'], tanora($nap, 8)['nincs_bent']);
});

test('a héten nem tanító tanár sehol sem szerepel', function (): void {
    foreach (kedd()['orak'] as $ora) {
        assert_true(!in_array('GH', [...$ora['lyukas'], ...$ora['nincs_bent']], true), 'GH nem szerepelhet');
    }
});

test('hiányzó nélkül nincs hiányzó-blokk', function (): void {
    assert_same(null, kedd()['hianyzo']);
});

echo PHP_EOL . 'Hiányzó tanár helyettesítése' . PHP_EOL;

test('a hiányzó órái tanóránként, osztállyal, tárggyal, teremmel', function (): void {
    $hianyzo = kedd('CD')['hianyzo'];
    assert_same('CD', $hianyzo['kod']);
    assert_same([2, 3], array_column($hianyzo['orak'], 'ora_sorszam'));
    assert_same('9.a', $hianyzo['orak'][0]['osztaly']);
    assert_same('any / nny', $hianyzo['orak'][0]['tantargy']);
    assert_same('210', $hianyzo['orak'][0]['terem']);
});

test('rangsor: szakos előre, aztán osztály, aztán egyéb', function (): void {
    $orak = kedd('CD')['hianyzo']['orak'];
    // 2. óra (9.a, any / nny): AB szakja nny → szakos; EF egyéb.
    assert_same(
        [['kod' => 'AB', 'indok' => 'szakos'], ['kod' => 'EF', 'indok' => 'egyeb']],
        $orak[0]['jeloltek']
    );
    // 3. óra (10.c, fi): EF tanítja a 10.c-t → osztály; AB egyéb.
    assert_same(
        [['kod' => 'EF', 'indok' => 'osztaly'], ['kod' => 'AB', 'indok' => 'egyeb']],
        $orak[1]['jeloltek']
    );
});

test('a nincs bent lista is rangsorolt, és nem tartalmazza a hiányzót', function (): void {
    $orak = kedd('CD')['hianyzo']['orak'];
    assert_same([['kod' => 'IJ', 'indok' => 'osztaly']], $orak[0]['nincs_bent']);
});

test('a szakosság a tanított tárgyból is jön (nincs bent lista)', function (): void {
    // AB 4. órája (9.b, mt): CD szerdán mt-t tanít a 9.b-nek → szakos.
    $ora = kedd('AB')['hianyzo']['orak'][1];
    assert_same(4, $ora['ora_sorszam']);
    assert_same([['kod' => 'EF', 'indok' => 'egyeb']], $ora['jeloltek']);
    assert_same(['kod' => 'CD', 'indok' => 'szakos'], $ora['nincs_bent'][0]);
});

test('a hiányzó a napi lyukas-listákból is kimarad', function (): void {
    $nap = kedd('AB');
    assert_same(['EF'], tanora($nap, 2)['lyukas']);
    assert_true(!in_array('AB', tanora($nap, 8)['nincs_bent'], true), 'AB hiányzik, nem lehet bent sem');
});

test('a hiányzó tanárnak aznap nincs órája → üres lista', function (): void {
    assert_same([], kedd('IJ')['hianyzo']['orak']);
});

test('az épp tanító tanár sosem jelölt', function (): void {
    // EF 1. órája: AB ekkor tanít, CD még nincs bent.
    $ora = kedd('EF')['hianyzo']['orak'][0];
    assert_same([], $ora['jeloltek']);
    assert_same(['CD', 'IJ'], array_column($ora['nincs_bent'], 'kod'));
});

echo PHP_EOL;
if ($failures !== []) {
    echo count($failures) . ' teszt elbukott a(z) ' . $tests_run . ' közül.' . PHP_EOL;
    exit(1);
}

echo 'Mind a(z) ' . $tests_run . ' teszt sikeres.' . PHP_EOL;
