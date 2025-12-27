<?php

namespace RequestAtlas\Contracts;

use RequestAtlas\Data\Trace;

interface StorageDriver
{
    /**
     * Persist a completed trace and its nodes to storage.
     *
     * @param Trace $trace
     * @return void
     */
    public function save(Trace $trace): void;

    /**
     * Retrieve a trace by its ID.
     * Must fully reconstruct the Trace and all its Nodes.
     *
     * @param string $id
     * @return Trace|null
     */
    public function find(string $id): ?Trace;

    /**
     * Retrieve the most recent traces.
     * Should NOT load nodes for performance.
     *
     * @param int $limit
     * @param array $filters Supported: slow, failed, has_n_plus_one
     * @return Trace[]
     */
    public function latest(int $limit = 20, array $filters = []): array;

    /**
     * Get high-level statistics for the stored traces.
     *
     * @return array{
     *    total_traces: int,
     *    avg_duration: float,
     *    max_duration: float,
     *    slowest_trace_id: ?string,
     *    popular_uris: array<string, int>
     * }
     */
    public function getStatistics(): array;

    /**
     * Prune old traces, keeping only the most recent N.
     *
     * @param int $keep
     * @return int Number of deleted traces.
     */
    public function prune(int $keep): int;

    /**
     * Clear all traces from storage.
     *
     * @return void
     */
    public function clear(): void;
}
