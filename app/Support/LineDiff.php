<?php

namespace App\Support;

/**
 * Line-by-line comparison of two texts, for the task note history:
 * which lines were added and which were removed.
 */
final class LineDiff
{
    /** Above this many line pairs the comparison is skipped: everything old is "removed", everything new "added". */
    private const MAX_CELLS = 250_000;

    /**
     * Only the changed lines, in reading order.
     *
     * @return list<array{type: '+'|'-', line: string}>
     */
    public static function changes(?string $old, ?string $new): array
    {
        $a = self::lines($old);
        $b = self::lines($new);
        $n = count($a);
        $m = count($b);

        if ($n * $m > self::MAX_CELLS) {
            return [
                ...array_map(fn ($line) => ['type' => '-', 'line' => $line], $a),
                ...array_map(fn ($line) => ['type' => '+', 'line' => $line], $b),
            ];
        }

        // Longest common subsequence, filled from the end so the walk below goes forwards.
        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j]
                    ? $lcs[$i + 1][$j + 1] + 1
                    : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $changes = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $changes[] = ['type' => '-', 'line' => $a[$i++]];
            } else {
                $changes[] = ['type' => '+', 'line' => $b[$j++]];
            }
        }
        for (; $i < $n; $i++) {
            $changes[] = ['type' => '-', 'line' => $a[$i]];
        }
        for (; $j < $m; $j++) {
            $changes[] = ['type' => '+', 'line' => $b[$j]];
        }

        return $changes;
    }

    /** @return list<string> */
    private static function lines(?string $text): array
    {
        $text = rtrim((string) $text);

        return $text === '' ? [] : array_map('rtrim', preg_split('/\R/u', $text));
    }
}
