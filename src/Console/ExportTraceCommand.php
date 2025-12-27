<?php

namespace RequestAtlas\Console;

use Illuminate\Console\Command;
use RequestAtlas\Contracts\StorageDriver;

class ExportTraceCommand extends Command
{
    protected $signature = 'atlas:export {trace_id} {--format=json}';
    protected $description = 'Export a trace to JSON';

    public function handle(StorageDriver $storage): int
    {
        $traceId = $this->argument('trace_id');
        $trace = $storage->find($traceId);

        if (!$trace) {
            $this->error("Trace [{$traceId}] not found.");
            return Command::FAILURE;
        }

        // We export the public properties of the DTOs.
        // Since properties are public, json_encode works directly on the object structure
        // provided the objects don't contain closures or resources.
        // Our DTOs are pure data.
        
        $json = json_encode($trace, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $this->line($json);

        return Command::SUCCESS;
    }
}
