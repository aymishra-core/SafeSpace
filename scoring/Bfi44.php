<?php

declare(strict_types=1);

/**
 * Big Five Inventory (BFI-44).
 *
 * Item numbers are the published BFI item numbers (1–44). In this survey they
 * are asked as questions 22–65, so item n is stored at response index n + 20.
 * A missing item counts as 3. Reverse-keyed items use 6 minus the score.
 */
final class Bfi44
{
    /** Global question number of BFI item 1. */
    public const FIRST_QUESTION = 22;

    public const SCALES = [
        'extraversion' => [
            'items' => [1, 6, 11, 16, 21, 26, 31, 36],
            'reverse' => [6, 21, 31],
            'max' => 40,
        ],
        'agreeableness' => [
            'items' => [2, 7, 12, 17, 22, 27, 32, 37, 42],
            'reverse' => [2, 12, 27, 37, 42],
            'max' => 45,
        ],
        'conscientiousness' => [
            'items' => [3, 8, 13, 18, 23, 28, 33, 38, 43],
            'reverse' => [8, 18, 23, 43],
            'max' => 45,
        ],
        'neuroticism' => [
            'items' => [4, 9, 14, 19, 24, 29, 34, 39],
            'reverse' => [9, 24, 34],
            'max' => 40,
        ],
        'openness' => [
            'items' => [5, 10, 15, 20, 25, 30, 35, 40, 41, 44],
            'reverse' => [35, 41],
            'max' => 50,
        ],
    ];

    /**
     * @param array<int, mixed> $responses 0-based 96-item list
     * @return array<string, array{score: int, max: int}>
     */
    public static function score(array $responses): array
    {
        $out = [];
        foreach (self::SCALES as $name => $scale) {
            $sum = 0;
            foreach ($scale['items'] as $item) {
                $global = self::FIRST_QUESTION + $item - 1;
                $index = $global - 1;
                $value = isset($responses[$index]) ? (int) $responses[$index] : 3;
                if (in_array($item, $scale['reverse'], true)) {
                    $value = self::reverse($value);
                }
                $sum += $value;
            }
            $out[$name] = ['score' => $sum, 'max' => $scale['max']];
        }
        return $out;
    }

    public static function reverse(int $score): int
    {
        return 6 - $score;
    }

    /**
     * Mean on the 1–5 scale is (score / max) * 5, because max = item count × 5.
     *
     * @return array{0: string, 1: string}
     */
    public static function level(int $score, int $max): array
    {
        $mean = $max > 0 ? ($score / $max) * 5 : 0;
        if ($mean >= 3.5) {
            return ['High', 'level-high'];
        }
        if ($mean >= 2.5) {
            return ['Moderate', 'level-moderate'];
        }
        return ['Low', 'level-low'];
    }
}
