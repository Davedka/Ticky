<?php
// tests/php/terem_nev.test.php
// Betűs (nem számozott) teremnevek az órarend importban: "Kt" (könyvtár), "ERŐ" (erőnléti terem).
// Futtatás: php tests/php/terem_nev.test.php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/ticky-backend/utils/timetable_validator.php';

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

echo 'terem_nev.test.php' . PHP_EOL;

test('ERŐ (erőnléti terem) terem, nem tanár', static function (): void {
    assert_same(true, ticky_timetable_is_room_token('ERŐ'));
    assert_same(false, ticky_timetable_is_teacher_token('ERŐ'));
});

test('a régi szabályok változatlanok', static function (): void {
    foreach (['204', 'K101', 'm17', 'T1', 'Kt'] as $room) {
        assert_same(true, ticky_timetable_is_room_token($room), $room);
    }
    foreach (['KT', 'ÉCS', 'KM', 'SZiÁ', 'Erő', 'erő'] as $notRoom) {
        assert_same(false, ticky_timetable_is_room_token($notRoom), $notRoom);
    }
    assert_same(true, ticky_timetable_is_teacher_token('ÉCS'));
});

test('csoport sor "1. ERŐ ÉCS" → terem ERŐ, tanár ÉCS, hiba nélkül', static function (): void {
    $issues = [];
    $cell = "csoportbontás\nÖv / eéáf\n1. ERŐ ÉCS\n2. K202 FEG";
    $result = ticky_timetable_parse_grid_cell($cell, 'teszt!A1', $issues);
    assert_same([], $issues, 'nincs hiba');
    $pairs = array_map(static fn(array $l): string => $l['terem'] . ' ' . $l['tanar'], $result['orak'] ?? $result);
    assert_same(true, in_array('ERŐ ÉCS', $pairs, true), 'ERŐ ÉCS pár megvan: ' . json_encode($pairs, JSON_UNESCAPED_UNICODE));
});

echo PHP_EOL . $tests_run . ' teszt, ' . count($failures) . ' hiba' . PHP_EOL;
exit($failures === [] ? 0 : 1);
