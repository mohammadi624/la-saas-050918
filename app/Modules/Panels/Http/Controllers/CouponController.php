<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Modules\Panels\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Sazeh\Core\Support\Identifier;
use Sazeh\Core\Support\Jalali;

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
            'starts_at' => ['nullable', 'string', 'max:64'],
            'ends_at' => ['nullable', 'string', 'max:64'],
        ], [
            'code.required' => 'کد تخفیف الزامی است.',
            'title.required' => 'عنوان کوپن الزامی است.',
            'value.required' => 'مقدار تخفیف الزامی است.',
        ]);

        $startsAt = null;
        if (filled($data['starts_at'] ?? null)) {
            $startsAt = $this->parseJalaliOrGregorianDateTime($data['starts_at'], '00:00:00');
            if ($startsAt === null) {
                return back()->withErrors([
                    'starts_at' => 'تاریخ شروع نامعتبر است. نمونه معتبر: 1405/09/11 00:00',
                ])->withInput();
            }
        }

        $endsAt = null;
        if (filled($data['ends_at'] ?? null)) {
            $endsAt = $this->parseJalaliOrGregorianDateTime($data['ends_at'], '23:59:59');
            if ($endsAt === null) {
                return back()->withErrors([
                    'ends_at' => 'تاریخ انقضا نامعتبر است. نمونه معتبر: 1405/09/30 23:59',
                ])->withInput();
            }
        }

        if ($startsAt !== null && $endsAt !== null && $endsAt->lt($startsAt)) {
            return back()->withErrors([
                'ends_at' => 'تاریخ انقضا نمی‌تواند قبل از تاریخ شروع باشد.',
            ])->withInput();
        }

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
            'starts_at' => $startsAt?->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt?->format('Y-m-d H:i:s'),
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

    private function parseJalaliOrGregorianDateTime(string $raw, string $defaultTime = '00:00:00'): ?Carbon
    {
        $clean = trim(str_replace(['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'], ['0','1','2','3','4','5','6','7','8','9'], Identifier::toLatinDigits($raw)));
        if ($clean === '') {
            return null;
        }

        if (preg_match('#^(\d{4})[/\-.](\d{1,2})[/\-.](\d{1,2})(?:[\sT]+(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?$#', $clean, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            $hour = isset($m[4]) ? (int) $m[4] : null;
            $min = isset($m[5]) ? (int) $m[5] : null;
            $sec = isset($m[6]) ? (int) $m[6] : 0;

            if ($hour !== null && ($hour < 0 || $hour > 23 || $min < 0 || $min > 59 || $sec < 0 || $sec > 59)) {
                return null;
            }

            $timePart = $hour !== null
                ? sprintf('%02d:%02d:%02d', $hour, $min, $sec)
                : $defaultTime;

            if ($year >= 1200 && $year <= 1650) {
                $gregorianDate = Jalali::parse(sprintf('%04d/%02d/%02d', $year, $month, $day));
                if ($gregorianDate === null) {
                    return null;
                }

                return Carbon::createFromFormat('Y-m-d H:i:s', $gregorianDate . ' ' . $timePart, 'Asia/Tehran')
                    ->setTimezone((string) config('app.timezone', 'UTC'));
            }

            if ($year >= 1900 && $year <= 2150 && checkdate($month, $day, $year)) {
                return Carbon::createFromFormat(
                    'Y-m-d H:i:s',
                    sprintf('%04d-%02d-%02d %s', $year, $month, $day, $timePart),
                    (string) config('app.timezone', 'UTC')
                );
            }

            return null;
        }

        try {
            return Carbon::parse($clean)->setTimezone((string) config('app.timezone', 'UTC'));
        } catch (\Throwable) {
            return null;
        }
    }
}
