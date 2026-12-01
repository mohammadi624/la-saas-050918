<?php

namespace App\Modules\Media\Http\Controllers;

use App\Modules\Media\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminMediaController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
    ) {
    }

    public function index(Request $request): View
    {
        $this->media->ensureSchema();
        $cfg = $this->media->getConfig();
        $queue = $this->media->getQueueStats();

        $totalFiles = (int) DB::table('core_media_files')->whereNull('deleted_at')->count();
        $totalBytes = (int) DB::table('core_media_files')->whereNull('deleted_at')->sum('size_bytes');
        $pendingMedia = (int) DB::table('core_media_files')->whereNull('deleted_at')->where('processing_status', 'pending')->count();

        $workspaceQuotas = [];
        if (Schema::hasTable('core_workspaces')) {
            $workspaces = DB::table('core_workspaces')
                ->orderByDesc('id')
                ->limit(100)
                ->get(['id', 'name', 'slug', 'status']);

            foreach ($workspaces as $ws) {
                $q = $this->media->getWorkspaceQuotaSummary((int) $ws->id);
                $q['workspace_name'] = $ws->name ?: ('فضای #' . $ws->id);
                $q['workspace_slug'] = $ws->slug ?? '';
                $q['workspace_status'] = $ws->status ?? 'active';
                $workspaceQuotas[] = $q;
            }
        }

        $filterWsId = $request->filled('workspace_id') ? (int) $request->query('workspace_id') : null;
        $files = $this->media->listForWorkspace($filterWsId, [
            'all_workspaces' => $filterWsId === null,
            'type' => (string) $request->query('type', 'all'),
            'search' => (string) $request->query('q', ''),
            'limit' => 50,
        ]);

        return view('media::admin', [
            'cfg' => $cfg,
            'queue' => $queue,
            'totalFiles' => $totalFiles,
            'totalHumanBytes' => $this->media->formatBytes($totalBytes),
            'pendingMedia' => $pendingMedia,
            'workspaceQuotas' => $workspaceQuotas,
            'files' => $files,
            'filterWsId' => $filterWsId,
            'mediaService' => $this->media,
        ]);
    }

    public function updateWorkspaceQuota(Request $request, int $workspaceId): RedirectResponse
    {
        $data = $request->validate([
            'quota_mb' => ['required', 'integer', 'min:0', 'max:1048576'],
        ]);

        $this->media->setWorkspaceQuotaMb($workspaceId, (int) $data['quota_mb']);

        return back()->with(
            'ok',
            (int) $data['quota_mb'] === 0
                ? 'سهمیه فضای کاری #' . $workspaceId . ' روی «نامحدود» تنظیم شد.'
                : 'سهمیه فضای کاری #' . $workspaceId . ' به ' . (int) $data['quota_mb'] . ' مگابایت تغییر یافت.'
        );
    }

    public function runQueue(): RedirectResponse
    {
        $res = $this->media->runPendingQueueJobs();
        return back()->with(
            'ok',
            'صف پردازش اجرا شد (' . $res['processed_jobs'] . ' عملیات پردازش شد، باقی‌مانده در صف: ' . $res['remaining_jobs'] . ').'
        );
    }

    public function retryFailedQueue(): RedirectResponse
    {
        $n = $this->media->retryFailedJobs();
        return back()->with('ok', $n > 0 ? ($n . ' Job ناموفق به صف بازگردانده شد.') : 'هیچ Job ناموفقی وجود ندارد.');
    }

    public function flushFailedQueue(): RedirectResponse
    {
        $n = $this->media->flushFailedJobs();
        return back()->with('ok', $n > 0 ? ($n . ' رکورد صف ناموفق پاکسازی شد.') : 'لیست خطاهای صف خالی است.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $ok = $this->media->deleteFile($id, null, true);
        return $ok
            ? back()->with('ok', 'فایل توسط مدیر کل حذف و سهمیه آزاد شد.')
            : back()->with('no', 'فایل پیدا نشد.');
    }
}
