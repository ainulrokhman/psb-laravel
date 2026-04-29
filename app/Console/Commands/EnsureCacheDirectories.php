<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class EnsureCacheDirectories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:ensure-cache-directories';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ensure all cache directories exist with proper permissions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $directories = [
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
        ];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                if (mkdir($directory, 0755, true)) {
                    $this->info("Created directory: {$directory}");
                } else {
                    $this->error("Failed to create directory: {$directory}");
                }
            } else {
                $this->line("Directory already exists: {$directory}");
            }
        }

        $this->info('All cache directories are ready!');
        return 0;
    }
}
