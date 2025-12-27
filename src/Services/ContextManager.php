<?php

namespace RequestAtlas\Services;

class ContextManager
{
    /**
     * @var string[] Stack of active node IDs. The first element is the Trace ID (root).
     */
    private array $stack = [];

    /**
     * Initialize the context manager.
     *
     * @param string|null $rootId Optional root ID (usually Trace ID). Can be set later if needed.
     */
    public function __construct(?string $rootId = null)
    {
        if ($rootId) {
            $this->stack[] = $rootId;
        }
    }

    /**
     * Check if a trace context is currently active (i.e., we have a root ID).
     */
    public function isActive(): bool
    {
        return !empty($this->stack);
    }

    /**
     * Start a new scope by pushing a Node ID onto the stack.
     * Any subsequent nodes created will use this ID as their parent.
     */
    public function push(string $nodeId): void
    {
        $this->stack[] = $nodeId;
    }

    /**
     * End the current scope by popping the top Node ID.
     * Returns the popped ID.
     *
     * @return string|null The ID that was just popped, or null if stack was empty (should not happen in normal flow).
     */
    public function pop(): ?string
    {
        if (count($this->stack) <= 1) {
            // Never pop the root Trace ID. 
            // If we are at root, or empty, return null or handle gracefully.
            return null;
        }

        return array_pop($this->stack);
    }

    /**
     * Get the ID of the current active scope.
     * This is the parent ID for any new node being created right now.
     */
    public function getCurrentParentId(): ?string
    {
        if (empty($this->stack)) {
            return null;
        }

        return end($this->stack);
    }

    /**
     * Reset the stack, optionally setting a new root ID.
     */
    public function reset(?string $rootId = null): void
    {
        $this->stack = [];
        if ($rootId) {
            $this->stack[] = $rootId;
        }
    }
}
