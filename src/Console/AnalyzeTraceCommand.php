<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;
use RequestAtlas\Data\Node;

class AnalyzeTraceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atlas:analyze {trace_id : The UUID of the trace to analyze}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Analyze a trace for performance issues and anomalies';

    /**
     * Execute the console command.
     */
    public function handle(StorageDriver $storage): int
    {
        $traceId = $this->argument('trace_id');
        $trace = $storage->find($traceId);

        if (!$trace) {
            $this->error("Trace [{$traceId}] not found.");
            return Command::FAILURE;
        }

        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Analysis Report</>');
        $this->newLine();

        $this->line("  <fg=gray>Request:</>  <fg=white;options=bold>{$trace->method} {$trace->uri}</>");
        $this->line("  <fg=gray>Duration:</> " . number_format($trace->duration, 2) . "ms");
        $this->newLine();

        // Analysis Logic
        $slowNodes = [];
        $queryGroups = [];
        $totalDbQueries = 0;
        $totalEvents = 0;

        foreach ($trace->nodes as $node) {
            // Count types
            if ($node->type === 'database') {
                $totalDbQueries++;
                $queryGroups[$node->label][] = $node;
            } elseif ($node->type === 'event') {
                $totalEvents++;
            }

            // Detect Slow Nodes (> 100ms)
            // Note: This threshold could be configurable in the future
            if ($node->duration !== null && $node->duration > 100) {
                $slowNodes[] = $node;
            }
        }

        // 1. Summary
        $this->line("  <fg=yellow>Summary:</>");
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Nodes', count($trace->nodes)],
                ['Database Queries', $totalDbQueries],
                ['Events Fired', $totalEvents],
            ]
        );
        $this->newLine();

        // 2. Slow Operations
        if (!empty($slowNodes)) {
            $this->comment("  ⚠ Slow Operations (>100ms):");
            $rows = [];
            foreach ($slowNodes as $node) {
                $rows[] = [
                    $node->type,
                    substr($node->label, 0, 50) . (strlen($node->label) > 50 ? '...' : ''),
                    number_format($node->duration, 2) . 'ms'
                ];
            }
            $this->table(['Type', 'Label', 'Duration'], $rows);
            $this->newLine();
        } else {
            $this->info("  ✅ No slow operations detected.");
            $this->newLine();
        }

        // 3. N+1 Detection
        // Heuristic: Identical SQL executed more than once
        $nPlusOneCandidates = array_filter($queryGroups, fn($nodes) => count($nodes) > 1);

        if (!empty($nPlusOneCandidates)) {
            $this->warn("  ⚠ Potential N+1 Queries Detected:");
            
            foreach ($nPlusOneCandidates as $sql => $nodes) {
                $count = count($nodes);
                $totalDuration = array_reduce($nodes, fn($sum, $node) => $sum + $node->duration, 0);
                
                $this->line("  <fg=yellow>{$count}x</> executions of:");
                $this->line("    <fg=gray>{$sql}</>");
                $this->line("    Total time: " . number_format($totalDuration, 2) . "ms");
                $this->newLine();
            }
        } else {
            $this->info("  ✅ No duplicate queries detected.");
        }

        return Command::SUCCESS;
    }
}
