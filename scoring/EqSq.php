<?php

declare(strict_types=1);

/**
 * Short EQ-SQ block. Questions 66–73 are EQ, 74–81 are SQ.
 * Each item is 1–5, so each total has a maximum of 40.
 * Bands: 31–40 High, 19–30 Moderate, 0–18 Low.
 */
final class EqSq
{
    /**
     * @param array<int, mixed> $responses 0-based 96-item list
     * @return array{eq: array{score: int, max: int}, sq: array{score: int, max: int}}
     */
    public static function score(array $responses): array
    {
        return [
            'eq' => ['score' => self::sum($responses, 66, 73), 'max' => 40],
            'sq' => ['score' => self::sum($responses, 74, 81), 'max' => 40],
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function level(int $score): array
    {
        if ($score >= 31) {
            return ['High', 'level-high'];
        }
        if ($score >= 19) {
            return ['Moderate', 'level-moderate'];
        }
        return ['Low', 'level-low'];
    }

    /**
     * @param array<int, mixed> $responses
     */
    private static function sum(array $responses, int $from, int $to): int
    {
        $total = 0;
        for ($question = $from; $question <= $to; $question++) {
            $index = $question - 1;
            $total += isset($responses[$index]) ? (int) $responses[$index] : 0;
        }
        return $total;
    }
}
