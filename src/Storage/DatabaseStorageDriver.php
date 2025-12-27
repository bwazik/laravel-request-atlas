<?php

namespace RequestAtlas\Storage;

use Illuminate\Database\ConnectionInterface;
use RequestAtlas\Contracts\StorageDriver;
use RequestAtlas\Data\Node;
use RequestAtlas\Data\Trace;
use RequestAtlas\Support\DataScrubber;
use RuntimeException;

class DatabaseStorageDriver implements StorageDriver
{
    protected ConnectionInterface $db;
    protected DataScrubber $scrubber;

    public function __construct(ConnectionInterface $db)
    {
        $this->db = $db;
        $this->scrubber = new DataScrubber();
    }

    public function save(Trace $trace): void
    {
        if (config('atlas.scrubbing.enabled', true)) {
            $this->scrubTrace($trace);
        }

        // Use a transaction to ensure trace and nodes are saved atomically
        $this->db->transaction(function () use ($trace) {
            
            // 1. Insert Trace
            $this->db->table('atlas_traces')->insert([
                'id' => $trace->id,
                'method' => $trace->method,
                'uri' => $trace->uri,
                'status' => $trace->status,
                'start_time' => $trace->startTime,
                'end_time' => $trace->endTime,
                'duration_ms' => $trace->duration,
                'memory_peak' => $trace->memoryPeak,
                'meta' => json_encode($trace->meta),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Prepare Nodes for Batch Insert
            $nodesData = [];
            $now = now();

            foreach ($trace->nodes as $node) {
                $nodesData[] = [
                    'id' => $node->id,
                    'trace_id' => $trace->id,
                    'parent_id' => $node->parentId,
                    'type' => $node->type,
                    'label' => substr($node->label, 0, 255),
                    'start_offset' => $node->startOffset,
                    'duration_ms' => $node->duration,
                    'severity' => $node->severity,
                    'payload' => json_encode($node->payload),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Chunk inserts to avoid placeholder limits
            foreach (array_chunk($nodesData, 500) as $chunk) {
                $this->db->table('atlas_nodes')->insert($chunk);
            }
        });
    }

    protected function scrubTrace(Trace $trace): void
    {
        $trace->meta = $this->scrubber->scrub($trace->meta);
        
        foreach ($trace->nodes as $node) {
            $node->payload = $this->scrubber->scrub($node->payload);
            // Also scrub the label if it's a database query containing sensitive info
            if ($node->type === 'database') {
                $node->label = $this->scrubber->scrub($node->label);
            }
        }
    }

    public function find(string $id): ?Trace
    {
        // 1. Fetch Trace
        $traceRow = $this->db->table('atlas_traces')->where('id', $id)->first();

        if (!$traceRow) {
            return null;
        }

        $trace = Trace::start(
            $traceRow->id,
            $traceRow->method,
            $traceRow->uri,
            (float) $traceRow->start_time
        );

        $trace->finish(
            (float) $traceRow->end_time,
            (int) $traceRow->status,
            (int) $traceRow->memory_peak
        );
        
        $meta = json_decode($traceRow->meta, true);
        if (is_array($meta)) {
            $trace->meta = $meta;
        }

        // 2. Fetch Nodes
        $nodeRows = $this->db->table('atlas_nodes')
            ->where('trace_id', $id)
            ->orderBy('start_offset', 'asc')
            ->get();

        foreach ($nodeRows as $row) {
            $node = new Node(
                $row->id,
                $row->type,
                $row->label,
                (float) $row->start_offset
            );

            $node->setParent($row->parent_id);
            if ($row->duration_ms !== null) {
                $node->end((float) $row->duration_ms);
            }
            
            $node->severity = $row->severity;

            $payload = json_decode($row->payload, true);
            if (is_array($payload)) {
                $node->payload = $payload;
            }

            $trace->addNode($node);
        }

        return $trace;
    }

    public function latest(int $limit = 20, array $filters = []): array
    {
        $query = $this->db->table('atlas_traces');
        $nPlusOneIgnores = config('atlas.ignore.n_plus_one', []);

        // Cursor Pagination Logic
        if (isset($filters['cursor'])) {
            $cursorRow = $this->db->table('atlas_traces')->where('id', $filters['cursor'])->first();
            if ($cursorRow) {
                $query->where('created_at', '<', $cursorRow->created_at);
            }
        }

        if ($filters['slow'] ?? false) {
            $query->where('duration_ms', '>', 100);
        }

        if ($filters['failed'] ?? false) {
            $query->where('status', '>=', 500);
        }

        if ($filters['has_n_plus_one'] ?? false) {
            $query->whereIn('id', function ($sub) use ($nPlusOneIgnores) {
                $sub->select('trace_id')
                    ->from('atlas_nodes')
                    ->where('type', 'database');
                
                foreach ($nPlusOneIgnores as $pattern) {
                    $sqlPattern = str_replace('*', '%', $pattern);
                    $sub->where('label', 'not like', "%{$sqlPattern}%");
                }

                $sub->groupBy('trace_id', 'label')
                    ->havingRaw('COUNT(*) > 1');
            });
        }

        $rows = $query->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $traces = [];

        // Pre-fetch which trace IDs in this set have N+1 issues
        $traceIds = $rows->pluck('id')->toArray();
        $nPlusOneQuery = $this->db->table('atlas_nodes')
            ->whereIn('trace_id', $traceIds)
            ->where('type', 'database');

        foreach ($nPlusOneIgnores as $pattern) {
            $sqlPattern = str_replace('*', '%', $pattern);
            $nPlusOneQuery->where('label', 'not like', "%{$sqlPattern}%");
        }

        $nPlusOneTraceIds = $nPlusOneQuery->groupBy('trace_id', 'label')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('trace_id')
            ->unique()
            ->toArray();

        foreach ($rows as $row) {
            $trace = Trace::start(
                $row->id,
                $row->method,
                $row->uri,
                (float) $row->start_time
            );

            $trace->finish(
                (float) $row->end_time,
                (int) $row->status,
                (int) $row->memory_peak
            );

            $trace->has_n_plus_one = in_array($row->id, $nPlusOneTraceIds);
            
            $traces[] = $trace;
        }

        return $traces;
    }

    public function getStatistics(): array
    {
        $total = $this->db->table('atlas_traces')->count();
        
        if ($total === 0) {
            return [
                'total_traces' => 0,
                'avg_duration' => 0.0,
                'max_duration' => 0.0,
                'slowest_trace_id' => null,
                'popular_uris' => [],
            ];
        }

        $avg = $this->db->table('atlas_traces')->avg('duration_ms');
        $maxRow = $this->db->table('atlas_traces')->orderBy('duration_ms', 'desc')->select('id', 'duration_ms')->first();
        
        $popular = $this->db->table('atlas_traces')
            ->select('uri', $this->db->raw('count(*) as count'))
            ->groupBy('uri')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'uri')
            ->toArray();

        return [
            'total_traces' => $total,
            'avg_duration' => (float) $avg,
            'max_duration' => (float) ($maxRow->duration_ms ?? 0.0),
            'slowest_trace_id' => $maxRow->id ?? null,
            'popular_uris' => $popular,
        ];
    }

    public function prune(int $keep): int
    {
        $cutoffRow = $this->db->table('atlas_traces')
            ->orderBy('created_at', 'desc')
            ->offset($keep)
            ->limit(1)
            ->select('created_at')
            ->first();

        if (!$cutoffRow) {
            return 0;
        }

        return $this->db->table('atlas_traces')
            ->where('created_at', '<', $cutoffRow->created_at)
            ->delete();
    }

    public function clear(): void
    {
        $this->db->table('atlas_nodes')->truncate();
        $this->db->table('atlas_traces')->delete(); 
    }
}