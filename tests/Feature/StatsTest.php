<?php

namespace RequestAtlas\Tests\Feature;

use RequestAtlas\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_display_statistics()
    {
        // 1. Insert some traces
        DB::table('atlas_traces')->insert([
            [
                'id' => 's1',
                'method' => 'GET',
                'uri' => '/',
                'status' => 200,
                'start_time' => 1000.0,
                'end_time' => 1000.1,
                'duration_ms' => 100.0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 's2',
                'method' => 'GET',
                'uri' => '/api',
                'status' => 200,
                'start_time' => 2000.0,
                'end_time' => 2000.2,
                'duration_ms' => 200.0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        $this->artisan('atlas:stats')
            ->expectsOutputToContain("Atlas Statistics")
            ->expectsOutputToContain("Total Traces")
            ->expectsOutputToContain("2")
            ->expectsOutputToContain("Average Duration")
            ->expectsOutputToContain("150")
            ->assertExitCode(0);
    }
}
