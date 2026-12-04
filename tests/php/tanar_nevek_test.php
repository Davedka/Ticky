<?php
// tests/php/tanarnevek.test.php
// A tanárok.js TEACHER_NAMES tartalék névlistája a 2026. decemberi aSc órarend szerint.
// (Az oldal elsődlegesen az adatbázis tanarok.nev mezőjét használja – lásd
// ticky-backend/sql/003_tanarnevek_2026_12.sql –, ez a lista csak tartalék.)
// Futtatás: php tests/php/tanarnevek.test.php

declare(strict_types=1);

$backend = dirname(__DIR__, 2) . '/ticky-backend';
require_once $backend . '/utils/tanarok_source.php';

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

/** A 2026. decemberi tanári PDF neve ↔ az osztály PDF kódja, az órák egyezése alapján. */
const VARHATO = [
    'SZI' => 'Szemán István',                      // korábban: Szabó István
    'BUP' => 'Barkovánné Uzonyi Pálma Erzsébet',   // korábban: "Barkováné" elírással
    'BZ'  => 'Bócsi Zoltán',
    'KN'  => 'Kiss Nóra',
    'PUÁ' => 'Puskás Ádám',
    'VG'  => 'Varga Georgina Mónika',
    'VZS' => 'Varga Zsolt',
];

echo 'tanarnevek.test.php' . PHP_EOL;

test('a weboldal által olvasott tanárok.js (ticky-backend) nevei', static function (): void {
    $names = ticky_source_teacher_names();
    foreach (VARHATO as $code => $name) {
        assert_same($name, $names[$code] ?? null, $code);
    }
});

test('a gyökérben lévő tanárok.js (Node importer) ugyanezeket a neveket adja', static function (): void {
    $src = (string) file_get_contents(dirname(__DIR__, 2) . '/tanárok.js');
    $block = explode('}', explode('TEACHER_NAMES', $src, 2)[1], 2)[0];
    preg_match_all("/'([^']+)'\\s*:\\s*'([^']+)'/u", $block, $m, PREG_SET_ORDER);
    $names = [];
    foreach ($m as [, $code, $name]) {
        $names[$code] = $name;
    }
    foreach (VARHATO as $code => $name) {
        assert_same($name, $names[$code] ?? null, $code);
    }
});

test('egy név csak egy aktuális kódhoz tartozik (SZKÉ régi kód, de ugyanaz a személy)', static function (): void {
    $names = ticky_source_teacher_names();
    $codes_by_name = [];
    foreach ($names as $code => $name) {
        $codes_by_name[$name][] = $code;
    }
    foreach ($codes_by_name as $name => $codes) {
        if (count($codes) > 1) {
            sort($codes);
            assert_same(['SZI', 'SZKÉ'], $codes, 'csak a Szemán István-féle kódváltás megengedett: ' . $name);
        }
    }
});

echo PHP_EOL . $tests_run . ' teszt, ' . count($failures) . ' hiba' . PHP_EOL;
exit($failures === [] ? 0 : 1);
