<?php
declare(strict_types=1);

require_once 'types.php';

class Scheduler {
    private array $processes;
    private int $steps;

    public function __construct(array $processes) {
        $this->processes = $processes;
        $this->steps = 0;
    }

    public function run(): void {
        $active = true;
        while ($active) {
            $active = false;
            foreach ($this->processes as $process) {
                if (!$process->isDone()) {
                    $process->step();
                    $active = true;
                }
            }
            $this->steps++;
            if ($this->steps > 10000) {
                throw new RuntimeException("Scheduler exceeded max steps");
            }
        }
    }

    public function getSteps(): int {
        return $this->steps;
    }
}
