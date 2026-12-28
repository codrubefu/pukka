<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('api-logs:prune')]
#[Description('Delete the API log folders older than API_LOG_DAYS days (0 keeps everything)')]
class PruneApiLogs extends Command
{
    public function handle(): int
    {
        $days = (int) config('logging.api.days');

        if ($days <= 0) {
            $this->info('API logs are kept forever (API_LOG_DAYS=0).');

            return self::SUCCESS;
        }

        $root = config('logging.api.path');
        $oldestKept = now()->subDays($days)->format('Y/m/d');
        $deleted = 0;

        foreach (File::glob($root.'/[0-9][0-9][0-9][0-9]/[0-9][0-9]/[0-9][0-9]', GLOB_ONLYDIR) as $directory) {
            $month = dirname($directory);
            $year = dirname($month);

            // YYYY/MM/DD sorts chronologically as text.
            if (basename($year).'/'.basename($month).'/'.basename($directory) >= $oldestKept) {
                continue;
            }

            if (! File::deleteDirectory($directory)) {
                $this->warn("Could not delete {$directory}.");

                continue;
            }

            $deleted++;

            foreach ([$month, $year] as $parent) {
                if (File::isEmptyDirectory($parent)) {
                    File::deleteDirectory($parent);
                }
            }
        }

        $this->info("Deleted {$deleted} day(s) of API logs.");

        return self::SUCCESS;
    }
}
