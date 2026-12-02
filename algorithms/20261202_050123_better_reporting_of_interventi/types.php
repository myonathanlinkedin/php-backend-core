<?php
declare(strict_types=1);

interface InterventionInterface
{
    public function getId(): string;
    public function getTitle(): string;
    public function getDescription(): string;
    /** @return array<int, string> */
    public function getSteps(): array;
    public function getExpectedOutcome(): string;
    public function getReplicationNotes(): ?string;
    public function validate(): void;
    /** @return array<string, mixed> */
    public function toArray(): array;
    public function toJson(): string;
    public function generateReport(): string;
}

final class ValidationException extends \Exception
{
}

/**
 * Immutable value object representing an intervention description.
 */
final class Intervention implements InterventionInterface
{
    private string $id;
    private string $title;
    private string $description;
    /** @var array<int, string> */
    private array $steps;
    private string $expectedOutcome;
    private ?string $replicationNotes;

    /**
     * @param array<int, string> $steps
     */
    public function __construct(
        string $id,
        string $title,
        string $description,
        array $steps,
        string $expectedOutcome,
        ?string $replicationNotes = null
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->steps = $steps;
        $this->expectedOutcome = $expectedOutcome;
        $this->replicationNotes = $replicationNotes;
        $this->validate();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /** @return array<int, string> */
    public function getSteps(): array
    {
        return $this->steps;
    }

    public function getExpectedOutcome(): string
    {
        return $this->expectedOutcome;
    }

    public function getReplicationNotes(): ?string
    {
        return $this->replicationNotes;
    }

    public function validate(): void
    {
        if (trim($this->id) === '') {
            throw new ValidationException('Intervention ID must not be empty.');
        }
        if (trim($this->title) === '') {
            throw new ValidationException('Intervention title must not be empty.');
        }
        if (trim($this->description) === '') {
            throw new ValidationException('Intervention description must not be empty.');
        }
        if (empty($this->steps)) {
            throw new ValidationException('Intervention steps must contain at least one step.');
        }
        foreach ($this->steps as $idx => $step) {
            if (!is_string($step) || trim($step) === '') {
                throw new ValidationException("Step at index {$idx} must be a non‑empty string.");
            }
        }
        if (trim($this->expectedOutcome) === '') {
            throw new ValidationException('Expected outcome must not be empty.');
        }
        // replicationNotes is optional; no validation needed.
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'steps' => $this->steps,
            'expectedOutcome' => $this->expectedOutcome,
            'replicationNotes' => $this->replicationNotes,
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        // Use null coalescing for optional field.
        return new self(
            $data['id'] ?? '',
            $data['title'] ?? '',
            $data['description'] ?? '',
            $data['steps'] ?? [],
            $data['expectedOutcome'] ?? '',
            $data['replicationNotes'] ?? null
        );
    }

    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new ValidationException('Invalid JSON payload for Intervention.');
        }
        return self::fromArray($data);
    }

    public function generateReport(): string
    {
        $lines = [];
        $lines[] = "Intervention ID: {$this->id}";
        $lines[] = "Title: {$this->title}";
        $lines[] = "Description: {$this->description}";
        $lines[] = "Steps:";
        foreach ($this->steps as $i => $step) {
            $num = $i + 1;
            $lines[] = "  {$num}. {$step}";
        }
        $lines[] = "Expected Outcome: {$this->expectedOutcome}";
        $repNotes = $this->replicationNotes ?? 'N/A';
        $lines[] = "Replication Notes: {$repNotes}";
        return implode(PHP_EOL, $lines);
    }
}
