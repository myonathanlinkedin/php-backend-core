<?php
declare(strict_types=1);

class Transition {
    public string $source;
    public string $target;
    /** @var callable(array):bool $guard */
    public $guard;
    /** @var callable(array):array $effect */
    public $effect;

    public function __construct(string $source, string $target, callable $guard, callable $effect) {
        $this->source = $source;
        $this->target = $target;
        $this->guard = $guard;
        $this->effect = $effect;
    }
}

class ThreadAutomaton {
    /** @var string[] $states */
    public array $states;
    /** @var Transition[] $transitions */
    public array $transitions;
    public string $initial;
    /** @var string[] $targets */
    public array $targets;

    public function __construct(array $states, array $transitions, string $initial, array $targets) {
        $this->states = $states;
        $this->transitions = $transitions;
        $this->initial = $initial;
        $this->targets = $targets;
    }

    /**
     * @return Transition[]
     */
    public function getEnabledTransitions(string $state, array $shared): array {
        $enabled = [];
        foreach ($this->transitions as $t) {
            if ($t->source !== $state) {
                continue;
            }
            $guard = $t->guard;
            if ($guard($shared)) {
                $enabled[] = $t;
            }
        }
        return $enabled;
    }

    public function isTarget(string $state): bool {
        return in_array($state, $this->targets, true);
    }
}

class RelyGuaranteeSystem {
    private ThreadAutomaton $automaton;
    /** @var array<string,int> $initialMemory */
    private array $initialMemory;

    public function __construct(ThreadAutomaton $automaton, array $initialMemory) {
        $this->automaton = $automaton;
        $this->initialMemory = $initialMemory;
    }

    /**
     * Compute the minimal number of steps needed for all threads to reach a target state.
     *
     * @param int $threadCount Number of identical threads.
     * @param int $maxSteps    Upper bound for search depth.
     * @return int|null       Minimal steps or null if not reachable within $maxSteps.
     */
    public function analyzeBound(int $threadCount, int $maxSteps): ?int {
        $initThreadStates = array_fill(0, $threadCount, $this->automaton->initial);
        $initShared = $this->initialMemory;

        $queue = new SplQueue();
        $queue->enqueue([$initThreadStates, $initShared, 0]);

        $visited = [];
        $visited[$this->hashState($initThreadStates, $initShared)] = true;

        while (!$queue->isEmpty()) {
            [$tStates, $shared, $depth] = $queue->dequeue();

            // Goal test: every thread in a target state.
            $allTarget = true;
            foreach ($tStates as $s) {
                if (!$this->automaton->isTarget($s)) {
                    $allTarget = false;
                    break;
                }
            }
            if ($allTarget) {
                return $depth;
            }

            if ($depth >= $maxSteps) {
                continue;
            }

            // Interleaving: pick one thread to execute a transition.
            for ($i = 0; $i < $threadCount; $i++) {
                $current = $tStates[$i];
                $enabled = $this->automaton->getEnabledTransitions($current, $shared);
                foreach ($enabled as $trans) {
                    $newShared = $trans->effect($shared);
                    $newThreadStates = $tStates;
                    $newThreadStates[$i] = $trans->target;

                    $hash = $this->hashState($newThreadStates, $newShared);
                    if (isset($visited[$hash])) {
                        continue;
                    }
                    $visited[$hash] = true;
                    $queue->enqueue([$newThreadStates, $newShared, $depth + 1]);
                }
            }
        }

        return null;
    }

    private function hashState(array $threadStates, array $shared): string {
        $ts = implode('|', $threadStates);
        $sh = json_encode($shared, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $ts . '::' . $sh;
    }
}
