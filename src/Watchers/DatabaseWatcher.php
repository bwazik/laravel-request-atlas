<?php

namespace RequestAtlas\Watchers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use RequestAtlas\Services\AtlasCollector;

class DatabaseWatcher
{
    /**
     * @var AtlasCollector
     */
    protected AtlasCollector $collector;

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    /**
     * Register the listener with the Event Dispatcher.
     *
     * @param Dispatcher $events
     * @return void
     */
    public function register(Dispatcher $events): void
    {
        $events->listen(QueryExecuted::class, [$this, 'recordQuery']);
    }

    /**
     * Handle the QueryExecuted event.
     *
     * @param QueryExecuted $event
     * @return void
     */
    public function recordQuery(QueryExecuted $event): void
    {
        // 1. Ignore Atlas internal queries
        if (str_contains($event->sql, 'atlas_traces') || str_contains($event->sql, 'atlas_nodes')) {
            return;
        }

        // 2. Ignore configured query patterns
        $ignoredPatterns = config('atlas.ignore.queries', []);
        foreach ($ignoredPatterns as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $event->sql)) {
                return;
            }
        }

        // Laravel provides time in milliseconds
        $duration = $event->time;
        
        // Interpolate bindings for a readable label
        $label = $this->interpolateQuery($event->sql, $event->bindings);

        $payload = [
            'raw_sql' => $event->sql,
            'bindings' => $event->bindings,
            'connection' => $event->connectionName,
            'time_ms' => $event->time,
        ];

        // Report to collector as an atomic, discrete event
        $this->collector->ingestDiscreteNode(
            type: 'database',
            label: $label,
            durationMs: $duration,
            payload: $payload
        );
    }

    /**
     * Replace prepared statement placeholders with actual values.
     */
    protected function interpolateQuery(string $sql, array $bindings): string
    {
        foreach ($bindings as $binding) {
            $value = is_string($binding) ? "'{$binding}'" : $binding;
            if (is_bool($value)) $value = $value ? '1' : '0';
            if (is_null($value)) $value = 'NULL';
            if ($binding instanceof \DateTimeInterface) $value = "'{$binding->format('Y-m-d H:i:s')}'";

            $sql = preg_replace('/[?]/', (string) $value, $sql, 1);
        }

        return $sql;
    }
}
