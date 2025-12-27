<?php

namespace RequestAtlas\Tests\Feature;

use RequestAtlas\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class PruneTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_prune_old_traces()
    {
        // 1. Insert 5 traces
        for ($i = 1; $i <= 5; $i++) {
            DB::table('atlas_traces')->insert([
                'id' => "t$i",
                'method' => 'GET',
                'uri' => '/',
                'status' => 200,
                'start_time' => 1000.0,
                'created_at' => now()->subDays(6 - $i),
                'updated_at' => now()->subDays(6 - $i),
            ]);
        }

        // 2. Prune keeping 2
        $this->artisan('atlas:prune --keep=2')
            ->expectsConfirmation('Are you sure you want to delete older traces?', 'yes')
            ->expectsOutputToContain('Deleted')
            ->assertExitCode(0);

        // 3. Verify count
        $count = DB::table('atlas_traces')->count();
        $this->assertLessThan(5, $count);
    }
}
