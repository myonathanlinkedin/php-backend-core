<?php
declare(strict_types=1);

class SequenceInvertedIndex
{
    /** @var array<int, array<int, string>> */
    private array $docTokens = [];

    /** @var array<string, array<int, array<int, int>>> token => docId => positions */
    private array $index = [];

    public function addDocument(int $docId, array $tokens): void
    {
        $this->docTokens[$docId] = $tokens;
        foreach ($tokens as $pos => $token) {
            $this->index[$token][$docId][] = $pos;
        }
    }

    /** @return array<int> */
    public function getAllDocIds(): array
    {
        return array_keys($this->docTokens);
    }

    /** @return array<int, string> */
    public function getTokens(int $docId): array
    {
        return $this->docTokens[$docId] ?? [];
    }

    /** @return array<int, array<int, int>>|null */
    public function getPosting(string $token): ?array
    {
        return $this->index[$token] ?? null;
    }
}

class SeqlEngine
{
    private SequenceInvertedIndex $index;

    public function __construct(SequenceInvertedIndex $index)
    {
        $this->index = $index;
    }

    /**
     * @param string $pattern pattern string, tokens separated by spaces.
     *                         '*'  matches exactly one token.
     *                         '**' matches zero or more tokens.
     * @return array<int> list of matching docIds (sorted ascending).
     */
    public function query(string $pattern): array
    {
        $patTokens = $this->tokenizePattern($pattern);
        $candidateDocs = $this->candidateDocs($patTokens);
        $matches = [];

        foreach ($candidateDocs as $docId) {
            $tokens = $this->index->getTokens($docId);
            if ($this->matches($tokens, $patTokens)) {
                $matches[] = $docId;
            }
        }

        sort($matches, SORT_NUMERIC);
        return $matches;
    }

    /** @return array<int, string> */
    private function tokenizePattern(string $pattern): array
    {
        $trimmed = trim($pattern);
        if ($trimmed === '') {
            return [];
        }
        // Collapse multiple spaces
        $parts = preg_split('/\s+/', $trimmed);
        return $parts === false ? [] : $parts;
    }

    /**
     * @param array<int, string> $patTokens
     * @return array<int> candidate docIds
     */
    private function candidateDocs(array $patTokens): array
    {
        $literals = [];
        foreach ($patTokens as $pt) {
            if ($pt !== '*' && $pt !== '**') {
                $literals[] = $pt;
            }
        }

        if (empty($literals)) {
            // No literals -> all docs are candidates
            return $this->index->getAllDocIds();
        }

        $candidateSet = null;
        foreach ($literals as $lit) {
            $posting = $this->index->getPosting($lit);
            if ($posting === null) {
                // Literal not present anywhere -> empty result
                return [];
            }
            $docIds = array_keys($posting);
            if ($candidateSet === null) {
                $candidateSet = $docIds;
            } else {
                $candidateSet = array_values(array_intersect($candidateSet, $docIds));
                if (empty($candidateSet)) {
                    return [];
                }
            }
        }

        return $candidateSet ?? [];
    }

    /**
     * Wildcard pattern matching allowing '**' (zero-or-more) and '*' (exactly one).
     * Returns true if pattern matches any contiguous subsequence of $tokens.
     *
     * @param array<int, string> $tokens
     * @param array<int, string> $patTokens
     * @return bool
     */
    private function matches(array $tokens, array $patTokens): bool
    {
        $n = count($tokens);
        $m = count($patTokens);

        // Empty pattern matches trivially
        if ($m === 0) {
            return true;
        }

        // dp[i][j] = pattern prefix j matches a suffix ending at token i (1‑based)
        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, false));

        // Empty pattern matches at any position (allows substring start)
        for ($i = 0; $i <= $n; $i++) {
            $dp[$i][0] = true;
        }

        // Initialize first row for patterns that can match empty token sequence
        for ($j = 1; $j <= $m; $j++) {
            $p = $patTokens[$j - 1];
            if ($p === '**') {
                $dp[0][$j] = $dp[0][$j - 1];
            } else {
                $dp[0][$j] = false;
            }
        }

        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $p = $patTokens[$j - 1];
                if ($p === '**') {
                    // '**' matches empty (dp[i][j-1]) or consumes one token (dp[i-1][j])
                    $dp[$i][$j] = $dp[$i][$j - 1] || $dp[$i - 1][$j];
                } elseif ($p === '*') {
                    // '*' must consume exactly one token
                    $dp[$i][$j] = $dp[$i - 1][$j - 1];
                } else {
                    // literal token
                    $dp[$i][$j] = $dp[$i - 1][$j - 1] && ($tokens[$i - 1] === $p);
                }
            }
        }

        // If any dp[i][m] true, pattern matched ending at position i
        for ($i = 0; $i <= $n; $i++) {
            if ($dp[$i][$m]) {
                return true;
            }
        }
        return false;
    }
}
