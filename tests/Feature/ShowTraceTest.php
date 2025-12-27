<?php

namespace RequestAtlas\Tests\Feature;

use RequestAtlas\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class ShowTraceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_show_a_trace_with_nodes()
    {
        $traceId = 'trace-456';

        // 1. Insert Trace
        DB::table('atlas_traces')->insert([
            'id' => $traceId,
            'method' => 'POST',
            'uri' => 'api/data',
            'status' => 201,
            'start_time' => 1000.0,
            'end_time' => 1000.1,
            'duration_ms' => 100.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Insert Nodes
        DB::table('atlas_nodes')->insert([
            [
                'id' => 'node-1',
                'trace_id' => $traceId,
                'parent_id' => null,
                'type' => 'controller',
                'label' => 'DataController@store',
                'start_offset' => 0.0,
                'duration_ms' => 80.0,
                'severity' => 'info',
                'payload' => json_encode(['foo' => 'bar']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'node-2',
                'trace_id' => $traceId,
                'parent_id' => 'node-1',
                'type' => 'database',
                'label' => "INSERT INTO table VALUES ('value')", // Simulate interpolated
                'start_offset' => 10.0,
                'duration_ms' => 20.0,
                'severity' => 'info',
                'payload' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // 3. Run Command
        $this->artisan("atlas:show {$traceId}")
            ->expectsOutputToContain("Request: POST api/data")
            ->expectsOutputToContain("DataController@store")
            ->expectsOutputToContain("INSERT INTO table VALUES ('value')")
            ->assertExitCode(0);
    }

    /** @test */
    public function it_returns_failure_if_trace_not_found()
    {
        $this->artisan('atlas:show non-existent')
            ->expectsOutput("Trace [non-existent] not found.")
            ->assertExitCode(1);
    }
}
