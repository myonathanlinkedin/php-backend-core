<?php
declare(strict_types=1);

class KMPMatcher
{
    /**
     * Compute the longest proper prefix which is also suffix (LPS) array for a pattern.
     *
     * @param string $pattern Binary string pattern.
     * @return array<int,int> LPS array.
     */
    public static function computeLPS(string $pattern): array
    {
        $length = strlen($pattern);
        $lps = array_fill(0, $length, 0);
        $len = 0;
        $i = 1;
        while ($i < $length) {
            if ($pattern[$i] === $pattern[$len]) {
                $len++;
                $lps[$i] = $len;
                $i++;
            } else {
                if ($len !== 0) {
                    $len = $lps[$len - 1];
                } else {
                    $lps[$i] = 0;
                    $i++;
                }
            }
        }
        return $lps;
    }

    /**
     * Find all occurrences of a pattern in a text using the KMP algorithm.
     *
     * @param string $text Binary string to search.
     * @param string $pattern Binary pattern.
     * @return array<int,int> List of zero‑based start indices.
     */
    public static function search(string $text, string $pattern): array
    {
        $n = strlen($text);
        $m = strlen($pattern);
        if ($m === 0) {
            // Empty pattern matches at every position, including the end of the text.
            $result = [];
            for ($i = 0; $i <= $n; $i++) {
                $result[] = $i;
            }
            return $result;
        }

        $lps = self::computeLPS($pattern);
        $result = [];
        $i = 0; // index for text
        $j = 0; // index for pattern

        while ($i < $n) {
            if ($text[$i] === $pattern[$j]) {
                $i++;
                $j++;
                if ($j === $m) {
                    $result[] = $i - $j;
                    $j = $lps[$j - 1];
                }
            } else {
                if ($j !== 0) {
                    $j = $lps[$j - 1];
                } else {
                    $i++;
                }
            }
        }

        return $result;
    }
}
