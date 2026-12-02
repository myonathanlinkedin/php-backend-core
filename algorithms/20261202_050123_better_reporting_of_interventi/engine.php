<?php
declare(strict_types=1);

require_once __DIR__ . '/types.php';

/**
 * Registry for managing multiple Intervention objects.
 */
final class InterventionRegistry
{
    /** @var array<string, Intervention> */
    private array $interventions = [];

    public function add(Intervention $intervention): void
    {
        $id = $intervention->getId();
        if (isset($this->interventions[$id])) {
            throw new ValidationException("Intervention with ID '{$id}' already exists in the registry.");
        }
        $this->interventions[$id] = $intervention;
    }

    public function get(string $id): ?Intervention
    {
        return $this->interventions[$id] ?? null;
    }

    /**
     * @return Intervention[]
     */
    public function list(): array
    {
        return array_values($this->interventions);
    }

    /**
     * Search interventions where title or description contains the keyword (case‑insensitive).
     *
     * @return Intervention[]
     */
    public function findByKeyword(string $keyword): array
    {
        $keyword = mb_strtolower($keyword);
        $matches = [];
        foreach ($this->interventions as $intervention) {
            $title = mb_strtolower($intervention->getTitle());
            $desc = mb_strtolower($intervention->getDescription());
            if (mb_strpos($title, $keyword) !== false || mb_strpos($desc, $keyword) !== false) {
                $matches[] = $intervention;
            }
        }
        return $matches;
    }

    public function generateCombinedReport(): string
    {
        $reports = [];
        foreach ($this->interventions as $intervention) {
            $reports[] = $intervention->generateReport();
        }
        return implode(PHP_EOL . str_repeat('=', 40) . PHP_EOL, $reports);
    }
}
