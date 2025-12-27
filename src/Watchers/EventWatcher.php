<?php

namespace RequestAtlas\Watchers;

use Illuminate\Contracts\Events\Dispatcher;
use RequestAtlas\Services\AtlasCollector;

class EventWatcher
{
    protected AtlasCollector $collector;

    /**
     * @var array<string, int> Count of repetitive events.
     */
    protected array $eventCounts = [];

    /**
     * @var array<string, float> Cumulative time for repetitive events.
     */
    protected array $eventDuration = [];

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function register(Dispatcher $events): void
    {
        $events->listen('*', [$this, 'handleEvent']);
        
        // Use a high-priority terminating callback to flush aggregated events
        app()->terminating(function () {
            $this->flushAggregatedEvents();
        });
    }

    public function handleEvent(string $eventName, array $payload): void
    {
        // 1. Completely ignore view events (captured by ViewWatcher) and internal noise
        if ($this->shouldIgnore($eventName)) {
            return;
        }

        // 2. Aggregate repetitive events (both framework and app events)
        $this->eventCounts[$eventName] = ($this->eventCounts[$eventName] ?? 0) + 1;
    }

    protected function flushAggregatedEvents(): void
    {
        foreach ($this->eventCounts as $name => $count) {
            $isFramework = $this->isFrameworkEvent($name);
            
            // If it's a framework event and we are hiding them, group them under one node
            if ($isFramework && config('atlas.events.hide_framework', true)) {
                $this->frameworkEventTotal += $count;
                continue;
            }

            // Otherwise, record the event (with a count if > 1)
            $this->collector->ingestDiscreteNode(
                type: 'event',
                label: $count > 1 ? "{$name} (x{$count})" : $name,
                durationMs: 0.001, // Use a tiny non-zero value to indicate it happened but was too fast to measure
                payload: [
                    'event' => $name,
                    'count' => $count,
                    'is_framework' => $isFramework,
                    'type' => $isFramework ? 'framework_event' : 'app_event'
                ]
            );
        }

        if ($this->frameworkEventTotal > 0) {
            $this->collector->ingestDiscreteNode(
                type: 'event',
                label: "Framework Internal Events (x{$this->frameworkEventTotal})",
                durationMs: 0.001,
                payload: [
                    'event' => 'framework_internal',
                    'count' => $this->frameworkEventTotal,
                    'is_framework' => true,
                    'note' => 'Hidden to reduce noise. These include Eloquent booting, routing, and system events.'
                ]
            );
        }
    }

    private int $frameworkEventTotal = 0;

    protected function isFrameworkEvent(string $event): bool
    {
        return str_starts_with($event, 'illuminate.') 
            || str_starts_with($event, 'eloquent.')
            || str_starts_with($event, 'bootstrapped.')
            || str_contains($event, 'Illuminate\\');
    }

    protected function shouldIgnore(string $event): bool
    {
        $toIgnore = [
            'creating:*',
            'composing:*',
            'illuminate.log',
            'illuminate.query.*',
            '*telescope*',
            '*atlas*',
        ];

        foreach ($toIgnore as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $event)) return true;
        }

        return false;
    }
}