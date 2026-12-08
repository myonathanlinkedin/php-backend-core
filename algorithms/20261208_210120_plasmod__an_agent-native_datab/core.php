<?php
declare(strict_types=1);

/**
 * Immutable representation of a single event.
 */
final class Event
{
    private int $id;
    private string $agentId;
    private string $type;
    /** @var array<string,mixed> */
    private array $payload;
    private int $timestamp;

    public function __construct(int $id, string $agentId, string $type, array $payload, int $timestamp)
    {
        $this->id = $id;
        $this->agentId = $agentId;
        $this->type = $type;
        $this->payload = $payload;
        $this->timestamp = $timestamp;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getAgentId(): string
    {
        return $this->agentId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return array<string,mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }
}

/**
 * Holds all events for a single agent and derives state/evidence.
 */
final class AgentMemory
{
    /** @var Event[] */
    private array $events = [];

    /**
     * Add an event to the agent's log.
     */
    public function addEvent(Event $event): void
    {
        $this->events[] = $event;
    }

    /**
     * @return Event[]
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    /**
     * Compute the current state by applying events in chronological order.
     *
     * @return array<string,mixed>
     */
    public function computeState(): array
    {
        $state = [];
        $sorted = $this->events;
        usort($sorted, static fn(Event $a, Event $b) => $a->getTimestamp() <=> $b->getTimestamp());

        foreach ($sorted as $event) {
            foreach ($event->getPayload() as $key => $value) {
                $state[$key] = $value;
            }
        }
        return $state;
    }

    /**
     * Return ordered list of event IDs that contributed to a given state key.
     *
     * @param string $key
     * @return int[]
     */
    public function getEvidence(string $key): array
    {
        $evidence = [];
        $sorted = $this->events;
        usort($sorted, static fn(Event $a, Event $b) => $a->getTimestamp() <=> $b->getTimestamp());

        foreach ($sorted as $event) {
            if (array_key_exists($key, $event->getPayload())) {
                $evidence[] = $event->getId();
            }
        }
        return $evidence;
    }
}

/**
 * Top‑level in‑memory database managing multiple agents.
 */
final class PlasmodDB
{
    /** @var array<string,AgentMemory> */
    private array $agents = [];

    private int $nextEventId = 1;

    /**
     * Record a new event.
     *
     * @param string $agentId
     * @param string $type
     * @param array<string,mixed> $payload
     * @param int $timestamp Unix timestamp (must be >=0)
     */
    public function addEvent(string $agentId, string $type, array $payload, int $timestamp): void
    {
        if ($timestamp < 0) {
            throw new InvalidArgumentException('Timestamp must be non‑negative');
        }
        $event = new Event($this->nextEventId++, $agentId, $type, $payload, $timestamp);
        if (!isset($this->agents[$agentId])) {
            $this->agents[$agentId] = new AgentMemory();
        }
        $this->agents[$agentId]->addEvent($event);
    }

    /**
     * Retrieve the derived state for an agent.
     *
     * @param string $agentId
     * @return array<string,mixed>
     */
    public function getState(string $agentId): array
    {
        return $this->agents[$agentId]->computeState() ?? [];
    }

    /**
     * Retrieve evidence (event IDs) for a specific state key.
     *
     * @param string $agentId
     * @param string $key
     * @return int[]
     */
    public function getEvidence(string $agentId, string $key): array
    {
        return $this->agents[$agentId]->getEvidence($key) ?? [];
    }

    /**
     * Get all events for an agent (chronological order).
     *
     * @param string $agentId
     * @return Event[]
     */
    public function getEvents(string $agentId): array
    {
        if (!isset($this->agents[$agentId])) {
            return [];
        }
        $events = $this->agents[$agentId]->getEvents();
        usort($events, static fn(Event $a, Event $b) => $a->getTimestamp() <=> $b->getTimestamp());
        return $events;
    }
}
