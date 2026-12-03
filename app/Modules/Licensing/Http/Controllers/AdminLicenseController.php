<?php

namespace App\Modules\Licensing\Http\Controllers;

use App\Modules\Licensing\Services\LicenseManagerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class AdminLicenseController extends Controller
{
    public function __construct(private readonly LicenseManagerService $licenses)
    {
    }

    public function index(): View
    {
        $items = $this->licenses->listLicenses();

        return view('licensing::index', [
            'licenses' => $items,
            'stats' => [
                'total' => $items->count(),
                'active' => $items->where('status', 'active')->count(),
                'suspended' => $items->where('status', 'suspended')->count(),
                'expired' => $items->where('status', 'expired')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'holder_name' => ['required', 'string', 'max:150'],
            'holder_email' => ['nullable', 'email', 'max:150'],
            'product_code' => ['nullable', 'string', 'max:80'],
            'max_installations' => ['nullable', 'integer', 'min:1', 'max:500'],
            'offline_grace_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $lic = $this->licenses->issueLicense($data);

        return back()->with('success', "لایسنس جدید با کد {$lic->license_key} صادر شد.");
    }

    public function renew(Request $request, string $key): RedirectResponse
    {
        $days = max(1, min(3650, (int) $request->input('days', 365)));
        $res = $this->licenses->renew($key, $days);

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function suspend(Request $request, string $key): RedirectResponse
    {
        $action = (string) $request->input('action', 'suspend');
        if ($action === 'reactivate') {
            $ok = $this->licenses->reactivate($key);
            return back()->with($ok ? 'success' : 'error', $ok ? 'لایسنس مجدداً فعال شد.' : 'لایسنس یافت نشد.');
        }

        $ok = $this->licenses->suspend($key, trim((string) $request->input('reason', 'تعلیق توسط مدیر کل')));

        return back()->with($ok ? 'success' : 'error', $ok ? 'لایسنس با موفقیت معلق شد.' : 'لایسنس یافت نشد.');
    }

    public function transfer(Request $request, string $key): RedirectResponse
    {
        $data = $request->validate([
            'from_fingerprint' => ['required', 'string', 'max:128'],
            'to_fingerprint' => ['required', 'string', 'max:128'],
            'domain' => ['nullable', 'string', 'max:180'],
        ]);

        $res = $this->licenses->transfer($key, $data['from_fingerprint'], $data['to_fingerprint'], [
            'domain' => $data['domain'] ?? null,
        ]);

        return back()->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'عملیات انجام شد.'));
    }
}
