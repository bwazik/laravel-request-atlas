<?php

namespace RequestAtlas\Data;

class Node
{
    /**
     * @var string Unique identifier for this node within the trace.
     */
    public string $id;

    /**
     * @var string|null ID of the parent node, if any.
     */
    public ?string $parentId = null;

    /**
     * @var string Type of the node (e.g., 'database', 'event', 'controller').
     */
    public string $type;

    /**
     * @var string Human-readable label for the node.
     */
    public string $label;

    /**
     * @var float Time offset in microseconds from the start of the trace.
     */
    public float $startOffset;

    /**
     * @var float|null Duration in milliseconds. Null if not yet finished.
     */
    public ?float $duration = null;

    /**
     * @var array Contextual data (SQL query, bindings, exception details, etc).
     */
    public array $payload = [];

    /**
     * @var string Severity level ('info', 'warning', 'error').
     */
    public string $severity = 'info';

    public function __construct(
        string $id,
        string $type,
        string $label,
        float $startOffset
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->label = $label;
        $this->startOffset = $startOffset;
    }

    public function setParent(?string $parentId): void
    {
        $this->parentId = $parentId;
    }

    public function end(float $duration): void
    {
        $this->duration = $duration;
    }

    public function addPayload(string $key, mixed $value): void
    {
        $this->payload[$key] = $value;
    }

    public function markAsError(): void
    {
        $this->severity = 'error';
    }

    public function markAsWarning(): void
    {
        $this->severity = 'warning';
    }
}
