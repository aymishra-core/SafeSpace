<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/autoload.php';

function assert_same(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL {$label}: expected " . var_export($expected, true) . ' got ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, "ok  {$label}\n");
}

$blank = array_fill(0, 96, 0);
$dass = Dass21::score($blank);
assert_same(0, $dass['depression']['score'], 'DASS zero depression');
assert_same(['Normal', 'level-normal'], Dass21::level(0), 'DASS normal');
assert_same(['Normal', 'level-normal'], Dass21::level(9), 'DASS normal edge');
assert_same(['Mild', 'level-mild'], Dass21::level(10), 'DASS mild');
assert_same(['Mild', 'level-mild'], Dass21::level(13), 'DASS mild edge');
assert_same(['Moderate', 'level-moderate'], Dass21::level(14), 'DASS moderate');
assert_same(['Moderate', 'level-moderate'], Dass21::level(20), 'DASS moderate edge');
assert_same(['Severe', 'level-severe'], Dass21::level(21), 'DASS severe');
assert_same(['Severe', 'level-severe'], Dass21::level(27), 'DASS severe edge');
assert_same(['Extremely Severe', 'level-extreme'], Dass21::level(28), 'DASS extreme');

$allThree = array_fill(0, 96, 3);
$dassMax = Dass21::score($allThree);
assert_same(42, $dassMax['depression']['score'], 'DASS depression all 3s times 2');
assert_same(42, $dassMax['anxiety']['score'], 'DASS anxiety all 3s times 2');
assert_same(42, $dassMax['stress']['score'], 'DASS stress all 3s times 2');

assert_same(3, Bfi44::reverse(3), 'BFI reverse midpoint');
assert_same(1, Bfi44::reverse(5), 'BFI reverse high');
assert_same(['High', 'level-high'], Bfi44::level(40, 40), 'BFI high');
assert_same(['Moderate', 'level-moderate'], Bfi44::level(20, 40), 'BFI moderate at 2.5');
assert_same(['Low', 'level-low'], Bfi44::level(19, 40), 'BFI low below 2.5');

$bfi = [];
$bfi[21] = 5; // global question 22 = BFI item 1, not reversed
$scored = Bfi44::score($bfi);
assert_same(5 + (3 * 4) + (3 * 3), $scored['extraversion']['score'], 'BFI item 1 is question 22; missing items default to 3 and reverses stay 3');

$eq = array_fill(0, 96, 5);
$eqScore = EqSq::score($eq);
assert_same(40, $eqScore['eq']['score'], 'EQ max');
assert_same(40, $eqScore['sq']['score'], 'SQ max');
assert_same(['High', 'level-high'], EqSq::level(31), 'EQ high edge');
assert_same(['Moderate', 'level-moderate'], EqSq::level(19), 'EQ moderate edge');
assert_same(['Low', 'level-low'], EqSq::level(18), 'EQ low edge');

$home = array_fill(0, 96, 0);
for ($q = 82; $q <= 96; $q++) {
    $home[$q - 1] = 1;
}
assert_same(15, HomeAdjustment::score($home)['score'], 'Home sums questions 82-96');
assert_same(['Healthy Adjustment', 'level-normal'], HomeAdjustment::level(4), 'Home healthy edge');
assert_same(['Mild Concerns', 'level-mild'], HomeAdjustment::level(5), 'Home mild start');
assert_same(['Mild Concerns', 'level-mild'], HomeAdjustment::level(9), 'Home mild edge');
assert_same(['Significant Difficulties', 'level-severe'], HomeAdjustment::level(10), 'Home significant');

fwrite(STDOUT, "All scoring checks passed.\n");
