<?php

namespace RequestAtlas\Tests\Feature;

use RequestAtlas\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class ListTracesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_list_empty_traces()
    {
        $this->artisan('atlas:list')
            ->expectsOutput('No traces found.')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_list_captured_traces()
    {
        // 1. Manually insert a trace into the database
        DB::table('atlas_traces')->insert([
            'id' => 'test-trace-123',
            'method' => 'GET',
            'uri' => 'test-uri',
            'status' => 200,
            'start_time' => 1000.0,
            'end_time' => 1000.1,
            'duration_ms' => 100.0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Run the command and verify output
        $this->artisan('atlas:list')
            ->expectsOutputToContain('test-uri')
            ->assertExitCode(0);
    }

    /** @test */
    public function it_can_filter_traces()
    {
        // 1. Insert one slow trace and one fast trace
        DB::table('atlas_traces')->insert([
            [
                'id' => 'slow-trace',
                'method' => 'GET',
                'uri' => '/slow',
                'status' => 200,
                'start_time' => 1000.0,
                'duration_ms' => 500.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'fast-trace',
                'method' => 'GET',
                'uri' => '/fast',
                'status' => 200,
                'start_time' => 2000.0,
                'duration_ms' => 10.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'failed-trace',
                'method' => 'POST',
                'uri' => '/fail',
                'status' => 500,
                'start_time' => 3000.0,
                'duration_ms' => 50.0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // 2. Filter by slow
        $this->artisan('atlas:list --slow')
            ->expectsOutputToContain('/slow')
            ->doesntExpectOutputToContain('/fast')
            ->doesntExpectOutputToContain('/fail')
            ->assertExitCode(0);

        // 3. Filter by failed
        $this->artisan('atlas:list --failed')
            ->expectsOutputToContain('/fail')
            ->doesntExpectOutputToContain('/slow')
            ->doesntExpectOutputToContain('/fast')
            ->assertExitCode(0);
    }
}