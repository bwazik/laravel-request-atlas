<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class StatsCommand extends Command
{
    protected $signature = 'atlas:stats';
    protected $description = 'Display high-level statistics of captured traces';

    public function handle(StorageDriver $storage): int
    {
        $stats = $storage->getStatistics();

        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Statistics</>');
        $this->newLine();
        
        $this->table([], [
            ['Total Traces', $stats['total_traces']],
            ['Average Duration', number_format($stats['avg_duration'], 2) . 'ms'],
            ['Slowest Request', number_format($stats['max_duration'], 2) . 'ms' . ($stats['slowest_trace_id'] ? " (ID: {$stats['slowest_trace_id']})" : '')],
        ]);

        if (!empty($stats['popular_uris'])) {
            $this->newLine();
            $this->comment("  Top 5 Most Frequent Routes:");
            $rows = [];
            foreach ($stats['popular_uris'] as $uri => $count) {
                $rows[] = [$uri, $count];
            }
            $this->table(['URI', 'Count'], $rows);
        }

        $this->newLine();
        return Command::SUCCESS;
    }
}
