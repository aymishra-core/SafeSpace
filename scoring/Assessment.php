<?php

declare(strict_types=1);

/**
 * Scores one stored 96-answer CSV and attaches the interpretation bands.
 */
final class Assessment
{
    /**
     * @param array<int, mixed> $responses 0-based list produced by explode(',', $csv)
     * @return array{
     *   dass: array<string, array{score: int, max: int, level: string, class: string}>,
     *   bfi: array<string, array{score: int, max: int, level: string, class: string}>,
     *   eqsq: array<string, array{score: int, max: int, level: string, class: string}>,
     *   home: array{score: int, max: int, level: string, class: string}
     * }
     */
    public static function score(array $responses): array
    {
        $dass = [];
        foreach (Dass21::score($responses) as $name => $row) {
            [$label, $class] = Dass21::level($row['score']);
            $dass[$name] = $row + ['level' => $label, 'class' => $class];
        }

        $bfi = [];
        foreach (Bfi44::score($responses) as $name => $row) {
            [$label, $class] = Bfi44::level($row['score'], $row['max']);
            $bfi[$name] = $row + ['level' => $label, 'class' => $class];
        }

        $eqsq = [];
        foreach (EqSq::score($responses) as $name => $row) {
            [$label, $class] = EqSq::level($row['score']);
            $eqsq[$name] = $row + ['level' => $label, 'class' => $class];
        }

        $home = HomeAdjustment::score($responses);
        [$label, $class] = HomeAdjustment::level($home['score']);
        $home += ['level' => $label, 'class' => $class];

        return [
            'dass' => $dass,
            'bfi' => $bfi,
            'eqsq' => $eqsq,
            'home' => $home,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function parse(?string $csv): array
    {
        if ($csv === null || $csv === '') {
            return [];
        }
        return explode(',', $csv);
    }
}
