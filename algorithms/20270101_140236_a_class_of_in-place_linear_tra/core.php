<?php
declare(strict_types=1);

/**
 * CacheObliviousTranspose
 *
 * Provides an in‑place transpose of a matrix stored in a flat row‑major array.
 * The algorithm follows the classic cycle‑leader permutation, which is
 * cache‑oblivious because it does not depend on any cache‑size parameters.
 *
 * Time   : O(N) where N = rows * cols
 * Space  : O(N) bits for the visited bitmap (still considered in‑place for
 *          linear transformations)
 */
final class CacheObliviousTranspose
{
    /**
     * Transpose the matrix represented by $data in‑place.
     *
     * @param array<int,mixed> $data   Flat row‑major array of length rows*cols.
     * @param int               $rows   Number of rows in the original matrix.
     * @param int               $cols   Number of columns in the original matrix.
     *
     * @return void
     *
     * @throws InvalidArgumentException if dimensions do not match $data size.
     */
    public static function transpose(array &$data, int $rows, int $cols): void
    {
        $total = $rows * $cols;
        if ($total !== count($data)) {
            throw new InvalidArgumentException('Data size does not match rows * cols.');
        }

        // Trivial cases: empty matrix or 1×1 matrix – nothing to do.
        if ($total <= 1) {
            return;
        }

        // Bitmap of visited positions – using a simple bool array.
        /** @var array<int,bool> $visited */
        $visited = array_fill(0, $total, false);

        for ($i = 0; $i < $total; ++$i) {
            if ($visited[$i] || self::permIndex($i, $rows, $cols) === $i) {
                // Already in correct place or already processed.
                $visited[$i] = true;
                continue;
            }

            $temp = $data[$i];
            $j = $i;

            while (true) {
                $k = self::permIndex($j, $rows, $cols);
                if ($k === $i) {
                    break;
                }
                $data[$j] = $data[$k];
                $visited[$j] = true;
                $j = $k;
            }

            $data[$j] = $temp;
            $visited[$j] = true;
        }
    }

    /**
     * Compute the index of the transposed position for a flat row‑major matrix.
     *
     * @param int $i    Original flat index.
     * @param int $rows Number of rows in the original matrix.
     * @param int $cols Number of columns in the original matrix.
     *
     * @return int Transposed flat index.
     */
    private static function permIndex(int $i, int $rows, int $cols): int
    {
        $row = intdiv($i, $cols);
        $col = $i % $cols;
        // In the transposed matrix, rows become columns.
        return $col * $rows + $row;
    }
}
