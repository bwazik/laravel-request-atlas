<?php

namespace RequestAtlas\Tests\Feature;

use RequestAtlas\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class AnalyzeTraceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_analyze_a_trace_and_detect_n_plus_one()
    {
        $traceId = 'trace-789';

        // 1. Insert Trace
        DB::table('atlas_traces')->insert([
            'id' => $traceId,
            'method' => 'GET',
            'uri' => 'users',
            'status' => 200,
            'start_time' => 1000.0,
            'end_time' => 1000.2,
            'duration_ms' => 200.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Insert Duplicate Nodes (N+1)
        $sql = "SELECT * FROM profiles WHERE user_id = '123'";
        DB::table('atlas_nodes')->insert([
            [
                'id' => 'q1',
                'trace_id' => $traceId,
                'parent_id' => null,
                'type' => 'database',
                'label' => $sql,
                'start_offset' => 10.0,
                'duration_ms' => 5.0,
                'severity' => 'info',
                'payload' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'q2',
                'trace_id' => $traceId,
                'parent_id' => null,
                'type' => 'database',
                'label' => $sql,
                'start_offset' => 20.0,
                'duration_ms' => 5.0,
                'severity' => 'info',
                'payload' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // 3. Run Analyze Command
        $this->artisan("atlas:analyze {$traceId}")
            ->expectsOutputToContain("Analysis Report: {$traceId}")
            ->expectsOutputToContain("Potential N+1 Queries Detected")
            ->expectsOutputToContain("2x executions of")
            ->expectsOutputToContain($sql)
            ->assertExitCode(0);
    }

    /** @test */
    public function it_detects_slow_operations()
    {
        $traceId = 'trace-slow';

        DB::table('atlas_traces')->insert([
            'id' => $traceId,
            'method' => 'GET',
            'uri' => 'slow-page',
            'status' => 200,
            'start_time' => 1000.0,
            'end_time' => 1000.5,
            'duration_ms' => 500.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('atlas_nodes')->insert([
            'id' => 'slow-node',
            'trace_id' => $traceId,
            'parent_id' => null,
            'type' => 'database',
            'label' => 'VERY SLOW QUERY',
            'start_offset' => 10.0,
            'duration_ms' => 150.0, // > 100ms threshold
            'severity' => 'info',
            'payload' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan("atlas:analyze {$traceId}")
            ->expectsOutputToContain("VERY SLOW QUERY")
            ->assertExitCode(0);
    }
}
