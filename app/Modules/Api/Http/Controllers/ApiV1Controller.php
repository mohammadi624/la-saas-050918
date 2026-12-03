<?php

namespace App\Modules\Api\Http\Controllers;

use App\Modules\Licensing\Services\LicenseManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Sazeh\Core\Plugins\DomainPluginRegistry;
use Sazeh\Core\Plugins\PluginManifestService;

class ApiV1Controller extends Controller
{
    public function health(): JsonResponse
    {
        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (\Throwable) {
        }

        $cacheOk = false;
        try {
            Cache::put('sazeh:health:ping', '1', 15);
            $cacheOk = Cache::get('sazeh:health:ping') === '1';
        } catch (\Throwable) {
        }

        $storageOk = false;
        try {
            $disk = Storage::disk('public');
            $storageOk = $disk->exists('.') || is_writable(storage_path('app'));
        } catch (\Throwable) {
        }

        $pendingJobs = 0;
        $failedJobs = 0;
        try {
            if (Schema::hasTable('jobs')) {
                $pendingJobs = DB::table('jobs')->count();
            }
            if (Schema::hasTable('failed_jobs')) {
                $failedJobs = DB::table('failed_jobs')->count();
            }
        } catch (\Throwable) {
        }

        $healthy = $dbOk && $cacheOk;

        return response()->json([
            'ok' => $healthy,
            'status' => $healthy ? 'healthy' : 'degraded',
            'api_version' => 'v1',
            'core_version' => PluginManifestService::CORE_VERSION,
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'database' => $dbOk,
                'cache' => $cacheOk,
                'storage' => $storageOk,
                'queue' => [
                    'connection' => config('queue.default', 'sync'),
                    'pending_jobs' => $pendingJobs,
                    'failed_jobs' => $failedJobs,
                ],
            ],
        ], $healthy ? 200 : 503);
    }

    public function verifyLicense(Request $request, LicenseManagerService $licenses): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'machine_fingerprint' => ['required', 'string', 'max:128'],
            'domain' => ['nullable', 'string', 'max:180'],
            'host_label' => ['nullable', 'string', 'max:120'],
        ]);

        $res = $licenses->activate($data['license_key'], $data['machine_fingerprint'], [
            'domain' => $data['domain'] ?? null,
            'host_label' => $data['host_label'] ?? null,
        ]);

        return response()->json($res, ! empty($res['ok']) ? 200 : 403);
    }

    public function plugins(DomainPluginRegistry $registry, PluginManifestService $manifests): JsonResponse
    {
        $manifests->syncFromRegistry($registry);
        $list = [];
        foreach ($registry->all() as $key => $plugin) {
            $m = $manifests->resolveManifest($plugin);
            $m['is_active'] = $manifests->isActive($key);
            $list[] = $m;
        }

        return response()->json([
            'ok' => true,
            'api_version' => 'v1',
            'core_version' => PluginManifestService::CORE_VERSION,
            'data' => $list,
        ]);
    }
}
