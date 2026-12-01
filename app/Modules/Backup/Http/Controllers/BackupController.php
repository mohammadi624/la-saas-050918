<?php

namespace App\Modules\Backup\Http\Controllers;

use App\Modules\Backup\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backup,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $userId = (int) $user->getKey();
        $summary = $this->backup->getCustomerBackupSummary($userId);
        $env = $this->backup->environmentInfo();

        return view('backup::customer.index', [
            'user' => $user,
            'summary' => $summary,
            'env' => $env,
        ]);
    }

    public function download(Request $request): BinaryFileResponse|RedirectResponse
    {
        $userId = (int) $request->user()->getKey();
        $data = $request->validate([
            'format' => ['required', 'in:zip,sql,json'],
            'workspace_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $workspaceId = !empty($data['workspace_id']) ? (int) $data['workspace_id'] : null;

        try {
            $res = $this->backup->createCustomerBackup($userId, $workspaceId, $data['format'], $userId);
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }

        $tmpDir = $res['temp_dir'] ?? null;
        if ($tmpDir) {
            $svc = $this->backup;
            app()->terminating(static function () use ($svc, $tmpDir): void {
                $svc->removeDir($tmpDir);
            });
        }

        $mime = match ($res['format']) {
            'zip' => 'application/zip',
            'json' => 'application/json; charset=UTF-8',
            default => 'application/sql; charset=UTF-8',
        };

        return response()
            ->download($res['path'], $res['filename'], ['Content-Type' => $mime])
            ->deleteFileAfterSend(true);
    }

    public function restore(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->getKey();
        $data = $request->validate([
            'backup_file' => ['required', 'file', 'max:51200'],
            'workspace_id' => ['nullable', 'integer', 'min:1'],
            'confirm_restore' => ['accepted'],
            'sec_workspace' => ['nullable', 'boolean'],
            'sec_contact' => ['nullable', 'boolean'],
            'sec_roles_members' => ['nullable', 'boolean'],
            'sec_profile' => ['nullable', 'boolean'],
            'sec_files' => ['nullable', 'boolean'],
        ], [
            'backup_file.required' => 'لطفاً فایل بکاپ (.zip یا .json) خودتان را انتخاب کنید.',
            'confirm_restore.accepted' => 'تیک تایید بازیابی بخش‌های غیرمالی الزامی است.',
        ]);

        $uploaded = $request->file('backup_file');
        $ext = strtolower((string) $uploaded->getClientOriginalExtension());
        $workspaceId = !empty($data['workspace_id']) ? (int) $data['workspace_id'] : null;

        try {
            $stats = $this->backup->restoreCustomerNonFinancialBackup(
                $userId,
                $uploaded->getRealPath(),
                $ext,
                $workspaceId,
                [
                    'workspace_settings' => $request->boolean('sec_workspace', true),
                    'contact_page' => $request->boolean('sec_contact', true),
                    'roles_members' => $request->boolean('sec_roles_members', true),
                    'profile' => $request->boolean('sec_profile', true),
                    'files' => $request->boolean('sec_files', true),
                ]
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['restore' => $e->getMessage()]);
        }

        $msg = sprintf(
            'بازیابی بخش‌های غیرمالی با موفقیت انجام شد (فضای کاری: %d، تنظیمات: %d، صفحه ارتباط: %d، اعضا/نقش: %d، فایل‌ها: %d). داده‌های مالی، اشتراک و کیف پول دست‌نخورده باقی ماندند.',
            $stats['workspaces_updated'],
            $stats['settings_restored'],
            $stats['contact_pages_restored'],
            $stats['roles_restored'] + $stats['members_restored'],
            $stats['files_restored']
        );

        return redirect()->route('sazeh.backup.index')->with('status', $msg);
    }
}
