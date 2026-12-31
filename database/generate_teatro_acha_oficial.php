<?php
declare(strict_types=1);

$lines = [
    '-- ============================================================================',
    '-- Teatro José María Achá - Mapa Oficial Exacto (según plano físico)',
    '-- ============================================================================',
    'SET NAMES utf8mb4;',
    'USE `BFC`;',
    'START TRANSACTION;',
    '',
    "UPDATE `escenario_sectores` SET `codigo`='PB',  `nombre`='Platea Baja',     `nivel`='baja',  `orden`=1 WHERE `id`=1;",
    "UPDATE `escenario_sectores` SET `codigo`='PC',  `nombre`='Palco Central',   `nivel`='palco', `orden`=2 WHERE `id`=2;",
    "UPDATE `escenario_sectores` SET `codigo`='PLI', `nombre`='Palco Izquierdo', `nivel`='palco', `orden`=3 WHERE `id`=3;",
    "UPDATE `escenario_sectores` SET `codigo`='PLD', `nombre`='Palco Derecho',   `nivel`='palco', `orden`=4 WHERE `id`=4;",
    "UPDATE `escenario_sectores` SET `codigo`='PA',  `nombre`='Platea Alta',     `nivel`='alta',  `orden`=5 WHERE `id`=5;",
    '',
    'DELETE FROM `escenario_butacas` WHERE `escenario_id` = 1;',
    '',
    'INSERT INTO `escenario_butacas` (`escenario_id`, `sector_id`, `codigo`, `fila`, `numero`, `bloque`, `pos_x`, `pos_y`, `activa`) VALUES',
];

$rows = [];

// 1. PLATEA BAJA (sector_id = 1) - filas A..N incl LL
$pb = [
    ['A',  [12,10,8,6,4,2], [1,3,5,7,9,11]],
    ['B',  [14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15]],
    ['C',  [16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['D',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['E',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['F',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['G',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['H',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['I',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['J',  [18,16,14,12,10,8,6,4,2], [1,3,5,7,9,11,13,15,17]],
    ['K',  [12,10,8,6,4,2], [1,3,5,7,9,11]],
    ['L',  [12,10,8,6,4,2], [1,3,5,7,9,11]],
    ['LL', [12,10,8,6,4,2], [1,3,5,7,9,11]],
    ['M',  [10,8,6,4,2], [1,3,5,7,9]],
    ['N',  [8,4,2], [1,3,5]],
];
foreach ($pb as $yIdx => [$fila, $left, $right]) {
    $y = $yIdx + 1;
    foreach ($left as $xIdx => $n) {
        $rows[] = "(1, 1, 'PB-{$fila}-{$n}', '{$fila}', {$n}, 'izq', " . ($xIdx + 1) . ", {$y}, 1)";
    }
    foreach ($right as $xIdx => $n) {
        $rows[] = "(1, 1, 'PB-{$fila}-{$n}', '{$fila}', {$n}, 'der', " . ($xIdx + 1) . ", {$y}, 1)";
    }
}

// 2. PALCO CENTRAL (sector_id = 2) - filas A, B (fila B izq: 6, 4, 2 según plano oficial)
$pc = [
    ['A', [8,6,4,2], [1,3,5,7]],
    ['B', [6,4,2],   [1,3,5]],
];
foreach ($pc as $yIdx => [$fila, $left, $right]) {
    $y = $yIdx + 1;
    foreach ($left as $xIdx => $n) {
        $rows[] = "(1, 2, 'PC-{$fila}-{$n}', '{$fila}', {$n}, 'izq', " . ($xIdx + 1) . ", {$y}, 1)";
    }
    foreach ($right as $xIdx => $n) {
        $rows[] = "(1, 2, 'PC-{$fila}-{$n}', '{$fila}', {$n}, 'der', " . ($xIdx + 1) . ", {$y}, 1)";
    }
}

// 3. PALCOS LATERALES (Palco Derecho id=4 izq del plano, Palco Izquierdo id=3 der del plano)
// pos_x = piso (1, 2, 3), pos_y = fila box (1=A .. 5=E)
$boxes = [
    ['A', [3,4,1,2]],
    ['B', [7,8,5,6]],
    ['C', [11,12,9,10]],
    ['D', [15,16,13,14]],
    ['E', [19,20,17,18]],
];
foreach ([1, 2, 3] as $piso) {
    foreach ($boxes as $yIdx => [$fila, $nums]) {
        $y = $yIdx + 1;
        foreach ($nums as $n) {
            $rows[] = "(1, 4, 'PD{$piso}-{$fila}-{$n}', '{$fila}', {$n}, 'palco', {$piso}, {$y}, 1)";
            $rows[] = "(1, 3, 'PI{$piso}-{$fila}-{$n}', '{$fila}', {$n}, 'palco', {$piso}, {$y}, 1)";
        }
    }
}

// 4. PLATEA ALTA (sector_id = 5) - filas A..H
$pa = [
    ['A', [12,10,8,6], [4,2,1,3], [5,7,9,11]],
    ['B', [16,14,12,10,8,6,4,2], [], [1,3,5,7,9,11,13,15,17]],
    ['C', [16,14,12,10,8,6,4,2], [], [1,3,5,7,9,11,13,15,17]],
    ['D', [16,14,12,10,8,6,4,2], [], [1,3,5,7,9,11,13,15,17]],
    ['E', [16,14,12,10,8,6,4,2], [], [1,3,5,7,9,11,13,15]],
    ['F', [14,12,10,8,6,4,2],    [], [1,3,5,7,9,11,13,15,17]],
    ['G', [16,14,12,10,8,6,4,2], [], [1,3,5,7,9,11,13,15]],
    ['H', [12,10,8,6,4,2],       [], [1,3,5,7,9,11,13,15]],
];
foreach ($pa as $yIdx => [$fila, $left, $center, $right]) {
    $y = $yIdx + 1;
    foreach ($left as $xIdx => $n) {
        $rows[] = "(1, 5, 'PA-{$fila}-{$n}', '{$fila}', {$n}, 'izq', " . ($xIdx + 1) . ", {$y}, 1)";
    }
    foreach ($center as $xIdx => $n) {
        $rows[] = "(1, 5, 'PA-{$fila}-{$n}', '{$fila}', {$n}, 'centro', " . ($xIdx + 1) . ", {$y}, 1)";
    }
    foreach ($right as $xIdx => $n) {
        $rows[] = "(1, 5, 'PA-{$fila}-{$n}', '{$fila}', {$n}, 'der', " . ($xIdx + 1) . ", {$y}, 1)";
    }
}

$total = count($rows);
$lines[] = implode(",\n", $rows) . ';';
$lines[] = '';
$lines[] = "UPDATE `escenarios` SET `capacidad_total` = {$total} WHERE `id` = 1;";
$lines[] = 'COMMIT;';

file_put_contents(__DIR__ . '/update_teatro_acha_oficial.sql', implode("\n", $lines) . "\n");
echo "Generated {$total} seats.\n";
