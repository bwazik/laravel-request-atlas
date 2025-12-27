<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;
use RequestAtlas\Data\Node;

class ShowTraceCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atlas:show 
                            {trace_id : The UUID of the trace to inspect}
                            {--simple : Hide internal framework events and queries}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show detailed execution summary of a request trace';

    /**
     * Execute the console command.
     */
    public function handle(StorageDriver $storage, \RequestAtlas\Support\TreeBuilder $treeBuilder): int
    {
        $traceId = $this->argument('trace_id');
        $simpleMode = $this->option('simple');
        $trace = $storage->find($traceId);

        if (!$trace) {
            $this->error("Trace [{$traceId}] not found.");
            return Command::FAILURE;
        }

        // 1. Header Information
        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Trace Inspection</>');
        $this->newLine();

        $this->line("  <fg=gray>ID:</>       {$trace->id}");
        $this->line("  <fg=gray>Request:</> {$trace->method} {$trace->uri}");
        $this->line("  <fg=gray>Status:</>   {$trace->status} | <fg=gray>Duration:</> " . number_format($trace->duration, 2) . "ms");
        $this->line("  <fg=gray>Date:</>     " . date('Y-m-d H:i:s', (int) $trace->startTime));
        $this->newLine();

        $this->line("  <fg=yellow>Execution Graph:</>");
        $this->line("  <fg=gray>----------------</>");

        $hideInternals = $simpleMode || config('atlas.view.hide_internals', true);
        $tree = $treeBuilder->build($trace, $hideInternals);
        $roots = $tree['roots'];
        $children = $tree['children'];

        // 3. Render Tree
        if (empty($roots) && !empty($trace->nodes)) {
            foreach ($trace->nodes as $node) {
                $this->renderNode($node, 0);
            }
        } else {
            foreach ($roots as $root) {
                $this->renderTree($root, $children, 0);
            }
        }

        $this->newLine();
        if ($hideInternals) {
            $this->comment('  Note: Framework internals are hidden. Use --no-simple or change config to see everything.');
        } else {
            $this->comment('  Hint: Use --simple to hide framework noise.');
        }
        $this->newLine();

        return Command::SUCCESS;
    }

    /**
     * Recursively render a node and its children.
     */
    private function renderTree(Node $node, array $childrenMap, int $depth): void
    {
        $this->renderNode($node, $depth);

        if (isset($childrenMap[$node->id])) {
            foreach ($childrenMap[$node->id] as $child) {
                $this->renderTree($child, $childrenMap, $depth + 1);
            }
        }
    }

    /**
     * Print a single node line with formatting.
     */
    private function renderNode(Node $node, int $depth): void
    {
        // Use a more visual tree structure
        $indent = str_repeat('  ', $depth);
        $marker = $depth > 0 ? '├─ ' : '• ';
        
        $duration = $node->duration !== null
            ? number_format($node->duration, 2) . 'ms'
            : 'unfinished';

        // Color code based on type
        $colors = [
            'database' => 'fg=yellow',
            'event' => 'fg=magenta',
            'cache' => 'fg=cyan',
            'error' => 'fg=red',
            'request' => 'fg=green;options=bold',
            'controller' => 'fg=blue;options=bold',
        ];
        $typeTag = $colors[$node->type] ?? 'fg=default';

        $this->line("{$indent}<fg=gray>{$marker}</><{$typeTag}>[{$node->type}]</{$typeTag}> {$node->label} (<comment>{$duration}</comment>)");
    }
}
