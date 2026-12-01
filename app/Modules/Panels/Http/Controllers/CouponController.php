<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Modules\Panels\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(
        private readonly CouponService $coupons,
    ) {
    }

    public function index(): View
    {
        $this->coupons->ensureSchema();

        $coupons = Schema::hasTable('core_coupons')
            ? DB::table('core_coupons')->orderByDesc('id')->get()
            : collect();

        $recentRedemptions = Schema::hasTable('core_coupon_redemptions')
            ? DB::table('core_coupon_redemptions')->orderByDesc('id')->limit(30)->get()
            : collect();

        return view('panels::coupons.index', [
            'coupons' => $coupons,
            'recentRedemptions' => $recentRedemptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->coupons->ensureSchema();

        $data = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:64'],
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount_minor' => ['nullable', 'integer', 'min:0'],
            'min_purchase_minor' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:0'],
            'scope' => ['nullable', 'string', 'max:64'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
        ], [
            'code.required' => 'کد تخفیف الزامی است.',
            'title.required' => 'عنوان کوپن الزامی است.',
            'value.required' => 'مقدار تخفیف الزامی است.',
        ]);

        $code = strtoupper(trim((string) $data['code']));
        if ($data['type'] === 'percent' && (int) $data['value'] > 100) {
            return back()->withErrors(['value' => 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.'])->withInput();
        }

        if (DB::table('core_coupons')->whereRaw('UPPER(TRIM(code)) = ?', [$code])->exists()) {
            return back()->withErrors(['code' => "کد تخفیف «{$code}» قبلاً ثبت شده است."])->withInput();
        }

        DB::table('core_coupons')->insert([
            'code' => $code,
            'title' => trim((string) $data['title']),
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'max_discount_minor' => max(0, (int) ($data['max_discount_minor'] ?? 0)),
            'min_purchase_minor' => max(0, (int) ($data['min_purchase_minor'] ?? 0)),
            'max_uses' => ! empty($data['max_uses']) ? (int) $data['max_uses'] : null,
            'used_count' => 0,
            'per_user_limit' => (int) ($data['per_user_limit'] ?? 1),
            'scope' => trim((string) ($data['scope'] ?? 'all')) ?: 'all',
            'is_active' => 1,
            'starts_at' => ! empty($data['starts_at']) ? $data['starts_at'] : null,
            'ends_at' => ! empty($data['ends_at']) ? $data['ends_at'] : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "کد تخفیف «{$code}» با موفقیت ایجاد شد.");
    }

    public function toggle(int $coupon): RedirectResponse
    {
        $this->coupons->ensureSchema();
        $row = DB::table('core_coupons')->where('id', $coupon)->first();
        if (! $row) {
            return back()->with('error', 'کوپن مورد نظر یافت نشد.');
        }

        DB::table('core_coupons')->where('id', $coupon)->update([
            'is_active' => ! (bool) $row->is_active,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'وضعیت کد تخفیف به‌روزرسانی شد.');
    }

    public function destroy(int $coupon): RedirectResponse
    {
        $this->coupons->ensureSchema();
        DB::table('core_coupons')->where('id', $coupon)->delete();

        return back()->with('success', 'کد تخفیف حذف شد.');
    }
}
