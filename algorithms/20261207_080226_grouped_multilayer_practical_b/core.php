<?php
declare(strict_types=1);

namespace PBFT;

/**
 * Message types used in PBFT.
 */
enum MessageType: string {
    case PRE_PREPARE = 'PRE_PREPARE';
    case PREPARE = 'PREPARE';
    case COMMIT = 'COMMIT';
}

/**
 * Immutable PBFT message.
 */
final class Message {
    public function __construct(
        public readonly MessageType $type,
        public readonly int $view,
        public readonly int $seq,
        public readonly string $digest,
        public readonly int $senderId
    ) {}
}

/**
 * Represents a node in the system.
 */
final class Node {
    /** @var array<int, Message[]> messages received per phase */
    private array $inbox = [];

    public function __construct(
        public readonly int $id,
        public readonly bool $faulty = false
    ) {}

    /**
     * Receive a message.
     */
    public function receive(Message $msg): void {
        $this->inbox[$msg->type->value][] = $msg;
    }

    /**
     * Return all messages of a given type.
     *
     * @return Message[]
     */
    public function getMessages(MessageType $type): array {
        return $this->inbox[$type->value] ?? [];
    }

    /**
     * Clear inbox (used between rounds).
     */
    public function reset(): void {
        $this->inbox = [];
    }
}

/**
 * Holds PBFT state for a single layer.
 */
final class LayerState {
    /** @var array<int, Node> */
    public array $nodes;
    /** @var int */
    public int $f; // max faulty nodes tolerated

    public function __construct(array $nodes, int $f) {
        $this->nodes = $nodes;
        $this->f = $f;
    }

    /**
     * Run a single PBFT instance on this layer.
     *
     * @param string $proposal The value to agree on.
     * @return string|null Decided value or null if consensus not reached.
     */
    public function run(string $proposal): ?string {
        $view = 0;
        $seq = 1;
        $digest = hash('sha256', $proposal, true);

        // Determine primary (deterministic: smallest node id)
        $primary = $this->selectPrimary();

        // Phase 1: PRE-PREPARE
        $prePrepare = new Message(MessageType::PRE_PREPARE, $view, $seq, $digest, $primary->id);
        foreach ($this->nodes as $node) {
            $node->receive($prePrepare);
        }

        // Phase 2: PREPARE
        foreach ($this->nodes as $node) {
            // Faulty nodes may send wrong digest or stay silent
            if ($node->faulty) {
                // 50% chance to send wrong digest, deterministic using id parity
                $faultDigest = ($node->id % 2 === 0) ? hash('sha256', $proposal . 'corrupt', true) : $digest;
                $msg = new Message(MessageType::PREPARE, $view, $seq, $faultDigest, $node->id);
                foreach ($this->nodes as $peer) {
                    $peer->receive($msg);
                }
                continue;
            }
            $msg = new Message(MessageType::PREPARE, $view, $seq, $digest, $node->id);
            foreach ($this->nodes as $peer) {
                $peer->receive($msg);
            }
        }

        // Phase 3: COMMIT
        foreach ($this->nodes as $node) {
            $prepareMsgs = $node->getMessages(MessageType::PREPARE);
            $validPrepare = $this->filterValidMessages($prepareMsgs, $digest);
            if (count($validPrepare) >= (2 * $this->f + 1)) {
                $msg = new Message(MessageType::COMMIT, $view, $seq, $digest, $node->id);
                foreach ($this->nodes as $peer) {
                    $peer->receive($msg);
                }
            }
        }

        // Decision: any node that sees 2f+1 matching COMMIT decides
        foreach ($this->nodes as $node) {
            $commitMsgs = $node->getMessages(MessageType::COMMIT);
            $validCommit = $this->filterValidMessages($commitMsgs, $digest);
            if (count($validCommit) >= (2 * $this->f + 1)) {
                return $proposal;
            }
        }

        return null;
    }

    private function selectPrimary(): Node {
        $minId = PHP_INT_MAX;
        $primary = null;
        foreach ($this->nodes as $node) {
            if ($node->id < $minId) {
                $minId = $node->id;
                $primary = $node;
            }
        }
        /** @var Node $primary */
        return $primary;
    }

    /**
     * @param Message[] $msgs
     * @param string $expectedDigest
     * @return Message[]
     */
    private function filterValidMessages(array $msgs, string $expectedDigest): array {
        $valid = [];
        foreach ($msgs as $msg) {
            if ($msg->digest === $expectedDigest) {
                $valid[$msg->senderId] = $msg; // deduplicate by sender
            }
        }
        return array_values($valid);
    }

    /**
     * Reset all nodes' inboxes.
     */
    public function resetNodes(): void {
        foreach ($this->nodes as $node) {
            $node->reset();
        }
    }
}

/**
 * Grouped Multilayer PBFT orchestrator.
 */
final class GroupedMultilayerPBFT {
    /** @var array<int, Node> */
    private array $allNodes;
    /** @var array<int, array<int>> groups: groupId => [nodeId,...] */
    private array $groups;
    /** @var array<int, array<int>> layers: layerId => [groupId,...] */
    private array $layers;
    /** @var int */
    private int $f; // max faulty per layer

    /**
     * @param array<int, Node> $nodes
     * @param array<int, array<int>> $groups
     * @param array<int, array<int>> $layers
     */
    public function __construct(array $nodes, array $groups, array $layers) {
        $this->allNodes = $nodes;
        $this->groups = $groups;
        $this->layers = $layers;
        $n = count($nodes);
        $this->f = intdiv($n - 1, 3);
    }

    /**
     * Run consensus across all layers.
     *
     * @param string $proposal
     * @return string|null Decided value or null if no layer decides.
     */
    public function run(string $proposal): ?string {
        $decisions = [];

        foreach ($this->layers as $layerId => $groupIds) {
            $layerNodes = $this->collectNodesFromGroups($groupIds);
            $layerState = new LayerState($layerNodes, $this->f);
            $result = $layerState->run($proposal);
            $layerState->resetNodes();
            if ($result !== null) {
                $decisions[$result] = ($decisions[$result] ?? 0) + 1;
            }
        }

        if (empty($decisions)) {
            return null;
        }

        // Return value with majority across layers (deterministic tie‑break by lexicographic order)
        arsort($decisions);
        $top = array_key_first($decisions);
        return $top;
    }

    /**
     * @param array<int> $groupIds
     * @return array<int, Node>
     */
    private function collectNodesFromGroups(array $groupIds): array {
        $nodes = [];
        foreach ($groupIds as $gid) {
            foreach ($this->groups[$gid] as $nid) {
                $nodes[$nid] = $this->allNodes[$nid];
            }
        }
        return $nodes;
    }
}

// End of core.php
?>
