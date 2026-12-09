<?php
declare(strict_types=1);

/**
 * Cache-oblivious in-place transpose for square matrices.
 *
 * The matrix is stored in a flat row‑major array $data of length $n*$n.
 * The algorithm works recursively, dividing the matrix into quadrants.
 * It is cache‑oblivious because it does not use any explicit cache size
 * parameters; the recursion naturally creates sub‑problems that fit
 * into any level of the memory hierarchy.
 *
 * Limitations:
 *  - The matrix must be square (rows == cols).
 *  - For correctness the dimension $n must be a power of two.
 *    (The implementation checks this condition and throws an exception
 *    otherwise.)
 *
 * Time   : Θ(n²) – each element is moved at most once.
 * Space  : Θ(log n) recursion stack (no auxiliary arrays).
 */
final class CacheObliviousTranspose
{
    /**
     * Public entry point.
     *
     * @param array<int, mixed> $data Flat row‑major matrix data (by reference).
     * @param int $n Dimension of the square matrix.
     *
     * @throws InvalidArgumentException if $n is not a power of two or $data size mismatches.
     */
    public static function transposeInPlace(array &$data, int $n): void
    {
        if ($n <= 0) {
            throw new InvalidArgumentException('Matrix dimension must be positive.');
        }
        if (!self::isPowerOfTwo($n)) {
            throw new InvalidArgumentException('Dimension must be a power of two for the cache‑oblivious algorithm.');
        }
        $expectedSize = $n * $n;
        if (count($data) !== $expectedSize) {
            throw new InvalidArgumentException('Data size does not match the provided dimension.');
        }

        // No work needed for 1×1 matrix.
        if ($n === 1) {
            return;
        }

        self::transposeRecursive($data, 0, 0, $n, $n);
    }

    /**
     * Recursive helper that transposes a sub‑matrix defined by its top‑left corner
     * (row, col) and its size.
     *
     * @param array<int, mixed> &$A   The flat matrix.
     * @param int $row               Starting row index of the sub‑matrix.
     * @param int $col               Starting column index of the sub‑matrix.
     * @param int $size              Size (both width and height) of the sub‑matrix.
     * @param int $N                 Full matrix dimension (used for index calculation).
     */
    private static function transposeRecursive(array &$A, int $row, int $col, int $size, int $N): void
    {
        // Base case: 1×1 block – nothing to do.
        if ($size <= 1) {
            return;
        }

        $half = intdiv($size, 2);

        // 1. Recursively transpose the top‑left (TL) and bottom‑right (BR) quadrants.
        self::transposeRecursive($A, $row, $col, $half, $N);                     // TL
        self::transposeRecursive($A, $row + $half, $col + $half, $half, $N);   // BR

        // 2. Swap the off‑diagonal quadrants: top‑right (TR) ↔ bottom‑left (BL).
        for ($i = 0; $i < $half; ++$i) {
            for ($j = 0; $j < $half; ++$j) {
                $idxTR = ($row + $i) * $N + ($col + $half + $j);      // element in TR
                $idxBL = ($row + $half + $j) * $N + ($col + $i);    // element in BL
                $tmp = $A[$idxTR];
                $A[$idxTR] = $A[$idxBL];
                $A[$idxBL] = $tmp;
            }
        }

        // 3. Recursively transpose the now‑correctly positioned TR and BL quadrants.
        self::transposeRecursive($A, $row, $col + $half, $half, $N);   // TR
        self::transposeRecursive($A, $row + $half, $col, $half, $N);   // BL
    }

    /**
     * Utility: test whether an integer is a power of two.
     */
    private static function isPowerOfTwo(int $x): bool
    {
        return ($x > 0) && (($x & ($x - 1)) === 0);
    }

    /**
     * Helper to produce an out‑of‑place transposed matrix (used only for testing).
     *
     * @param array<int, mixed> $data Input matrix data.
     * @param int $n Dimension.
     * @return array<int, mixed> Transposed matrix data.
     */
    public static function transposeOutOfPlace(array $data, int $n): array
    {
        $result = array_fill(0, $n * $n, null);
        for ($i = 0; $i < $n; ++$i) {
            for ($j = 0; $j < $n; ++$j) {
                $srcIdx = $i * $n + $j;
                $dstIdx = $j * $n + $i;
                $result[$dstIdx] = $data[$srcIdx];
            }
        }
        return $result;
    }
}
?>
