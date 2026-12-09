<?php
declare(strict_types=1);

/**
 * Interface for a generic job.
 */
interface JobInterface
{
    public function getId(): int;
}

/**
 * Time‑triggered (TT) job that must execute at a fixed start time.
 */
final class TimeTriggeredJob implements JobInterface
{
    private int $id;
    private int $start;
    private int $duration;

    public function __construct(int $id, int $start, int $duration)
    {
        $this->id = $id;
        $this->start = $start;
        $this->duration = $duration;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getStart(): int
    {
        return $this->start;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }
}

/**
 * Event‑triggered (ET) job that can be scheduled any time after its release
 * and before its deadline.
 */
final class EventTriggeredJob implements JobInterface
{
    private int $id;
    private int $release;
    private int $deadline;
    private int $duration;

    public function __construct(int $id, int $release, int $deadline, int $duration)
    {
        $this->id = $id;
        $this->release = $release;
        $this->deadline = $deadline;
        $this->duration = $duration;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getRelease(): int
    {
        return $this->release;
    }

    public function getDeadline(): int
    {
        return $this->deadline;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }
}
