<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * Core algorithmic engine that implements a QAOA‑inspired local‑search
 * approximation for the Max‑Cut problem.
 *
 * The algorithm runs for a fixed number of rounds $p. In each round it
 * examines every vertex and flips it if the flip strictly increases the
 * cut value. This deterministic greedy improvement is a well‑studied
 * classical analogue of the quantum approximate optimization algorithm.
 *
 * Time complexity: O(p * (V + E))
 * Space complexity: O(V)
 */
class QAOAEngine
{
    /**
     * Executes the approximation.
     *
     * @param Graph $graph Input graph (undirected, possibly weighted).
     * @param int   $p     Number of improvement rounds (p ≥ 1).
     *
     * @return CutResult The resulting cut assignment and its weight.
     *
     * @throws InvalidArgumentException if $p is non‑positive.
     */
    public function run(Graph $graph, int $p): CutResult
    {
        if ($p <= 0) {
            throw new InvalidArgumentException('Number of rounds $p must be positive.');
        }

        $n = $graph->vertexCount;

        // Initialise a deterministic random assignment.
        // true → side A, false → side B.
        $assignment = array_fill(0, $n, false);
        for ($i = 0; $i < $n; ++$i) {
            $assignment[$i] = (mt_rand(0, 1) === 1);
        }

        // Pre‑compute adjacency list with weights for fast delta computation.
        $adj = array_fill(0, $n, []);
        foreach ($graph->edges as $e) {
            $adj[$e->u][] = ['v' => $e->v, 'w' => $e->weight];
            $adj[$e->v][] = ['v' => $e->u, 'w' => $e->weight];
        }

        // Greedy improvement rounds.
        for ($round = 0; $round < $p; ++$round) {
            $improved = false;
            for ($v = 0; $v < $n; ++$v) {
                $delta = $this->computeFlipGain($v, $assignment, $adj);
                if ($delta > 0.0) {
                    $assignment[$v] = !$assignment[$v];
                    $improved = true;
                }
            }
            // Early exit if a full pass yields no improvement.
            if (!$improved) {
                break;
            }
        }

        $value = $this->evaluateCut($assignment, $adj);
        return new CutResult($assignment, $value);
    }

    /**
     * Computes the change in cut weight if vertex $v is flipped.
     *
     * @param int   $v          Vertex index.
     * @param bool[] $assignment Current side assignment.
     * @param array $adj        Adjacency list with weights.
     *
     * @return float Positive gain, negative loss, or zero.
     */
    private function computeFlipGain(int $v, array $assignment, array $adj): float
    {
        $gain = 0.0;
        $currentSide = $assignment[$v];
        foreach ($adj[$v] as $nbr) {
            $u = $nbr['v'];
            $w = $nbr['w'];
            // Edge contributes w if endpoints are on different sides.
            $sameSideBefore = ($assignment[$u] === $currentSide);
            $sameSideAfter  = ($assignment[$u] !== $currentSide); // flipping v toggles equality
            if ($sameSideBefore && !$sameSideAfter) {
                // Edge moves from internal to crossing → gain +w
                $gain += $w;
            } elseif (!$sameSideBefore && $sameSideAfter) {
                // Edge moves from crossing to internal → loss -w
                $gain -= $w;
            }
        }
        return $gain;
    }

    /**
     * Evaluates total cut weight for a given assignment.
     *
     * @param bool[] $assignment
     * @param array $adj
     *
     * @return float
     */
    private function evaluateCut(array $assignment, array $adj): float
    {
        $total = 0.0;
        $n = count($assignment);
        $visited = array_fill(0, $n, false);
        for ($v = 0; $v < $n; ++$v) {
            foreach ($adj[$v] as $nbr) {
                $u = $nbr['v'];
                $w = $nbr['w'];
                if ($visited[$u]) {
                    continue; // each undirected edge counted once
                }
                if ($assignment[$v] !== $assignment[$u]) {
                    $total += $w;
                }
            }
            $visited[$v] = true;
        }
        return $total;
    }
}
