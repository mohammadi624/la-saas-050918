<?php

namespace App\Modules\Backup\Http\Controllers;

use App\Modules\Backup\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Saas\PlatformConfig\Models\SettingAuditLog;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminBackupController extends Controller
{
    public function __construct(
        private readonly BackupService $backup,
    ) {
    }

    private function writeAudit(string $key, mixed $old, mixed $new, string $reason): void
    {
        try {
            if (!class_exists(SettingAuditLog::class)) {
                return;
            }
            SettingAuditLog::create([
                'actor_id' => auth()->id(),
                'actor_role' => 'admin',
                'ip_address' => request()->ip(),
                'scope' => 'platform',
                'group_name' => 'maintenance',
                'setting_key' => $key,
                'old_value_masked' => mb_substr((string) ($old ?? 'null'), 0, 250),
                'new_value_masked' => mb_substr((string) ($new ?? 'null'), 0, 250),
                'reason' => mb_substr($reason, 0, 490),
            ]);
        } catch (\Throwable) {
        }
    }

    public function index(): View
    {
        $env = $this->backup->environmentInfo();
        $stored = $this->backup->listStoredBackups();
        $tables = $this->backup->listDatabaseTables();

        $users = collect();
        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->orderByDesc('id')
                ->limit(250)
                ->get(['id', 'name', 'mobile', 'email']);
        }

        $workspaces = collect();
        if (Schema::hasTable('core_workspaces')) {
            $workspaces = DB::table('core_workspaces as w')
                ->leftJoin('users as u', 'u.id', '=', 'w.owner_id')
                ->orderByDesc('w.id')
                ->limit(250)
                ->get(['w.id', 'w.name', 'w.slug', 'w.owner_id', 'u.name as owner_name', 'u.mobile as owner_mobile']);
        }

        $pluginDatabases = is_array($env['dedicated_plugin_dbs'] ?? null)
            ? $env['dedicated_plugin_dbs']
            : $this->backup->listDedicatedPluginDatabases();

        return view('backup::admin.index', [
            'env' => $env,
            'stored' => $stored,
            'tablesCount' => count($tables),
            'pluginDatabases' => $pluginDatabases,
            'users' => $users,
            'workspaces' => $workspaces,
        ]);
    }

    public function create(Request $request): BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate([
            'format' => ['required', 'in:zip,sql,json'],
            'destination' => ['required', 'in:download,archive'],
            'include_files' => ['nullable', 'boolean'],
            'include_code' => ['nullable', 'boolean'],
            'include_plugin_dbs' => ['nullable', 'boolean'],
        ]);

        $includeFiles = $request->boolean('include_files', true);
        $includeCode = $request->boolean('include_code', false);
        $includePluginDbs = $request->has('include_plugin_dbs_present')
            ? $request->boolean('include_plugin_dbs')
            : $request->boolean('include_plugin_dbs', true);
        $saveToArchive = $data['destination'] === 'archive';
        $actorId = (int) ($request->user()?->getKey() ?? 0);

        try {
            $res = $this->backup->createFullBackup($data['format'], $includeFiles, $saveToArchive, $actorId ?: null, $includeCode, $includePluginDbs);
        } catch (\Throwable $e) {
            return back()->withErrors(['backup' => $e->getMessage()]);
        }

        $this->writeAudit(
            'backup.create',
            null,
            $res['filename'],
            "تهیه بکاپ کامل ({$res['format']}) در حالت {$data['destination']}"
        );

        if ($saveToArchive) {
            $pdbCount = (int) ($res['plugin_databases_count'] ?? 0);
            $pdbNote = $pdbCount > 0
                ? " + {$pdbCount} دیتابیس اختصاصی پلاگین ({$res['plugin_tables_count']} جدول، " . number_format((int) ($res['plugin_rows_count'] ?? 0)) . ' ردیف)'
                : '';
            return redirect()
                ->route('admin.backups.index')
                ->with('status', "فایل پشتیبان «{$res['filename']}» ({$res['tables_count']} جدول هسته، " . number_format($res['total_rows']) . " ردیف{$pdbNote}) با موفقیت در سرور/لوکال ذخیره شد.");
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

    public function createCustomer(Request $request): BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'min:1'],
            'workspace_id' => ['nullable', 'integer', 'min:1'],
            'format' => ['required', 'in:zip,sql,json'],
        ]);

        $actorId = (int) ($request->user()?->getKey() ?? 0);

        try {
            $res = $this->backup->createCustomerBackup(
                (int) $data['user_id'],
                !empty($data['workspace_id']) ? (int) $data['workspace_id'] : null,
                $data['format'],
                $actorId ?: null
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['customer_backup' => $e->getMessage()]);
        }

        $this->writeAudit(
            'backup.customer',
            null,
            $res['filename'],
            "خروجی بکاپ اختصاصی کاربر #{$data['user_id']}"
        );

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

    public function downloadStored(string $file): BinaryFileResponse|RedirectResponse
    {
        $path = $this->backup->resolveStoredBackupPath($file);
        if (!$path) {
            return back()->withErrors(['backup' => 'فایل بکاپ موردنظر یافت نشد.']);
        }
        return response()->download($path, basename($path));
    }

    public function deleteStored(string $file): RedirectResponse
    {
        $ok = $this->backup->deleteStoredBackup($file);
        if (!$ok) {
            return back()->withErrors(['backup' => 'فایل بکاپ یافت نشد یا قابل حذف نیست.']);
        }
        $this->writeAudit('backup.delete', $file, null, 'حذف فایل بکاپ از آرشیو');
        return redirect()
            ->route('admin.backups.index')
            ->with('status', "فایل پشتیبان «{$file}» حذف شد.");
    }

    public function cleanupExpired(): RedirectResponse
    {
        $deleted = $this->backup->cleanupExpiredBackups();
        if ($deleted > 0) {
            $this->writeAudit('backup.cleanup', null, (string) $deleted, 'پاکسازی بکاپ‌های منقضی‌شده');
        }
        return redirect()
            ->route('admin.backups.index')
            ->with('status', $deleted > 0
                ? "تعداد {$deleted} فایل پشتیبان منقضی‌شده پاکسازی شد."
                : 'فایل بکاپ منقضی‌شده‌ای برای پاکسازی وجود ندارد.');
    }

    public function restore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'confirm_restore' => ['accepted'],
            'stored_file' => ['nullable', 'string', 'max:255'],
            'backup_file' => ['nullable', 'file', 'max:102400'],
        ], [
            'confirm_restore.accepted' => 'برای بازیابی بکاپ باید تیک تایید جایگزینی داده‌ها را بزنید.',
        ]);

        $actorId = (int) ($request->user()?->getKey() ?? 0);
        $sourcePath = null;
        $ext = null;
        $sourceName = null;

        if ($request->hasFile('backup_file')) {
            $uploaded = $request->file('backup_file');
            $ext = strtolower((string) $uploaded->getClientOriginalExtension());
            $sourcePath = $uploaded->getRealPath();
            $sourceName = $uploaded->getClientOriginalName();
        } elseif (!empty($data['stored_file'])) {
            $resolved = $this->backup->resolveStoredBackupPath($data['stored_file']);
            if (!$resolved) {
                return back()->withErrors(['restore' => 'فایل بکاپ انتخاب‌شده در آرشیو یافت نشد.']);
            }
            $sourcePath = $resolved;
            $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
            $sourceName = basename($resolved);
        }

        if (!$sourcePath || !$ext) {
            return back()->withErrors(['restore' => 'لطفاً یک فایل بکاپ (.zip, .sql, .json) آپلود یا از آرشیو انتخاب کنید.']);
        }

        try {
            $res = $this->backup->restoreFromFile($sourcePath, $ext, $actorId ?: null);
        } catch (\Throwable $e) {
            return back()->withErrors(['restore' => 'خطا در بازیابی بکاپ: ' . $e->getMessage()]);
        }

        $this->writeAudit('backup.restore', $res['safety_backup'], $sourceName, 'بازیابی بکاپ کامل پلتفرم');

        $restoredPlugins = is_array($res['plugin_databases_restored'] ?? null) ? $res['plugin_databases_restored'] : [];
        $skippedPlugins = is_array($res['plugin_databases_skipped'] ?? null) ? $res['plugin_databases_skipped'] : [];
        $pluginNote = '';
        if ($restoredPlugins !== []) {
            $pluginNote .= ' دیتابیس اختصاصی بازیابی‌شده: ' . implode('، ', $restoredPlugins) . '.';
        }
        if ($skippedPlugins !== []) {
            $pluginNote .= ' دیتابیس‌های متصل‌نشده (ردشده): ' . implode('، ', $skippedPlugins) . '.';
        }

        return redirect()
            ->route('admin.backups.index')
            ->with('status', "بازیابی از «{$sourceName}» با موفقیت انجام شد.{$pluginNote} یک نسخه پشتیبان ایمنی قبل از تغییر با نام «{$res['safety_backup']}» ذخیره شد.");
    }

    public function restorePlugin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plugin_key' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,63}$/'],
            'confirm_restore' => ['accepted'],
            'stored_file' => ['nullable', 'string', 'max:255'],
            'backup_file' => ['nullable', 'file', 'max:102400'],
        ], [
            'plugin_key.required' => 'لطفاً افزونه مقصد را انتخاب کنید.',
            'plugin_key.regex' => 'کلید افزونه نامعتبر است.',
            'confirm_restore.accepted' => 'برای بازیابی دیتابیس افزونه باید تیک تایید جایگزینی را بزنید.',
        ]);

        $actorId = (int) ($request->user()?->getKey() ?? 0);
        $sourcePath = null;
        $ext = null;
        $sourceName = null;

        if ($request->hasFile('backup_file')) {
            $uploaded = $request->file('backup_file');
            $ext = strtolower((string) $uploaded->getClientOriginalExtension());
            $sourcePath = $uploaded->getRealPath();
            $sourceName = $uploaded->getClientOriginalName();
        } elseif (!empty($data['stored_file'])) {
            $resolved = $this->backup->resolveStoredBackupPath($data['stored_file']);
            if (!$resolved) {
                return back()->withErrors(['restore_plugin' => 'فایل بکاپ انتخاب‌شده در آرشیو یافت نشد.']);
            }
            $sourcePath = $resolved;
            $ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
            $sourceName = basename($resolved);
        }

        if (!$sourcePath || !$ext) {
            return back()->withErrors(['restore_plugin' => 'لطفاً یک فایل بکاپ (.zip, .sql, .json) آپلود یا از آرشیو انتخاب کنید.']);
        }

        $pluginKey = strtolower(trim((string) $data['plugin_key']));

        try {
            $res = $this->backup->restorePluginDatabase($pluginKey, $sourcePath, $ext, true, $actorId ?: null);
        } catch (\Throwable $e) {
            return back()->withErrors(['restore_plugin' => 'خطا در بازیابی دیتابیس افزونه: ' . $e->getMessage()]);
        }

        $safetyName = (string) ($res['safety_backup'] ?? '');
        $this->writeAudit(
            'backup.restore_plugin',
            $safetyName !== '' ? $safetyName : $pluginKey,
            $sourceName,
            "بازیابی مستقل دیتابیس اختصاصی افزونه {$pluginKey}"
        );

        $safetyNote = $safetyName !== ''
            ? " نسخه پشتیبان ایمنی قبل از تغییر با نام «{$safetyName}» ذخیره شد."
            : '';

        return redirect()
            ->route('admin.backups.index')
            ->with('status', "دیتابیس اختصاصی افزونه «{$pluginKey}» ({$res['connection']}) از «{$sourceName}» بدون تغییر دیتابیس هسته با موفقیت بازیابی شد.{$safetyNote}");
    }
}
