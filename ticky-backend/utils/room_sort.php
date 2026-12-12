<?php
// utils/room_sort.php
// Fizikai bejárási sorrend a termekhez.
// Új rend: földszint -> tanári -> műhely folyosó (m17-m22) -> műhely (19-25)
//          -> új termek (120-133) -> 1.em -> 2.em -> 3.em -> kollégium
//          -> tornatermek + erőnléti terem (UTOLSÓ)

// ── Teremtípusok (a termek oldal szűrőjéhez) ──
// Kódkonfiguráció: ritkán változik, és így migráció sem kell hozzá.
/** Informatika (gépterem) termek – az iskola döntése szerint. */
const TICKY_INFORMATIKA_TERMEK = ['1', '14', '209', '210', '211', '301', '303', '308', '310'];
/** A számozott műhelytermek; a műhely folyosó termei m17–m22 (m + szám). */
const TICKY_MUHELY_SZAMOZOTT_TERMEK = ['19', '20', '21', '24', '25'];

const TICKY_TEREM_TIPUS_INFORMATIKA = 'informatika';
const TICKY_TEREM_TIPUS_MUHELY      = 'muhely';
const TICKY_TEREM_TIPUS_EGYEB       = 'egyeb';

function ticky_room_key(string $room): string {
    return mb_strtolower(trim($room), 'UTF-8');
}

/** A műhely folyosó termei (m17, m18, … – kis-/nagybetűtől függetlenül). */
function ticky_room_is_workshop_corridor(string $room): bool {
    return preg_match('/^m\d+$/', ticky_room_key($room)) === 1;
}

function ticky_room_is_workshop(string $room): bool {
    return ticky_room_is_workshop_corridor($room)
        || in_array(ticky_room_key($room), TICKY_MUHELY_SZAMOZOTT_TERMEK, true);
}

/** A terem típusa: 'informatika' | 'muhely' | 'egyeb'. */
function ticky_room_type(string $room): string {
    if (in_array(ticky_room_key($room), TICKY_INFORMATIKA_TERMEK, true)) {
        return TICKY_TEREM_TIPUS_INFORMATIKA;
    }

    return ticky_room_is_workshop($room) ? TICKY_TEREM_TIPUS_MUHELY : TICKY_TEREM_TIPUS_EGYEB;
}

/**
 * A termek listájának minden eleme 'tipus' mezőt kap (a többi mező marad).
 *
 * @param array<int,array> $rooms terem_szam mezős sorok
 */
function ticky_rooms_with_type(array $rooms): array {
    return array_map(static function (array $room): array {
        $room['tipus'] = ticky_room_type((string) ($room['terem_szam'] ?? ''));
        return $room;
    }, $rooms);
}

function ticky_room_sort_order_list(): array {
    return [
        // ── Földszint ──
        '1',
        'Kt',          // könyvtár

        // ── Tanári folyosó ──
        '14',

        // ── Műhely folyosó (m17-m22) ──
        'm17', 'm18', 'm19', 'm20', 'm21', 'm22',

        // ── Műhely (számozott termek) ──
        '19', '20', '21', '24', '25',

        // ── Új termek (a 2026/27-es órarendtől) – a 25 után, a 101 előtt ──
        // A 121 és a 127 egyelőre óra nélküli, de a helyük már meg van adva.
        '120', '121', '122', '123', '124', '125', '126', '127',
        '128', '129', '130', '131', '132', '133',

        // ── 1. emelet ──
        '101', '102', '104', '105', '106', '109', '110', '111',

        // ── 2. emelet (206 nincs) ──
        '202', '203', '204', '205', '207', '208', '209', '210', '211',

        // ── 3. emelet ──
        '301', '303', '306', '307', '308', '310',

        // ── Kollégium ──
        'K1', 'K2', 'K3',
        'K101', 'K102', 'K103', 'K104', 'K105', 'K106', 'K107', 'K108',
        'K202', 'K203',
        'K307', 'K314',

        // ── Tornatermek + erőnléti terem (UTOLSÓ) ──
        'T1', 'T2', 'T3', 'ERŐ',
    ];
}

