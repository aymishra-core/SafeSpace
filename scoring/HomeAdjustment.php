<?php

declare(strict_types=1);

/**
 * Home Adjustment questionnaire, questions 82–96.
 * Each item is 0 (Not True) or 1 (True). Higher means more difficulty.
 * Bands: 0–4 Healthy Adjustment, 5–9 Mild Concerns, 10–15 Significant Difficulties.
 */
final class HomeAdjustment
{
    /**
     * @param array<int, mixed> $responses 0-based 96-item list
     * @return array{score: int, max: int}
     */
    public static function score(array $responses): array
    {
        $total = 0;
        for ($question = 82; $question <= 96; $question++) {
            $index = $question - 1;
            $total += isset($responses[$index]) ? (int) $responses[$index] : 0;
        }
        return ['score' => $total, 'max' => 15];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function level(int $score): array
    {
        if ($score <= 4) {
            return ['Healthy Adjustment', 'level-normal'];
        }
        if ($score <= 9) {
            return ['Mild Concerns', 'level-mild'];
        }
        return ['Significant Difficulties', 'level-severe'];
    }
}
