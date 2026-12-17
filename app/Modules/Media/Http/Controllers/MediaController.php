<?php

namespace App\Modules\Media\Http\Controllers;

use App\Modules\Media\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Sazeh\Core\Tenancy\CurrentContext;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaService $media,
    ) {
    }

    private function resolveContext(Request $request): array
    {
        $ctx = app(CurrentContext::class);
        $panel = $ctx->panel();
        $workspace = $ctx->workspace();
        $role = method_exists($ctx, 'role') ? $ctx->role() : null;
        $workspaceId = ($panel === 'workspace' && $workspace) ? (int) $workspace->id : null;
        $isPlatformAdmin = ($panel === 'platform')
            && (
                (($role?->key ?? '') === 'admin')
                || (bool) ($role?->grants_all ?? false)
                || (method_exists($ctx, 'can') && $ctx->can('platform-config.view'))
            );

        return [$ctx, $panel, $workspace, $workspaceId, $isPlatformAdmin];
    }

    private function canAccessMediaRow(Request $request, object $row, ?int $workspaceId, bool $isPlatformAdmin): bool
    {
        if ($isPlatformAdmin) {
            return true;
        }

        if ($row->workspace_id === null) {
            $authUserId = (int) ($request->user()?->getKey() ?? 0);
            return $authUserId > 0 && (int) ($row->user_id ?? 0) === $authUserId;
        }

        return $workspaceId !== null && (int) $row->workspace_id === (int) $workspaceId;
    }

    public function index(Request $request): View
    {
        [$ctx, $panel, $workspace, $workspaceId, $isPlatformAdmin] = $this->resolveContext($request);
        $quota = $this->media->getWorkspaceQuotaSummary($workspaceId);
        $cfg = $this->media->getConfig();

        $filters = [
            'collection' => (string) $request->query('collection', 'all'),
            'type' => (string) $request->query('type', 'all'),
            'search' => (string) $request->query('q', ''),
            'limit' => 60,
        ];
        $files = $this->media->listForWorkspace($workspaceId, $filters);

        return view('media::index', [
            'panel' => $panel,
            'workspace' => $workspace,
            'workspaceId' => $workspaceId,
            'isPlatformAdmin' => $isPlatformAdmin,
            'quota' => $quota,
            'cfg' => $cfg,
            'files' => $files,
            'filters' => $filters,
        ]);
    }

    public function pickerJson(Request $request): JsonResponse
    {
        [, , , $workspaceId] = $this->resolveContext($request);
        $files = $this->media->listForWorkspace($workspaceId, [
            'collection' => (string) $request->query('collection', 'all'),
            'type' => (string) $request->query('type', 'all'),
            'search' => (string) $request->query('q', ''),
            'limit' => 40,
        ]);

        return response()->json([
            'ok' => true,
            'quota' => $this->media->getWorkspaceQuotaSummary($workspaceId),
            'files' => array_map(fn ($f) => [
                'id' => (int) $f->id,
                'name' => $f->original_name,
                'mime' => $f->mime_type,
                'size_bytes' => (int) $f->size_bytes,
                'human_size' => $this->media->formatBytes((int) $f->size_bytes),
                'collection' => $f->collection,
                'width' => $f->width,
                'height' => $f->height,
                'status' => $f->processing_status,
                'url' => route('sazeh.media.preview', $f->id),
                'download_url' => route('sazeh.media.download', $f->id),
            ], $files),
        ]);
    }

    public function upload(Request $request): RedirectResponse|JsonResponse
    {
        [, , , $workspaceId] = $this->resolveContext($request);
        $userId = (int) $request->user()->getKey();

        $request->validate([
            'files' => ['nullable', 'array', 'max:15'],
            'files.*' => ['file'],
            'file' => ['nullable', 'file'],
            'collection' => ['nullable', 'string', 'max:64'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $uploaded = $request->file('files', []);
        if ($request->hasFile('file')) {
            $uploaded[] = $request->file('file');
        }
        if (empty($uploaded)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'هیچ فایلی انتخاب نشده است.'], 422);
            }
            return back()->with('no', 'لطفاً حداقل یک فایل برای آپلود انتخاب کنید.');
        }

        $created = [];
        $errors = [];
        foreach ($uploaded as $file) {
            if (!$file) continue;
            try {
                $created[] = $this->media->upload($file, [
                    'workspace_id' => $workspaceId,
                    'user_id' => $userId,
                    'collection' => $request->input('collection', 'general'),
                    'alt_text' => $request->input('alt_text', ''),
                ]);
            } catch (\Throwable $e) {
                $errors[] = ($file->getClientOriginalName() ?: 'فایل') . ': ' . $e->getMessage();
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => empty($errors),
                'count' => count($created),
                'errors' => $errors,
                'quota' => $this->media->getWorkspaceQuotaSummary($workspaceId),
            ], empty($created) && !empty($errors) ? 422 : 200);
        }

        if (!empty($errors) && empty($created)) {
            return back()->with('no', implode(' | ', $errors));
        }

        $msg = count($created) . ' فایل با موفقیت در سرویس مرکزی رسانه ثبت شد.';
        if (!empty($errors)) {
            return back()->with('warn', $msg . ' (برخی فایل‌ها آپلود نشدند: ' . implode(' | ', $errors) . ')');
        }
        return back()->with('ok', $msg);
    }

    public function preview(Request $request, int $id): BinaryFileResponse|StreamedResponse
    {
        [, , , $workspaceId, $isPlatformAdmin] = $this->resolveContext($request);
        $row = DB::table('core_media_files')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$row) {
            abort(404);
        }
        if (!$this->canAccessMediaRow($request, $row, $workspaceId, $isPlatformAdmin)) {
            abort(403);
        }

        $disk = Storage::disk($row->disk ?: 'public');
        $useThumb = $request->boolean('thumb') && !empty($row->thumbnail_path) && $disk->exists($row->thumbnail_path);
        $relPath = $useThumb ? $row->thumbnail_path : $row->path;

        if (!$relPath || !$disk->exists($relPath)) {
            abort(404);
        }

        $mime = $useThumb ? 'image/png' : (string) ($row->mime_type ?: 'application/octet-stream');
        $ext = strtolower((string) ($row->extension ?? pathinfo((string) $relPath, PATHINFO_EXTENSION)));
        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ];

        if (! $useThumb && ($ext === 'svg' || str_contains(strtolower($mime), 'svg') || str_contains(strtolower($mime), 'html'))) {
            $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) ($row->original_name ?: 'file.' . $ext))) ?: 'file';
            $headers['Content-Security-Policy'] = "default-src 'none'; sandbox";
            $headers['Content-Disposition'] = 'attachment; filename="' . $safeFilename . '"';
        }

        return response()->file($disk->path($relPath), $headers);
    }

    public function download(Request $request, int $id): BinaryFileResponse
    {
        [, , , $workspaceId, $isPlatformAdmin] = $this->resolveContext($request);
        $row = DB::table('core_media_files')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$row) {
            abort(404);
        }
        if (!$this->canAccessMediaRow($request, $row, $workspaceId, $isPlatformAdmin)) {
            abort(403);
        }

        $disk = Storage::disk($row->disk ?: 'public');
        if (!$row->path || !$disk->exists($row->path)) {
            abort(404);
        }

        return response()->download($disk->path($row->path), $row->original_name);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        [, , , $workspaceId, $isPlatformAdmin] = $this->resolveContext($request);
        $row = DB::table('core_media_files')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$row || !$this->canAccessMediaRow($request, $row, $workspaceId, $isPlatformAdmin)) {
            return back()->with('no', 'فایل پیدا نشد یا اجازه حذف آن را ندارید.');
        }
        $deleted = $this->media->deleteFile($id, $workspaceId, $isPlatformAdmin);

        return $deleted
            ? back()->with('ok', 'فایل حذف شد و سهمیه فضای کاری آزاد گردید.')
            : back()->with('no', 'فایل پیدا نشد یا اجازه حذف آن را ندارید.');
    }
}
