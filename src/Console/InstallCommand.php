<?php

namespace RequestAtlas\Console;

use Illuminate\Support\Str;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'atlas:install';
    protected $description = 'Install Request Atlas and set up everything in one go';

    public function handle(): int
    {
        $this->newLine();
        $this->line('  <bg=blue;fg=white;options=bold> REQUEST ATLAS </bg=blue;fg=white;options=bold>  <fg=blue>Setup Wizard</>');
        $this->newLine();

        // 1. Publish Config
        $this->info('  • Publishing configuration...');
        $this->callSilent('vendor:publish', ['--tag' => 'atlas-config', '--force' => true]);

        // 2. Publish Migrations
        $this->info('  • Publishing migrations...');
        $this->callSilent('vendor:publish', ['--tag' => 'atlas-migrations', '--force' => true]);

        // 3. Migrate
        $this->info('  • Running database migrations...');
        $this->call('migrate');

        // 4. Update .env
        $this->info('  • Updating environment configuration...');
        $this->ensureEnvHasEntry('ATLAS_ENABLED', 'true');

        // 5. Seed Demo Data (Optional)
        if ($this->confirm('  • Would you like to seed some demo traces to explore the UI immediately?', true)) {
            $this->seedDemoData();
        }

        $this->newLine();
        $this->line('  <bg=green;fg=black;options=bold> SUCCESS </bg=green;fg=black;options=bold>  Request Atlas is ready!');
        $this->newLine();
        $this->line('  <fg=gray>Next steps:</>');
        $this->line('  1. Browse your app to generate traces.');
        $this->line('  2. View traces in CLI: <fg=yellow>php artisan atlas:list</>');
        $this->line('  3. View in Browser:   <fg=yellow>http://your-app.test/atlas/{trace_id}</>');
        $this->newLine();

        return Command::SUCCESS;
    }

    protected function ensureEnvHasEntry(string $key, string $value): void
    {
        $envPath = base_path('.env');
        if (!File::exists($envPath)) return;

        $content = File::get($envPath);
        if (str_contains($content, $key . '=')) return;

        File::append($envPath, PHP_EOL . "{$key}={$value}" . PHP_EOL);
    }

    protected function seedDemoData(): void
    {
        $this->info('  • Seeding demo traces...');
        
        $traceId = (string) Str::uuid();
        
        DB::table('atlas_traces')->insert([
            'id' => $traceId,
            'method' => 'GET',
            'uri' => 'demo/welcome',
            'status' => 200,
            'start_time' => microtime(true),
            'end_time' => microtime(true) + 0.15,
            'duration_ms' => 150.0,
            'memory_peak' => 12582912,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('atlas_nodes')->insert([
            [
                'id' => 'node_root',
                'trace_id' => $traceId,
                'parent_id' => null,
                'type' => 'request',
                'label' => 'demo/welcome',
                'start_offset' => 0,
                'duration_ms' => 150,
                'severity' => 'info',
                'payload' => json_encode(['ip' => '127.0.0.1']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'node_controller',
                'trace_id' => $traceId,
                'parent_id' => 'node_root',
                'type' => 'controller',
                'label' => 'WelcomeController@index',
                'start_offset' => 10000,
                'duration_ms' => 120,
                'severity' => 'info',
                'payload' => json_encode([]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 'node_db',
                'trace_id' => $traceId,
                'parent_id' => 'node_controller',
                'type' => 'database',
                'label' => 'SELECT * FROM users WHERE active = 1',
                'start_offset' => 25000,
                'duration_ms' => 45,
                'severity' => 'info',
                'payload' => json_encode(['bindings' => [1]]),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        $this->comment("  • Demo trace created: <fg=white>{$traceId}</>");
    }
}