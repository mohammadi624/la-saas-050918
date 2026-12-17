<?php

namespace App\Modules\Media\Services;

use App\Modules\Media\Jobs\ProcessMediaUploadJob;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    private const BLOCKED_EXTENSIONS = [
        'php', 'phtml', 'php3', 'php4', 'php5', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'mjs', 'html', 'htm', 'htaccess',
    ];

    public function ensureSchema(): void
    {
        try {
            if (!Schema::hasTable('core_media_files')) {
                Schema::create('core_media_files', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('workspace_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('owner_type', 32)->default('workspace')->index();
                    $table->string('collection', 64)->default('general')->index();
                    $table->string('disk', 32)->default('public');
                    $table->string('path', 500);
                    $table->string('thumbnail_path', 500)->nullable();
                    $table->string('original_name', 255);
                    $table->string('mime_type', 120)->default('application/octet-stream');
                    $table->string('extension', 24)->default('');
                    $table->unsignedBigInteger('size_bytes')->default(0);
                    $table->unsignedInteger('width')->nullable();
                    $table->unsignedInteger('height')->nullable();
                    $table->string('sha256', 64)->nullable()->index();
                    $table->string('visibility', 16)->default('public');
                    $table->string('alt_text', 255)->nullable();
                    $table->string('processing_status', 24)->default('ready')->index();
                    $table->timestamp('processed_at')->nullable();
                    $table->longText('meta')->nullable();
                    $table->timestamps();
                    $table->softDeletes();
                });
            }

            if (!Schema::hasTable('jobs')) {
                Schema::create('jobs', function (Blueprint $table) {
                    $table->id();
                    $table->string('queue')->index();
                    $table->longText('payload');
                    $table->unsignedTinyInteger('attempts');
                    $table->unsignedInteger('reserved_at')->nullable();
                    $table->unsignedInteger('available_at');
                    $table->unsignedInteger('created_at');
                });
            }

            if (!Schema::hasTable('job_batches')) {
                Schema::create('job_batches', function (Blueprint $table) {
                    $table->string('id')->primary();
                    $table->string('name');
                    $table->integer('total_jobs');
                    $table->integer('pending_jobs');
                    $table->integer('failed_jobs');
                    $table->longText('failed_job_ids');
                    $table->mediumText('options')->nullable();
                    $table->integer('cancelled_at')->nullable();
                    $table->integer('created_at');
                    $table->integer('finished_at')->nullable();
                });
            }

            if (!Schema::hasTable('failed_jobs')) {
                Schema::create('failed_jobs', function (Blueprint $table) {
                    $table->id();
                    $table->string('uuid')->unique();
                    $table->text('connection');
                    $table->text('queue');
                    $table->longText('payload');
                    $table->longText('exception');
                    $table->timestamp('failed_at')->useCurrent();
                });
            }

            foreach (['panel_definitions', 'core_plans', 'ps_plans'] as $planTbl) {
                if (Schema::hasTable($planTbl) && !Schema::hasColumn($planTbl, 'storage_mb')) {
                    Schema::table($planTbl, function (Blueprint $table) {
                        $table->unsignedInteger('storage_mb')->nullable();
                    });
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('MediaService::ensureSchema failed: ' . $e->getMessage());
        }
    }

    public static function parseExtraStorageAddonMb(array $addon): int
    {
        $qty = max(0, (int) ($addon['qty'] ?? 0));
        if ($qty <= 0) {
            return 0;
        }
        if (isset($addon['storage_mb']) && is_numeric($addon['storage_mb']) && (int) $addon['storage_mb'] > 0) {
            return (int) $addon['storage_mb'] * $qty;
        }

        $raw = trim((string) (($addon['title'] ?? '') . ' ' . ($addon['description'] ?? '') . ' ' . ($addon['unit'] ?? '')));
        $latin = strtr($raw, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        if (preg_match('/(\d+)\s*(?:مگابایت|mb)/iu', $latin, $m)) {
            return max(1, (int) $m[1]) * $qty;
        }
        if (preg_match('/(\d+)\s*(?:گیگابایت|گیگ|gb)/iu', $latin, $m)) {
            return max(1, (int) $m[1]) * 1024 * $qty;
        }

        // پیش‌فرض هر واحد بسته‌ فضای اضافه = ۱ گیگابایت (۱۰۲۴ مگابایت)
        return 1024 * $qty;
    }

    public static function formatStorageMbLabel(?int $quotaMb, ?int $defaultPlatformMb = null): string
    {
        if ($quotaMb === 0) {
            return 'فضای نامحدود';
        }
        if ($quotaMb === null) {
            return $defaultPlatformMb !== null
                ? 'پیش‌فرض پلتفرم (' . self::formatStorageMbLabel($defaultPlatformMb) . ')'
                : 'پیش‌فرض پلتفرم';
        }
        if ($quotaMb >= 1024) {
            $gb = $quotaMb / 1024;
            $gbStr = (floor($gb) == $gb) ? (string) (int) $gb : (string) round($gb, 1);
            return $gbStr . ' گیگابایت (' . number_format($quotaMb) . ' MB)';
        }
        return number_format($quotaMb) . ' مگابایت';
    }

    public function getConfig(): array
    {
        $defaults = [
            'media_default_quota_mb' => 250,
            'media_max_file_size_mb' => 10,
            'media_allowed_extensions' => 'jpg,jpeg,png,webp,gif,pdf,docx,xlsx,zip',
            'media_image_max_width' => 1920,
            'media_generate_thumbnails' => true,
            'queue_enabled_for_media' => true,
        ];

        try {
            if (Schema::hasTable('platform_settings')) {
                $rows = DB::table('platform_settings')
                    ->where('scope', 'platform')
                    ->whereNull('scope_id')
                    ->where('group_name', 'media_queue')
                    ->pluck('setting_value', 'setting_key')
                    ->all();

                foreach ($defaults as $k => $def) {
                    if (!array_key_exists($k, $rows) || $rows[$k] === null || $rows[$k] === '') {
                        continue;
                    }
                    if (is_bool($def)) {
                        $defaults[$k] = in_array(strtolower((string) $rows[$k]), ['1', 'true', 'yes', 'on'], true);
                    } elseif (is_int($def)) {
                        $defaults[$k] = max(0, (int) $rows[$k]);
                    } else {
                        $defaults[$k] = (string) $rows[$k];
                    }
                }
            }
        } catch (\Throwable) {
        }

        $exts = array_values(array_filter(array_map(
            fn ($x) => strtolower(trim((string) $x, " \t\n\r\0\x0B.")),
            explode(',', (string) $defaults['media_allowed_extensions'])
        )));
        $defaults['allowed_extensions_list'] = array_values(array_diff($exts, self::BLOCKED_EXTENSIONS));

        return $defaults;
    }

    public function getWorkspaceQuotaSummary(?int $workspaceId): array
    {
        $this->ensureSchema();
        $cfg = $this->getConfig();
        $defaultQuotaMb = (int) $cfg['media_default_quota_mb'];
        $quotaMb = $defaultQuotaMb;
        $source = 'platform_default';

        if ($workspaceId !== null && $workspaceId > 0) {
            try {
                $ws = Schema::hasTable('core_workspaces')
                    ? DB::table('core_workspaces')->where('id', $workspaceId)->first()
                    : null;
                $wsSettings = ($ws && !empty($ws->settings)) ? json_decode((string) $ws->settings, true) : [];
                $isManualOverride = is_array($wsSettings)
                    && !empty($wsSettings['storage_quota_manual'])
                    && array_key_exists('storage_quota_mb', $wsSettings)
                    && is_numeric($wsSettings['storage_quota_mb']);

                if ($isManualOverride) {
                    // ۱. سهمیه دستی اختصاصی تنظیم‌شده در /admin/media
                    $quotaMb = max(0, (int) $wsSettings['storage_quota_mb']);
                    $source = 'workspace_override';
                } elseif (is_array($wsSettings) && array_key_exists('storage_quota_mb', $wsSettings) && is_numeric($wsSettings['storage_quota_mb'])) {
                    $quotaMb = max(0, (int) $wsSettings['storage_quota_mb']);
                    $source = 'workspace_override';
                } else {
                    // ۲. بررسی سهمیه ذخیره‌شده در core_workspace_features (حاصل از خرید پنل یا تنظیم دستی)
                    $featureResolved = false;
                    if (Schema::hasTable('core_workspace_features')) {
                        $feat = DB::table('core_workspace_features')
                            ->where('workspace_id', $workspaceId)
                            ->whereIn('feature', ['storage_mb', 'max_storage_mb', 'extra_storage_mb'])
                            ->orderByRaw("CASE feature WHEN 'storage_mb' THEN 1 WHEN 'max_storage_mb' THEN 2 ELSE 3 END")
                            ->first();
                        if ($feat) {
                            if (!empty($feat->is_unlimited)) {
                                $quotaMb = 0;
                                $source = 'plan_addon';
                                $featureResolved = true;
                            } elseif ($feat->limit_value !== null && (int) $feat->limit_value >= 0) {
                                $quotaMb = (int) $feat->limit_value;
                                $source = 'plan_addon';
                                $featureResolved = true;
                            }
                        }
                    }

                    // ۳. در غیر این صورت خواندن از پلن فعال فضای کاری (core_plans یا panel_definitions) + افزونه extra-storage
                    if (!$featureResolved && $ws && isset($ws->plan_id) && (int) $ws->plan_id > 0) {
                        $planStorage = null;
                        if (Schema::hasTable('core_plans') && Schema::hasColumn('core_plans', 'storage_mb')) {
                            $planStorage = DB::table('core_plans')->where('id', $ws->plan_id)->value('storage_mb');
                        }
                        if ($planStorage === null && Schema::hasTable('panel_definitions') && Schema::hasColumn('panel_definitions', 'storage_mb')) {
                            $planStorage = DB::table('panel_definitions')->where('core_plan_id', $ws->plan_id)->value('storage_mb');
                        }
                        if ($planStorage !== null && is_numeric($planStorage)) {
                            $quotaMb = max(0, (int) $planStorage);
                            $source = 'plan_addon';
                        }
                    }

                    if (!$featureResolved && $quotaMb > 0 && Schema::hasTable('panel_orders')) {
                        $orders = DB::table('panel_orders')
                            ->where('workspace_id', $workspaceId)
                            ->where('status', 'paid')
                            ->orderByDesc('id')
                            ->limit(1)
                            ->get(['meta', 'selected_addons']);
                        $extraMb = 0;
                        foreach ($orders as $ord) {
                            $meta = !empty($ord->meta) ? json_decode((string) $ord->meta, true) : [];
                            $addons = [];
                            if (is_array($meta) && !empty($meta['selected_addons']) && is_array($meta['selected_addons'])) {
                                $addons = $meta['selected_addons'];
                            } elseif (is_array($meta) && !empty($meta['addons']) && is_array($meta['addons'])) {
                                $addons = $meta['addons'];
                            } elseif (!empty($ord->selected_addons)) {
                                $decoded = json_decode((string) $ord->selected_addons, true);
                                if (is_array($decoded)) $addons = $decoded;
                            }
                            foreach ($addons as $ad) {
                                if (is_array($ad) && ($ad['key'] ?? '') === 'extra-storage') {
                                    $extraMb += self::parseExtraStorageAddonMb($ad);
                                }
                            }
                        }
                        if ($extraMb > 0) {
                            $quotaMb += $extraMb;
                            $source = 'plan_addon';
                        }
                    }
                }
            } catch (\Throwable) {
            }
        } else {
            // سهمیه مدیریت پلتفرم نامحدود (0) در نظر گرفته می‌شود مگر محدود شود
            $quotaMb = 0;
            $source = 'platform_admin';
        }

        $query = DB::table('core_media_files')->whereNull('deleted_at');
        if ($workspaceId !== null && $workspaceId > 0) {
            $query->where('workspace_id', $workspaceId);
        } else {
            $query->whereNull('workspace_id');
        }

        $usedBytes = (int) (clone $query)->sum('size_bytes');
        $filesCount = (int) (clone $query)->count();
        $imagesCount = (int) (clone $query)->where('mime_type', 'like', 'image/%')->count();

        $unlimited = ($quotaMb === 0);
        $quotaBytes = $unlimited ? 0 : ($quotaMb * 1024 * 1024);
        $remainingBytes = $unlimited ? null : max(0, $quotaBytes - $usedBytes);
        $percent = $unlimited || $quotaBytes <= 0
            ? 0
            : min(100, (int) round(($usedBytes / $quotaBytes) * 100));

        return [
            'workspace_id' => $workspaceId,
            'unlimited' => $unlimited,
            'quota_mb' => $quotaMb,
            'quota_bytes' => $quotaBytes,
            'used_bytes' => $usedBytes,
            'used_mb' => round($usedBytes / (1024 * 1024), 2),
            'remaining_bytes' => $remainingBytes,
            'remaining_mb' => $remainingBytes === null ? null : round($remainingBytes / (1024 * 1024), 2),
            'percent' => $percent,
            'files_count' => $filesCount,
            'images_count' => $imagesCount,
            'source' => $source,
            'human_used' => $this->formatBytes($usedBytes),
            'human_quota' => $unlimited ? 'نامحدود' : $this->formatBytes($quotaBytes),
            'human_remaining' => $remainingBytes === null ? 'نامحدود' : $this->formatBytes($remainingBytes),
        ];
    }

    public function setWorkspaceQuotaMb(int $workspaceId, int $quotaMb): void
    {
        $this->ensureSchema();
        $quotaMb = max(0, $quotaMb);

        if (Schema::hasTable('core_workspace_features')) {
            DB::table('core_workspace_features')->updateOrInsert(
                ['workspace_id' => $workspaceId, 'feature' => 'storage_mb'],
                [
                    'enabled' => 1,
                    'limit_value' => $quotaMb,
                    'is_unlimited' => $quotaMb === 0 ? 1 : 0,
                ]
            );
        }

        if (Schema::hasTable('core_workspaces') && Schema::hasColumn('core_workspaces', 'settings')) {
            $ws = DB::table('core_workspaces')->where('id', $workspaceId)->first(['settings']);
            if ($ws) {
                $settings = !empty($ws->settings) ? json_decode((string) $ws->settings, true) : [];
                if (!is_array($settings)) {
                    $settings = [];
                }
                $settings['storage_quota_mb'] = $quotaMb;
                $settings['storage_quota_manual'] = true;
                DB::table('core_workspaces')
                    ->where('id', $workspaceId)
                    ->update([
                        'settings' => json_encode($settings, JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function upload(UploadedFile $file, array $options = []): object
    {
        $this->ensureSchema();
        $cfg = $this->getConfig();

        $workspaceId = isset($options['workspace_id']) && (int) $options['workspace_id'] > 0
            ? (int) $options['workspace_id']
            : null;
        $userId = max(1, (int) ($options['user_id'] ?? 1));
        $collection = preg_replace('/[^a-z0-9_-]/i', '', (string) ($options['collection'] ?? 'general')) ?: 'general';
        $altText = trim((string) ($options['alt_text'] ?? ''));

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        if ($ext === '' || in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
            throw new \RuntimeException('پسوند این فایل به دلایل امنیتی مجاز نیست.');
        }

        $allowed = $cfg['allowed_extensions_list'];
        if (!empty($allowed) && !in_array($ext, $allowed, true)) {
            throw new \RuntimeException('فرمت فایل مجاز نیست. فرمت‌های مجاز: ' . implode(', ', $allowed));
        }

        if ($ext === 'svg') {
            $rawSvg = (string) @file_get_contents($file->getRealPath());
            $sanitizedSvg = $this->sanitizeSvgContent($rawSvg);
            if ($sanitizedSvg === null) {
                throw new \RuntimeException('فایل SVG معتبر نیست یا شامل کدهای غیرمجاز (Script/Event) است.');
            }
        }

        $sizeBytes = max(0, (int) $file->getSize());
        $maxFileBytes = max(1, (int) $cfg['media_max_file_size_mb']) * 1024 * 1024;
        if ($sizeBytes > $maxFileBytes) {
            throw new \RuntimeException('حجم فایل از حداکثر مجاز هر آپلود (' . $cfg['media_max_file_size_mb'] . ' مگابایت) بیشتر است.');
        }

        $quota = $this->getWorkspaceQuotaSummary($workspaceId);
        if (!$quota['unlimited'] && ($quota['used_bytes'] + $sizeBytes) > $quota['quota_bytes']) {
            throw new \RuntimeException(
                'سهمیه فضای ذخیره‌سازی این پنل پر شده است (مصرف: ' . $quota['human_used'] . ' از ' . $quota['human_quota'] . ').'
            );
        }

        $scopeDir = $workspaceId ? ('ws-' . $workspaceId) : 'platform';
        $subDir = 'sazeh-media/' . $scopeDir . '/' . date('Y-m');
        $disk = 'public';
        $safeName = Str::random(24) . '.' . $ext;
        if ($ext === 'svg') {
            $sanitizedSvg = $this->sanitizeSvgContent((string) @file_get_contents($file->getRealPath()));
            if ($sanitizedSvg === null) {
                throw new \RuntimeException('فایل SVG معتبر نیست یا شامل کدهای غیرمجاز است.');
            }
            $storedPath = $subDir . '/' . $safeName;
            $savedOk = Storage::disk($disk)->put($storedPath, $sanitizedSvg);
            if (! $savedOk) {
                $storedPath = false;
            }
            $sizeBytes = strlen($sanitizedSvg);
        } else {
            $storedPath = $file->storeAs($subDir, $safeName, $disk);
        }

        if (!$storedPath) {
            throw new \RuntimeException('ذخیره‌سازی فایل روی دیسک با خطا مواجه شد.');
        }

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $origName = Str::limit((string) $file->getClientOriginalName(), 240, '');
        $now = now();

        $id = DB::table('core_media_files')->insertGetId([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'owner_type' => $workspaceId ? 'workspace' : 'platform',
            'collection' => $collection,
            'disk' => $disk,
            'path' => $storedPath,
            'thumbnail_path' => null,
            'original_name' => $origName !== '' ? $origName : $safeName,
            'mime_type' => $mime,
            'extension' => $ext,
            'size_bytes' => $sizeBytes,
            'width' => null,
            'height' => null,
            'sha256' => null,
            'visibility' => 'public',
            'alt_text' => $altText !== '' ? Str::limit($altText, 240, '') : null,
            'processing_status' => 'pending',
            'processed_at' => null,
            'meta' => json_encode(['queued_at' => $now->toIso8601String()], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        if (!empty($cfg['queue_enabled_for_media']) && config('queue.default') !== 'sync') {
            ProcessMediaUploadJob::dispatch($id);
        } else {
            ProcessMediaUploadJob::dispatchSync($id);
        }

        return DB::table('core_media_files')->where('id', $id)->first();
    }

    public function processUploadedMedia(int $mediaId): void
    {
        $row = DB::table('core_media_files')->where('id', $mediaId)->whereNull('deleted_at')->first();
        if (!$row) {
            return;
        }

        $disk = Storage::disk($row->disk ?: 'public');
        if (!$disk->exists($row->path)) {
            DB::table('core_media_files')->where('id', $mediaId)->update([
                'processing_status' => 'failed',
                'updated_at' => now(),
            ]);
            return;
        }

        $fullPath = $disk->path($row->path);
        $sha256 = is_file($fullPath) ? hash_file('sha256', $fullPath) : null;
        $width = null;
        $height = null;
        $thumbPath = $row->thumbnail_path;

        $isRasterImage = str_starts_with((string) $row->mime_type, 'image/')
            && !in_array(strtolower((string) $row->extension), ['svg', 'ico'], true);

        if ($isRasterImage && is_file($fullPath)) {
            $info = @getimagesize($fullPath);
            if (is_array($info) && count($info) >= 2) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }

            $cfg = $this->getConfig();
            if (!empty($cfg['media_generate_thumbnails']) && function_exists('imagecreatetruecolor') && $width && $height) {
                $thumbRel = $this->generateThumbnail($fullPath, $row->path, $disk, (int) ($info[2] ?? 0));
                if ($thumbRel !== null) {
                    $thumbPath = $thumbRel;
                }
            }
        }

        DB::table('core_media_files')->where('id', $mediaId)->update([
            'sha256' => $sha256,
            'width' => $width,
            'height' => $height,
            'thumbnail_path' => $thumbPath,
            'processing_status' => 'ready',
            'processed_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function generateThumbnail(string $fullPath, string $origRelPath, $disk, int $imageType): ?string
    {
        try {
            $src = match ($imageType) {
                IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($fullPath) : false,
                IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($fullPath) : false,
                IMAGETYPE_GIF => function_exists('imagecreatefromgif') ? @imagecreatefromgif($fullPath) : false,
                IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : false,
                default => false,
            };
            if (!$src) {
                return null;
            }

            $origW = imagesx($src);
            $origH = imagesy($src);
            if ($origW <= 0 || $origH <= 0) {
                imagedestroy($src);
                return null;
            }

            $maxThumb = 420;
            $scale = min(1.0, $maxThumb / max($origW, $origH));
            $dstW = max(1, (int) round($origW * $scale));
            $dstH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($dstW, $dstH);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);

            $dir = dirname($origRelPath);
            $base = pathinfo($origRelPath, PATHINFO_FILENAME);
            $thumbRel = $dir . '/thumb_' . $base . '.png';
            $thumbFull = $disk->path($thumbRel);
            if (!is_dir(dirname($thumbFull))) {
                @mkdir(dirname($thumbFull), 0775, true);
            }

            $ok = @imagepng($dst, $thumbFull, 6);
            imagedestroy($src);
            imagedestroy($dst);

            return $ok ? $thumbRel : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function deleteFile(int $id, ?int $workspaceId = null, bool $isAdmin = false): bool
    {
        $this->ensureSchema();
        $row = DB::table('core_media_files')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$row) {
            return false;
        }
        if (!$isAdmin) {
            if ($workspaceId !== null && (int) $row->workspace_id !== $workspaceId) {
                return false;
            }
            if ($workspaceId === null && $row->workspace_id !== null) {
                return false;
            }
        }

        $disk = Storage::disk($row->disk ?: 'public');
        if ($row->path && $disk->exists($row->path)) {
            $disk->delete($row->path);
        }
        if ($row->thumbnail_path && $disk->exists($row->thumbnail_path)) {
            $disk->delete($row->thumbnail_path);
        }

        DB::table('core_media_files')->where('id', $id)->update([
            'deleted_at' => now(),
            'updated_at' => now(),
        ]);

        return true;
    }

    public function listForWorkspace(?int $workspaceId, array $filters = []): array
    {
        $this->ensureSchema();
        $q = DB::table('core_media_files')->whereNull('deleted_at');

        if ($workspaceId !== null && $workspaceId > 0) {
            $q->where('workspace_id', $workspaceId);
        } elseif (!($filters['all_workspaces'] ?? false)) {
            $q->whereNull('workspace_id');
        }

        if (!empty($filters['collection']) && $filters['collection'] !== 'all') {
            $q->where('collection', (string) $filters['collection']);
        }
        if (!empty($filters['type']) && $filters['type'] === 'image') {
            $q->where('mime_type', 'like', 'image/%');
        } elseif (!empty($filters['type']) && $filters['type'] === 'doc') {
            $q->where('mime_type', 'not like', 'image/%');
        }
        if (!empty($filters['search'])) {
            $s = '%' . str_replace(['%', '_'], ['\%', '\_'], trim((string) $filters['search'])) . '%';
            $q->where(function ($sub) use ($s) {
                $sub->where('original_name', 'like', $s)->orWhere('alt_text', 'like', $s);
            });
        }

        $limit = max(1, min(120, (int) ($filters['limit'] ?? 48)));
        return $q->orderByDesc('id')->limit($limit)->get()->all();
    }

    public function urlFor(int $id): ?string
    {
        $row = DB::table('core_media_files')->where('id', $id)->whereNull('deleted_at')->first(['id']);
        return $row ? route('sazeh.media.preview', $row->id) : null;
    }

    public function getQueueStats(): array
    {
        $this->ensureSchema();
        $connection = (string) config('queue.default', 'sync');
        $pending = 0;
        $failed = 0;
        $recentFailed = [];

        try {
            if (Schema::hasTable('jobs')) {
                $pending = (int) DB::table('jobs')->count();
            }
            if (Schema::hasTable('failed_jobs')) {
                $failed = (int) DB::table('failed_jobs')->count();
                $recentFailed = DB::table('failed_jobs')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(['id', 'uuid', 'queue', 'failed_at', 'exception'])
                    ->all();
            }
        } catch (\Throwable) {
        }

        return [
            'connection' => $connection,
            'pending' => $pending,
            'failed' => $failed,
            'recent_failed' => $recentFailed,
            'gd_available' => function_exists('imagecreatetruecolor'),
        ];
    }

    public function runPendingQueueJobs(): array
    {
        $this->ensureSchema();
        $before = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;

        // پردازش صف دیتابیس + تکمیل فایل‌های pending مانده
        if (config('queue.default') !== 'sync' && Schema::hasTable('jobs') && $before > 0) {
            try {
                Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--tries' => 3,
                    '--timeout' => 60,
                ]);
            } catch (\Throwable) {
            }
        }

        $pendingMedia = DB::table('core_media_files')
            ->whereNull('deleted_at')
            ->where('processing_status', 'pending')
            ->limit(25)
            ->pluck('id')
            ->all();
        foreach ($pendingMedia as $mid) {
            $this->processUploadedMedia((int) $mid);
        }

        $after = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
        return [
            'processed_jobs' => max(0, $before - $after) + count($pendingMedia),
            'remaining_jobs' => $after,
            'output' => trim((string) Artisan::output()),
        ];
    }

    public function retryFailedJobs(): int
    {
        $this->ensureSchema();
        if (!Schema::hasTable('failed_jobs')) {
            return 0;
        }
        $count = (int) DB::table('failed_jobs')->count();
        if ($count > 0) {
            Artisan::call('queue:retry', ['id' => ['all']]);
        }
        return $count;
    }

    public function flushFailedJobs(): int
    {
        $this->ensureSchema();
        if (!Schema::hasTable('failed_jobs')) {
            return 0;
        }
        $count = (int) DB::table('failed_jobs')->count();
        Artisan::call('queue:flush');
        return $count;
    }

    private function sanitizeSvgContent(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || ! str_contains(strtolower($trimmed), '<svg')) {
            return null;
        }
        // Reject dangerous active content / external entities
        if (preg_match('/<!ENTITY|<!DOCTYPE/i', $trimmed)) {
            return null;
        }
        $clean = preg_replace('#<\s*(script|foreignObject|iframe|object|embed|applet|meta|link|base)\b[^>]*>.*?</\s*\1\s*>#is', '', $trimmed) ?? $trimmed;
        $clean = preg_replace('#<\s*(script|foreignObject|iframe|object|embed|applet|meta|link|base)\b[^>]*>#is', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/\b(?:href|xlink:href|src)\s*=\s*(?:"\s*(?:javascript:|data:\s*text\/html|vbscript:)[^"]*"|\'\s*(?:javascript:|data:\s*text\/html|vbscript:)[^\']*\'|(?:javascript:|data:\s*text\/html|vbscript:)[^\s>]*)/i', '', $clean) ?? $clean;

        if (! str_contains(strtolower($clean), '<svg')) {
            return null;
        }

        return $clean;
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $val = $bytes / (1024 ** $pow);
        return round($val, $pow >= 2 ? 2 : 0) . ' ' . $units[$pow];
    }
}
