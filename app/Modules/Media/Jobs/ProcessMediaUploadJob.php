<?php

namespace App\Modules\Media\Jobs;

use App\Modules\Media\Services\MediaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessMediaUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $mediaId)
    {
    }

    public function handle(MediaService $mediaService): void
    {
        $mediaService->processUploadedMedia($this->mediaId);
    }
}
