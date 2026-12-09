<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * Scheduler for a single processor handling both TT and ET jobs.
 *
 * The algorithm:
 *   1. Place all TT jobs at their fixed positions.
 *   2. Greedily schedule ET jobs in EDF order on the remaining slots.
 *
 * Time complexity: O(H + N_tt·D_tt + N_et·D_et) where H is the horizon,
 * D_* are job durations. Space complexity: O(H).
 */
final class Scheduler
{
    /**
     * @param TimeTriggeredJob[] $ttJobs
     * @param EventTriggeredJob[] $etJobs
     * @param int $horizon  Number of discrete time slots (>= 0).
     *
     * @return array<int, int|null>|false  Mapping slot => jobId (null = idle) or false if infeasible.
     */
    public function schedule(array $ttJobs, array $etJobs, int $horizon)
    {
        // Basic validation.
        if ($horizon < 0) {
            return false;
        }

        // Initialise schedule with null (idle) for each slot.
        $schedule = array_fill(0, $horizon, null);

        // -----------------------------------------------------------------
        // 1. Place Time‑Triggered jobs.
        // -----------------------------------------------------------------
        foreach ($ttJobs as $job) {
            $start = $job->getStart();
            $duration = $job->getDuration();

            // Zero‑duration TT jobs are trivially satisfied.
            if ($duration === 0) {
                continue;
            }

            // Bounds check.
            if ($start < 0 || $duration < 0 || $start + $duration > $horizon) {
                return false;
            }

            // Conflict detection.
            for ($t = $start; $t < $start + $duration; $t++) {
                if ($schedule[$t] !== null) {
                    // Slot already occupied.
                    return false;
                }
                $schedule[$t] = $job->getId();
            }
        }

        // -----------------------------------------------------------------
        // 2. Schedule Event‑Triggered jobs using Earliest Deadline First.
        // -----------------------------------------------------------------
        // Sort ET jobs by increasing deadline (stable sort preserves input order for ties).
        usort($etJobs, static function (EventTriggeredJob $a, EventTriggeredJob $b): int {
            return $a->getDeadline() <=> $b->getDeadline();
        });

        foreach ($etJobs as $job) {
            $release = $job->getRelease();
            $deadline = $job->getDeadline();
            $duration = $job->getDuration();

            // Zero‑duration ET jobs are trivially satisfied.
            if ($duration === 0) {
                continue;
            }

            // Bounds check.
            if ($release < 0 || $deadline < 0 || $duration < 0 || $release > $deadline || $deadline > $horizon) {
                return false;
            }

            $remaining = $duration;
            // Greedy fill from earliest possible slot.
            for ($t = $release; $t < $deadline && $remaining > 0; $t++) {
                if ($schedule[$t] === null) {
                    $schedule[$t] = $job->getId();
                    $remaining--;
                }
            }

            if ($remaining > 0) {
                // Not enough free slots before deadline.
                return false;
            }
        }

        return $schedule;
    }
}
