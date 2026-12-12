<?php
// tests/php/room_sort.test.php
// A termek fizikai bejárási sorrendje (utils/room_sort.php).
// Futtatás: php tests/php/room_sort.test.php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/ticky-backend/utils/room_sort.php';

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

/** A rendezett lista egy részének sorrendje (a többi elemet kihagyva). */
function order_of(array $sorted, array $only): array
{
    return array_values(array_filter($sorted, static fn(string $r): bool => in_array($r, $only, true)));
}

// A 2026. decemberi órarend összes, órával rendelkező terme – szándékosan összekeverve.
$rooms = ['133', 'T2', '101', 'ERŐ', '120', '25', 'm17', '1', '24', '122', '310', 'K108', '14',
          '126', 'K202', '19', '131', 'T1', '102', 'm22', '20', '128', '21', 'K314', '123', 'T3',
          '124', '125', '129', '130', '132', 'm18', '202', '301'];
$sorted = ticky_sort_rooms($rooms);

echo 'room_sort.test.php' . PHP_EOL;

test('a 25 után az új termek jönnek, és csak utánuk a 101', static function () use ($sorted): void {
    assert_same(
        ['24', '25', '120', '122', '123', '124', '125', '126', '128', '129', '130', '131', '132', '133', '101', '102'],
        order_of($sorted, ['24', '25', '120', '122', '123', '124', '125', '126', '128', '129', '130', '131', '132', '133', '101', '102'])
    );
});

test('az új termek számsorrendben, a még óra nélküli 121 és 127 is a helyén', static function (): void {
    assert_same(['120', '121', '122', '127', '133', '101'], ticky_sort_rooms(['101', '133', '127', '120', '122', '121']));
});

test('a régi sorrend nem változott (földszint → műhely → emeletek → kollégium → tornatermek)', static function () use ($sorted): void {
    assert_same(['1', '14', 'm17', 'm18', 'm22', '19', '20', '21', '24', '25'], order_of($sorted, ['1', '14', 'm17', 'm18', 'm22', '19', '20', '21', '24', '25']));
    assert_same(['101', '102', '202', '301', '310', 'K108', 'K202', 'K314', 'T1', 'T2', 'T3'],
        order_of($sorted, ['101', '102', '202', '301', '310', 'K108', 'K202', 'K314', 'T1', 'T2', 'T3']));
});

test('az ERŐ (erőnléti terem) a tornatermek mellett, a lista végén', static function () use ($sorted): void {
    assert_same(['T1', 'T2', 'T3', 'ERŐ'], array_slice($sorted, -4));
});

test('ismeretlen terem a lista végére kerül, nem a 25 és a 101 közé', static function (): void {
    assert_same(['25', '120', '101', 'T3', 'X9'], ticky_sort_rooms(['X9', '101', 'T3', '120', '25']));
});

test('a kis- és nagybetű nem számít (erő = ERŐ, M17 = m17)', static function (): void {
    assert_same(ticky_room_sort_index('ERŐ'), ticky_room_sort_index('erő'));
    assert_same(ticky_room_sort_index('m17'), ticky_room_sort_index('M17'));
});

test('a termek oldal tömbjeit (terem_szam mezővel) is ugyanígy rendezi', static function (): void {
    $rows = [['terem_szam' => '101'], ['terem_szam' => '120'], ['terem_szam' => '25']];
    assert_same(['25', '120', '101'], array_column(ticky_sort_rooms($rows), 'terem_szam'));
});

test('emelet szerinti csoportosításban az új termek külön csoportban, a műhely és az 1. emelet között', static function (): void {
    $sections = ticky_group_rooms_by_section(['101', '120', '133', '25', 'ERŐ', 'T1']);
    assert_same(['muhely', 'uj_termek', 'emelet_1', 'tornaterem'], array_keys($sections));
    assert_same(['120', '133'], $sections['uj_termek']['rooms']);
    assert_same(['T1', 'ERŐ'], $sections['tornaterem']['rooms']);
});

test('teremtípus: mind a 9 infós terem informatika', static function (): void {
    foreach (['1', '14', '209', '210', '211', '301', '303', '308', '310'] as $terem) {
        assert_same('informatika', ticky_room_type($terem), $terem);
    }
});

test('teremtípus: a műhely folyosó (m17–m22) és a 19–25 műhely, kis-/nagybetűtől és szóköztől függetlenül', static function (): void {
    foreach (['m17', 'M17', 'm22', '19', '20', '21', '24', '25', ' 25 '] as $terem) {
        assert_same('muhely', ticky_room_type($terem), $terem);
    }
});

test('teremtípus: minden más egyéb (tantermek, tornatermek, kollégium, ismeretlen)', static function (): void {
    foreach (['101', '102', '120', '22', 'T1', 'ERŐ', 'K101', 'Kt', '', 'm', 'mx1', '2100'] as $terem) {
        assert_same('egyeb', ticky_room_type($terem), $terem);
    }
});

test('a csoportosítás ugyanazt a műhely-szabályt használja (M17 is a műhely folyosón)', static function (): void {
    $sections = ticky_group_rooms_by_section(['M17', 'm22', '19', '25', '210']);
    assert_same(['M17', 'm22'], $sections['muhely_folyoso']['rooms']);
    assert_same(['19', '25'], $sections['muhely']['rooms']);
    assert_same(['210'], $sections['emelet_2']['rooms']);
});

test('a termek listája típust kap, a többi mező változatlan marad', static function (): void {
    $rows = ticky_rooms_with_type([
        ['terem_szam' => '210', 'allapot' => 'szabad'],
        ['terem_szam' => 'm17', 'allapot' => 'foglalt'],
        ['terem_szam' => '101', 'emelet' => 1],
        ['emelet' => null],
    ]);
    assert_same(['informatika', 'muhely', 'egyeb', 'egyeb'], array_column($rows, 'tipus'));
    assert_same(['terem_szam' => '210', 'allapot' => 'szabad', 'tipus' => 'informatika'], $rows[0]);
    assert_same(1, $rows[2]['emelet']);
});

echo PHP_EOL . $tests_run . ' teszt, ' . count($failures) . ' hiba' . PHP_EOL;
exit($failures === [] ? 0 : 1);
