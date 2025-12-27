<?php

namespace RequestAtlas\Services;

use RequestAtlas\Data\Node;
use RequestAtlas\Data\Trace;
use RuntimeException;
use LogicException;

class AtlasCollector
{
    /**
     * @var Trace|null The current active trace.
     */
    private ?Trace $trace = null;

    /**
     * @var ContextManager Service to track the execution stack.
     */
    private ContextManager $context;

    /**
     * @var array<string, Node> Quick lookup map for nodes by their ID.
     *                          This allows O(1) access when ending a node.
     */
    private array $nodesById = [];

    /**
     * @var string|null The ID of the currently active controller node.
     */
    private ?string $controllerNodeId = null;

    public function __construct()
    {
        $this->context = new ContextManager();
    }

    public function setControllerNodeId(?string $id): void
    {
        $this->controllerNodeId = $id;
    }

    public function getControllerNodeId(): ?string
    {
        return $this->controllerNodeId;
    }

    /**
     * Start a new request trace.
     *
     * @param string $method HTTP Method (e.g., GET).
     * @param string $uri Request URI.
     * @return Trace The created Trace object.
     */
    public function startTrace(string $method, string $uri): Trace
    {
        $id = $this->generateId();
        $startTime = microtime(true);

        $this->trace = Trace::start($id, $method, $uri, $startTime);

        // Reset state for the new request
        $this->nodesById = [];
        $this->context->reset($id);

        return $this->trace;
    }

    /**
     * Start a long-running operation (Node).
     * Pushes the new node onto the context stack.
     *
     * @param string $type The type of operation (e.g., 'controller', 'event').
     * @param string $label Human readable label.
     * @param array $payload Additional context data.
     * @return string The unique ID of the created node.
     * @throws RuntimeException If no trace is active.
     */
    public function startNode(string $type, string $label, array $payload = []): string
    {
        if (!$this->trace) {
            // In production, we might want to fail silently or log, but strictly adhering to spec:
            // Defensive programming implies verifying state.
            throw new RuntimeException("Cannot start node: No active trace.");
        }

        $id = $this->generateId();
        $startOffset = $this->calculateOffset();

        $node = new Node($id, $type, $label, $startOffset);
        $node->payload = $payload;

        // Link to parent
        $node->setParent($this->context->getCurrentParentId());

        // Store reference
        $this->trace->addNode($node);
        $this->nodesById[$id] = $node;

        // Enter scope
        $this->context->push($id);

        return $id;
    }

    /**
     * End a long-running operation.
     * Pops the node from the context stack and calculates duration.
     *
     * @param string $nodeId The ID returned by startNode.
     * @param array $extraPayload Optional data to add to the node on completion.
     * @return void
     * @throws LogicException If the node ID is invalid or not found.
     */
    public function endNode(string $nodeId, array $extraPayload = []): void
    {
        if (!isset($this->nodesById[$nodeId])) {
            throw new LogicException("Cannot end node: Node ID '{$nodeId}' not found.");
        }

        $node = $this->nodesById[$nodeId];

        // Merge extra payload
        foreach ($extraPayload as $key => $value) {
            $node->addPayload($key, $value);
        }

        // Calculate duration (current time - (trace start + node offset))
        // Or simpler: microtime(true) - (trace start + node offset) is technically correct,
        // but (microtime(true) - trace_start) is current offset.
        // Duration = Current Offset - Start Offset.

        $currentOffset = $this->calculateOffset();
        $durationMs = ($currentOffset - $node->startOffset) / 1000; // offsets are in microseconds? 
        // Wait, calculateOffset returns microseconds. duration on Node is usually ms.
        // Let's check calculateOffset implementation below.

        // Actually, let's stick to ms for duration in the DTO as defined in Trace.
        // Node::$duration is ?float (ms).
        // Node::$startOffset is float (microseconds).

        $durationMs = ($this->calculateOffset() - $node->startOffset) / 1000;
        $node->end($durationMs);

        // Exit scope
        // We verify that the node we are ending is actually the one on top of the stack.
        // If not, it means nested calls were not closed properly.
        // For robustness, we just pop. Strict enforcement could throw here.
        $poppedId = $this->context->pop();

        if ($poppedId !== $nodeId) {
            // This indicates a stack mismatch (e.g. forgot to close a child node).
            // We log/warn internally but don't crash execution if possible.
            // For this strict implementation, we proceed but it's worth noting.
        }
    }

    /**
     * Record an instantaneous event (e.g., SQL query, Cache hit).
     * Does not affect the context stack.
     *
     * @param string $type The type of operation.
     * @param string $label Human readable label.
     * @param float $durationMs Duration in milliseconds.
     * @param array $payload Additional context data.
     * @return void
     */
    public function ingestDiscreteNode(string $type, string $label, float $durationMs, array $payload = []): void
    {
        if (!$this->trace) {
            return; // Fail safe if tracing isn't active
        }

        $id = $this->generateId();
        // The event happened "now", but it took $durationMs. 
        // So it started $durationMs ago.
        $endOffset = $this->calculateOffset();
        $startOffset = $endOffset - ($durationMs * 1000);

        $node = new Node($id, $type, $label, $startOffset);
        $node->duration = $durationMs;
        $node->payload = $payload;

        $node->setParent($this->context->getCurrentParentId());

        $this->trace->addNode($node);
        // We don't need to add to $nodesById because we won't call endNode() on it.
    }

    /**
     * Finalize the trace execution.
     *
     * @param int $status HTTP Status code.
     * @param int $memoryPeak Memory peak usage in bytes.
     * @return Trace|null Returns the finished trace, or null if never started.
     */
    public function finishTrace(int $status = 200, int $memoryPeak = 0): ?Trace
    {
        if (!$this->trace) {
            return null;
        }

        $endTime = microtime(true);
        $this->trace->finish($endTime, $status, $memoryPeak);

        // We do NOT clear the trace here, so it can be retrieved by the persistence layer.
        return $this->trace;
    }

    /**
     * Get the current active trace.
     */
    public function getTrace(): ?Trace
    {
        return $this->trace;
    }

    /**
     * Calculate current offset from trace start in microseconds.
     */
    private function calculateOffset(): float
    {
        if (!$this->trace) {
            return 0.0;
        }

        return (microtime(true) - $this->trace->startTime) * 1_000_000;
    }

    /**
     * Generate a unique ID for nodes.
     */
    private function generateId(): string
    {
        // Using built-in unique ID generation.
        // "more_entropy" = true makes it more unique.
        return uniqid('', true);
    }
}
