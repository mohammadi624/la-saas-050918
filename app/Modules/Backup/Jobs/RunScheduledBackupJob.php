<?php

namespace App\Modules\Backup\Jobs;

use App\Modules\Backup\Services\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunScheduledBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public readonly string $format = 'zip',
        public readonly bool $withCode = false,
        public readonly bool $cleanup = true,
    ) {
    }

    public function handle(BackupService $backupService): void
    {
        if (method_exists($backupService, 'createFullArchive')) {
            $backupService->createFullArchive([
                'format' => $this->format,
                'include_code' => $this->withCode,
                'store' => true,
            ]);
        }
        if ($this->cleanup && method_exists($backupService, 'cleanupExpiredBackups')) {
            $backupService->cleanupExpiredBackups();
        }
    }
}
