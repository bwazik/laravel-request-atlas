<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class InspectNodeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atlas:inspect {trace_id : The UUID of the trace} {node_id : The specific Node ID to inspect}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Inspect detailed payload of a specific execution node';

    /**
     * Execute the console command.
     */
    public function handle(StorageDriver $storage): int
    {
        $traceId = $this->argument('trace_id');
        $nodeId = $this->argument('node_id');

        $trace = $storage->find($traceId);

        if (!$trace) {
            $this->error("Trace [{$traceId}] not found.");
            return Command::FAILURE;
        }

        // Find the specific node
        $targetNode = null;
        foreach ($trace->nodes as $node) {
            if ($node->id === $nodeId) {
                $targetNode = $node;
                break;
            }
        }

        if (!$targetNode) {
            $this->error("Node [{$nodeId}] not found in trace [{$traceId}].");
            return Command::FAILURE;
        }

        // Display Details
        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Node Inspection</>');
        $this->newLine();

        $this->table(
            [],
            [
                ['ID', $targetNode->id],
                ['Type', "<fg=cyan>{$targetNode->type}</>"],
                ['Label', $targetNode->label],
                ['Parent ID', $targetNode->parentId ?: '<none>'],
                ['Start Offset', number_format($targetNode->startOffset / 1000, 2) . 'ms'],
                ['Duration', $targetNode->duration ? number_format($targetNode->duration, 2) . 'ms' : '-'],
                ['Severity', $this->colorSeverity($targetNode->severity)],
            ]
        );

        // Display Payload
        $this->newLine();
        $this->line("  <fg=yellow>Payload:</>");
        
        if (empty($targetNode->payload)) {
            $this->comment("  (Empty)");
        } else {
            // Pretty print JSON
            $json = json_encode($targetNode->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $this->line($json);
        }

        $this->newLine();
        return Command::SUCCESS;
    }

    private function colorSeverity(string $severity): string
    {
        return match ($severity) {
            'error' => "<fg=red>{$severity}</>",
            'warning' => "<fg=yellow>{$severity}</>",
            default => "<fg=white>{$severity}</>",
        };
    }
}
