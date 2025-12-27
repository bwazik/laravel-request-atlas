<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class PruneCommand extends Command
{
    protected $signature = 'atlas:prune {--keep=1000 : Number of recent traces to keep}';
    protected $description = 'Prune old traces from storage';

    public function handle(StorageDriver $storage): int
    {
        $keep = (int) $this->option('keep');

        if ($keep < 1) {
            $this->error("Keep option must be at least 1.");
            return Command::FAILURE;
        }

        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Maintenance</>');
        $this->newLine();

        $this->info("  • Pruning traces, keeping the latest <fg=yellow>{$keep}</>...");

        if (!$this->confirm("  • Are you sure you want to delete older traces?", true)) {
            $this->info("  • Operation cancelled.");
            return Command::SUCCESS;
        }

        $deleted = $storage->prune($keep);

        $this->info("  • Deleted <fg=green>{$deleted}</> old traces.");
        $this->newLine();

        return Command::SUCCESS;
    }
}
