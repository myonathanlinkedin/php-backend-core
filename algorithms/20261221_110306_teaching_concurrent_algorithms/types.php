<?php

class BakeryState {
    public array $number;
    public array $choosing;
    public int $processCount;

    public function __construct(int $processCount) {
        $this->processCount = $processCount;
        $this->number = array_fill(0, $processCount, 0);
        $this->choosing = array_fill(0, $processCount, false);
    }

    public function getNumber(int $id): int {
        return $this->number[$id];
    }

    public function setNumber(int $id, int $value): void {
        $this->number[$id] = $value;
    }

    public function isChoosing(int $id): bool {
        return $this->choosing[$id];
    }

    public function setChoosing(int $id, bool $value): void {
        $this->choosing[$id] = $value;
    }

    public function maxNumber(): int {
        return max($this->number);
    }
}

interface ProcessInterface {
    public function getId(): int;
    public function step(): void;
    public function isDone(): bool;
}

class BakeryProcess implements ProcessInterface {
    private int $id;
    private BakeryState $state;
    private string $status; // 'start', 'choosing', 'waiting', 'critical', 'exit', 'done'
    private bool $inCritical;
    private static int $criticalCount = 0;

    public function __construct(int $id, BakeryState $state) {
        $this->id = $id;
        $this->state = $state;
        $this->status = 'start';
        $this->inCritical = false;
    }

    public function getId(): int {
        return $this->id;
    }

    public function isDone(): bool {
        return $this->status === 'done';
    }

    public function step(): void {
        switch ($this->status) {
            case 'start':
                $this->status = 'choosing';
                break;
            case 'choosing':
                $this->state->setChoosing($this->id, true);
                $max = $this->state->maxNumber();
                $this->state->setNumber($this->id, $max + 1);
                $this->state->setChoosing($this->id, false);
                $this->status = 'waiting';
                break;
            case 'waiting':
                foreach ($this->state->number as $j => $num) {
                    if ($j === $this->id) {
                        continue;
                    }
                    if ($this->state->isChoosing($j)) {
                        return; // wait
                    }
                    if ($num !== 0 && ($num < $this->state->getNumber($this->id) || ($num === $this->state->getNumber($this->id) && $j < $this->id))) {
                        return; // wait
                    }
                }
                $this->status = 'critical';
                break;
            case 'critical':
                $this->enterCritical();
                $this->status = 'exit';
                break;
            case 'exit':
                $this->exitCritical();
                $this->status = 'done';
                break;
            case 'done':
                // nothing
                break;
        }
    }

    private function enterCritical(): void {
        if ($this->inCritical) {
            throw new RuntimeException("Process {$this->id} already in critical");
        }
        $this->inCritical = true;
        self::$criticalCount++;
        assert(self::$criticalCount <= 1, "Mutual exclusion violated by process {$this->id}");
    }

    private function exitCritical(): void {
        if (!$this->inCritical) {
            throw new RuntimeException("Process {$this->id} not in critical");
        }
        $this->inCritical = false;
        $this->state->setNumber($this->id, 0);
        self::$criticalCount--;
    }

    public static function getCriticalCount(): int {
        return self::$criticalCount;
    }

    public static function resetCriticalCount(): void {
        self::$criticalCount = 0;
    }
}
