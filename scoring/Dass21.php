<?php

declare(strict_types=1);

/**
 * DASS-21 scoring for the combined 96-item response list.
 *
 * Items are questions 1–21. Each subscale sum is multiplied by 2.
 * The same bands are used for depression, anxiety, and stress:
 * 0–9 Normal, 10–13 Mild, 14–20 Moderate, 21–27 Severe, 28+ Extremely Severe.
 */
final class Dass21
{
    public const DEPRESSION_ITEMS = [3, 5, 10, 13, 16, 17, 21];
    public const ANXIETY_ITEMS = [2, 4, 7, 9, 15, 19, 20];
    public const STRESS_ITEMS = [1, 6, 8, 11, 12, 14, 18];

    /**
     * @param array<int, mixed> $responses 0-based list from explode() of the stored CSV
     * @return array{depression: array{score: int, max: int}, anxiety: array{score: int, max: int}, stress: array{score: int, max: int}}
     */
    public static function score(array $responses): array
    {
        return [
            'depression' => ['score' => self::subscale($responses, self::DEPRESSION_ITEMS) * 2, 'max' => 42],
            'anxiety' => ['score' => self::subscale($responses, self::ANXIETY_ITEMS) * 2, 'max' => 42],
            'stress' => ['score' => self::subscale($responses, self::STRESS_ITEMS) * 2, 'max' => 42],
        ];
    }

    /**
     * @return array{0: string, 1: string} [label, css class]
     */
    public static function level(int $score): array
    {
        if ($score <= 9) {
            return ['Normal', 'level-normal'];
        }
        if ($score <= 13) {
            return ['Mild', 'level-mild'];
        }
        if ($score <= 20) {
            return ['Moderate', 'level-moderate'];
        }
        if ($score <= 27) {
            return ['Severe', 'level-severe'];
        }
        return ['Extremely Severe', 'level-extreme'];
    }

    /**
     * @param array<int, mixed> $responses
     * @param array<int, int> $items 1-based question numbers
     */
    private static function subscale(array $responses, array $items): int
    {
        $total = 0;
        foreach ($items as $question) {
            $total += self::raw($responses, $question);
        }
        return $total;
    }

    /**
     * @param array<int, mixed> $responses
     */
    private static function raw(array $responses, int $question): int
    {
        $index = $question - 1;
        return isset($responses[$index]) ? (int) $responses[$index] : 0;
    }
}