function ticky_room_sort_index(string $room): int {
    static $cache = null;

    if ($cache === null) {
        $cache = [];
        foreach (ticky_room_sort_order_list() as $idx => $expected) {
            $key = mb_strtolower(trim($expected), 'UTF-8');
            $cache[$key] = $idx;
        }
    }

    $room_key = mb_strtolower(trim($room), 'UTF-8');
    return $cache[$room_key] ?? PHP_INT_MAX;
}

function ticky_sort_rooms(array $rooms): array {
    usort($rooms, static function ($a, $b): int {
        $a_key = is_array($a) ? (string) ($a['terem_szam'] ?? '') : (string) $a;
        $b_key = is_array($b) ? (string) ($b['terem_szam'] ?? '') : (string) $b;

        $ia = ticky_room_sort_index($a_key);
        $ib = ticky_room_sort_index($b_key);

        if ($ia !== $ib) {
            return $ia <=> $ib;
        }

        return strnatcasecmp($a_key, $b_key);
    });

    return $rooms;
}

function ticky_group_rooms_by_section(array $rooms): array {
    $sections = [
        'foldszint'      => ['name' => 'Földszint',        'rooms' => []],
        'tanari'         => ['name' => 'Tanári folyosó',   'rooms' => []],
        'muhely_folyoso' => ['name' => 'Műhely folyosó',   'rooms' => []],
        'muhely'         => ['name' => 'Műhely',           'rooms' => []],
        'uj_termek'      => ['name' => 'Új termek',        'rooms' => []],
        'emelet_1'       => ['name' => '1. emelet',        'rooms' => []],
        'emelet_2'       => ['name' => '2. emelet',        'rooms' => []],
        'emelet_3'       => ['name' => '3. emelet',        'rooms' => []],
        'kollegium'      => ['name' => 'Kollégium',        'rooms' => []],
        'tornaterem'     => ['name' => 'Tornatermek',      'rooms' => []],
        'egyeb'          => ['name' => 'Egyéb',            'rooms' => []],
    ];

    foreach (ticky_sort_rooms($rooms) as $room) {
        $key = is_array($room) ? (string) ($room['terem_szam'] ?? '') : (string) $room;
        $key_lower = mb_strtolower(trim($key), 'UTF-8');

        if (in_array($key_lower, ['1', 'kt'], true)) {
            $sections['foldszint']['rooms'][] = $room;
        } elseif ($key_lower === '14') {
            $sections['tanari']['rooms'][] = $room;
        } elseif (ticky_room_is_workshop_corridor($key)) {
            $sections['muhely_folyoso']['rooms'][] = $room;
        } elseif (ticky_room_is_workshop($key)) {
            $sections['muhely']['rooms'][] = $room;
        } elseif (preg_match('/^1\d{2}$/', $key_lower) && (int) $key_lower >= 120 && (int) $key_lower <= 133) {
            $sections['uj_termek']['rooms'][] = $room;
        } elseif (preg_match('/^1\d{2}$/', $key_lower)) {
            $sections['emelet_1']['rooms'][] = $room;
        } elseif (preg_match('/^2\d{2}$/', $key_lower)) {
            $sections['emelet_2']['rooms'][] = $room;
        } elseif (preg_match('/^3\d{2}$/', $key_lower)) {
            $sections['emelet_3']['rooms'][] = $room;
        } elseif (preg_match('/^k/i', $key)) {
            $sections['kollegium']['rooms'][] = $room;
        } elseif (preg_match('/^t\d+$/i', $key) || $key_lower === 'erő') {
            $sections['tornaterem']['rooms'][] = $room;
        } else {
            $sections['egyeb']['rooms'][] = $room;
        }
    }

    return array_filter($sections, static fn(array $s): bool => !empty($s['rooms']));
}
