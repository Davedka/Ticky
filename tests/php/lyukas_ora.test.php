<?php
// tests/php/lyukas_ora.test.php
// A tanári lyukas órák számítása (utils/lyukas_ora.php).
// Futtatás: php tests/php/lyukas_ora.test.php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/ticky-backend/utils/lyukas_ora.php';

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

/** Egy tanóra a csengetési rend szerinti időpontokkal (adatbázis-sor alakban). */
function ora(int $sorszam): array
{
    $rend = ticky_csengetesi_rend();

    return [
        'ora_sorszam' => $sorszam,
        'kezdes'      => $rend[$sorszam]['kezdes'] . ':00',
        'vegzes'      => $rend[$sorszam]['vegzes'] . ':00',
    ];
}

/** A lyukas órák sorszámai, az időpontok nélkül. */
function sorszamok(array $lyukas): array
{
    return array_map(static fn(array $ora): int => $ora['ora_sorszam'], $lyukas);
}

echo PHP_EOL . 'Csengetési rend' . PHP_EOL;

test('a csengetési rend 8 tanóra, sorszám szerint', function (): void {
    $rend = ticky_csengetesi_rend();

    assert_same([1, 2, 3, 4, 5, 6, 7, 8], array_keys($rend));
    assert_same(['kezdes' => '07:30', 'vegzes' => '08:10'], $rend[1]);
    assert_same(['kezdes' => '12:55', 'vegzes' => '13:35'], $rend[7]);
});

echo PHP_EOL . 'Egy sor tanórái' . PHP_EOL;

test('egy tanórás sor', function (): void {
    assert_same([3], ticky_sor_orai(ora(3)));
});

test('több tanórát átfogó sor (12:05–13:35 = 6. és 7. óra)', function (): void {
    assert_same([6, 7], ticky_sor_orai(['kezdes' => '12:05', 'vegzes' => '13:35']));
});

test('ismeretlen időpontnál az ora_sorszam dönt', function (): void {
    assert_same([4], ticky_sor_orai(['ora_sorszam' => 4, 'kezdes' => '10:20', 'vegzes' => '11:05']));
});

test('se időpont, se érvényes sorszám: nem helyezhető el', function (): void {
    assert_same([], ticky_sor_orai(['ora_sorszam' => 12, 'kezdes' => '15:00', 'vegzes' => '15:45']));
    assert_same([], ticky_sor_orai([]));
});

echo PHP_EOL . 'Lyukas órák' . PHP_EOL;

test('két óra között lyukas: 2. és 5. óra → 3. és 4. lyukas', function (): void {
    $lyukas = ticky_tanar_lyukas_orak([ora(2), ora(5)]);

    assert_same([3, 4], sorszamok($lyukas));
    assert_same(['ora_sorszam' => 3, 'kezdes' => '09:15', 'vegzes' => '10:00'], $lyukas[0]);
});

test('egyetlen óra: nincs lyukas', function (): void {
    assert_same([], ticky_tanar_lyukas_orak([ora(3)]));
});

test('nincs óra: nincs lyukas', function (): void {
    assert_same([], ticky_tanar_lyukas_orak([]));
});

test('az első óra előtti és az utolsó utáni szabad idő nem lyukas', function (): void {
    assert_same([], ticky_tanar_lyukas_orak([ora(3), ora(4)]));
});

test('csoportbontás: ugyanabban az órában két sor nem okoz lyukast', function (): void {
    assert_same([2], sorszamok(ticky_tanar_lyukas_orak([ora(1), ora(1), ora(3)])));
});

test('összevont dupla óra lefedi a közbülső tanórát', function (): void {
    $dupla = ['kezdes' => '08:20', 'vegzes' => '10:00'];   // 2. és 3. óra egy blokkban

    assert_same([4], sorszamok(ticky_tanar_lyukas_orak([ora(1), $dupla, ora(5)])));
});

test('az el nem helyezhető sor nem számít', function (): void {
    assert_same([2], sorszamok(ticky_tanar_lyukas_orak([ora(1), ['kezdes' => '?'], ora(3)])));
});

test('a bemenet sorrendje nem számít', function (): void {
    assert_same([2, 3, 5], sorszamok(ticky_tanar_lyukas_orak([ora(6), ora(1), ora(4)])));
});

echo PHP_EOL;
if ($failures !== []) {
    echo count($failures) . ' teszt elbukott a(z) ' . $tests_run . ' közül.' . PHP_EOL;
    exit(1);
}

echo 'Mind a(z) ' . $tests_run . ' teszt sikeres.' . PHP_EOL;
