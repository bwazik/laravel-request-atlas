<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class ClearCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atlas:clear';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear all captured request traces from storage';

    /**
     * Execute the console command.
     */
    public function handle(StorageDriver $storage): int
    {
        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Maintenance</>');
        $this->newLine();

        if (!$this->confirm('  • Are you sure you want to delete <fg=red;options=bold>ALL</> captured traces?', false)) {
            $this->info('  • Operation cancelled.');
            $this->newLine();
            return Command::SUCCESS;
        }

        $storage->clear();

        $this->info('  • All traces have been successfully cleared.');
        $this->newLine();

        return Command::SUCCESS;
    }
}
