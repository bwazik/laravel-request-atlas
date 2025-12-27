<?php

namespace RequestAtlas\Watchers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Cache\Events\RetrievingKey;
use RequestAtlas\Services\AtlasCollector;

class CacheWatcher
{
    protected AtlasCollector $collector;

    /**
     * @var array<string, string> Stack to track start of retrieval.
     */
    protected array $activeChecks = [];

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function register(Dispatcher $events): void
    {
        // Start timing
        $events->listen(RetrievingKey::class, [$this, 'handleRetrieving']);

        // End timing
        $events->listen(CacheHit::class, [$this, 'handleHit']);
        $events->listen(CacheMissed::class, [$this, 'handleMiss']);
        $events->listen(KeyWritten::class, [$this, 'handleWrite']);
    }

    public function handleRetrieving(RetrievingKey $event): void
    {
        if ($this->shouldIgnore($event->key)) return;

        $id = $this->collector->startNode(
            type: 'cache',
            label: "Checking Cache: {$event->key}",
            payload: [
                'action' => 'checking',
                'key' => $event->key,
                'tags' => $event->tags ?? [],
            ]
        );

        $this->activeChecks[$event->key] = $id;
    }

    public function handleHit(CacheHit $event): void
    {
        $this->finish('hit', $event->key, $event->tags ?? []);
    }

    public function handleMiss(CacheMissed $event): void
    {
        $this->finish('miss', $event->key, $event->tags ?? []);
    }

    public function handleWrite(KeyWritten $event): void
    {
        // Writes are usually discrete, let's treat them as instant for now 
        // unless we want to wrap the whole store operation.
        $this->record('write', $event->key, $event->tags ?? [], $event->seconds, $event->value);
    }

    private function finish(string $action, string $key, array $tags): void
    {
        if (isset($this->activeChecks[$key])) {
            $id = $this->activeChecks[$key];
            $this->collector->endNode($id, [
                'action' => $action,
                'hit' => $action === 'hit'
            ]);
            unset($this->activeChecks[$key]);
        }
    }

    private function shouldIgnore(string $key): bool
    {
        $ignoredPatterns = config('atlas.ignore.cache', []);
        foreach ($ignoredPatterns as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $key)) {
                return true;
            }
        }
        return false;
    }

    private function record(string $action, string $key, array $tags, $ttl = null, $value = null): void
    {
        if ($this->shouldIgnore($key)) return;

        $payload = [
            'action' => $action,
            'key' => $key,
            'tags' => $tags,
        ];

        if ($ttl !== null) {
            $payload['ttl'] = $ttl;
        }

        if ($value !== null) {
            $payload['value_type'] = get_debug_type($value);
        }

        $this->collector->ingestDiscreteNode(
            type: 'cache',
            label: "Cache " . strtoupper($action) . ": {$key}",
            durationMs: 0.1, 
            payload: $payload
        );
    }
}