<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class ListTracesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'atlas:list 
                            {--limit=20 : The number of traces to show}
                            {--slow : Only show slow requests}
                            {--failed : Only show requests with exceptions}
                            {--has-n-plus-one : Only show requests with potential N+1 queries}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List the captured request traces';

    /**
     * Execute the console command.
     */
    public function handle(StorageDriver $storage): int
    {
        $limit = (int) $this->option('limit');
        
        $traces = $storage->latest($limit, [
            'slow' => $this->option('slow'),
            'failed' => $this->option('failed'),
            'has_n_plus_one' => $this->option('has-n-plus-one'),
        ]);

        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Recent Requests</>');
        $this->newLine();

        if (empty($traces)) {
            $this->info('  No traces found.');
            $this->newLine();
            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($traces as $trace) {
            $statusColor = $trace->status >= 500 ? 'red' : ($trace->status >= 400 ? 'yellow' : 'green');
            $rows[] = [
                $trace->id,
                $trace->method,
                $trace->uri,
                "<fg={$statusColor}>{$trace->status}</>",
                number_format($trace->duration, 2) . 'ms',
                date('Y-m-d H:i:s', (int)$trace->startTime),
            ];
        }

        $this->table(
            ['ID', 'Method', 'URI', 'Status', 'Duration', 'Date'],
            $rows
        );

        $this->newLine();
        $this->comment('  Hint: Inspect a trace using <fg=white>php artisan atlas:show {id}</>');
        $this->newLine();

        return Command::SUCCESS;
    }
}
