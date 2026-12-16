<?php

namespace App\Console\Commands;

use App\Models\AssignmentSubmission;
use App\Models\CourseMaterial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateAcademicFilesToR2Command extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:migrate-to-r2
                            {--dry-run : Preview files that would be migrated without transferring them}
                            {--delete-local : Remove local files after confirming successful upload to R2}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate existing private academic files (course materials, syllabi, assignment submissions) from local disk to Cloudflare R2';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $deleteLocal = (bool) $this->option('delete-local');

        $local = Storage::disk('local');
        $r2 = Storage::disk('r2');

        $paths = collect()
            ->merge(CourseMaterial::query()->whereNotNull('file_path')->pluck('file_path'))
            ->merge(AssignmentSubmission::query()->whereNotNull('file_path')->pluck('file_path'))
            ->filter()
            ->unique()
            ->values();

        if ($paths->isEmpty()) {
            $this->info('No academic file paths found in database.');

            return self::SUCCESS;
        }

        $migrated = 0;
        $skipped = 0;
        $missing = 0;

        foreach ($paths as $path) {
            if (! $local->exists($path)) {
                $missing++;
                $this->warn("Missing locally: {$path}");

                continue;
            }

            if ($r2->exists($path)) {
                $skipped++;
                $this->line("Already on R2 (skipped): {$path}");

                if (! $dryRun && $deleteLocal) {
                    $local->delete($path);
                }

                continue;
            }

            if ($dryRun) {
                $migrated++;
                $this->info("[Dry Run] Would upload: {$path}");

                continue;
            }

            $stream = $local->readStream($path);
            if ($stream === null) {
                $missing++;
                $this->error("Failed to open stream for: {$path}");

                continue;
            }

            try {
                $r2->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($deleteLocal && $r2->exists($path)) {
                $local->delete($path);
            }

            $migrated++;
            $this->info("Migrated: {$path}");
        }

        $this->newLine();
        $this->table(
            ['Status', 'Count'],
            [
                ['Migrated', $migrated],
                ['Already on R2', $skipped],
                ['Missing locally', $missing],
            ],
        );

        return self::SUCCESS;
    }
}
