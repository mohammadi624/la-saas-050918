<?php

namespace App\Modules\Panels\Models;

/** منطق خالص ماژول (بدون Laravel؛ قابل تست مستقل) */
final class PanelRules
{
    public static function usersLabel(?bool $unlimited, ?int $max): string
    {
        if ($unlimited) {
            return 'نامحدود';
        }

        $count = (int) ($max ?? 0);

        return $count === 0 ? 'تک‌کاربره' : $count . ' کاربر';
    }

    public static function yearlyDiscount(?int $monthly, ?int $yearly): int
    {
        $m = (int) ($monthly ?? 0);
        $y = (int) ($yearly ?? 0);
        if ($m <= 0 || $y <= 0) {
            return 0;
        }
        $full = $m * 12;

        return $y >= $full ? 0 : (int) round(($full - $y) * 100 / $full);
    }

    public static function parseAmount(mixed $s): ?int
    {
        if (is_int($s)) {
            return max(0, $s);
        }
        $str = str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٬', ',', '،', ' ', 'تومان'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '', '', '', '', ''],
            trim((string) $s)
        );
        if ($str === '') {
            return null;
        }

        return ctype_digit($str) ? (int) $str : -1;
    }

    public static function parseFeatures(?string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];
        $out = [];
        foreach ($lines as $l) {
            $l = trim(preg_replace('/^[\-\*•\s]+/u', '', $l));
            if ($l !== '' && ! in_array($l, $out, true)) {
                $out[] = mb_substr($l, 0, 150);
            }
        }

        return array_slice($out, 0, 30);
    }

    /**
     * نرمال‌سازی امکانات قیمت‌گذاری‌شده پنل
     *
     * @return array<int, array{key:string, title:string, description:string, pricing_type:string, price_monthly:int, price_yearly:int, max_qty:int, unit_label:string}>
     */
    public static function parseAddons(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        $usedKeys = [];

        foreach ($raw as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $pricingType = ($row['pricing_type'] ?? 'toggle') === 'quantity' ? 'quantity' : 'toggle';
            $monthly = max(0, self::parseAmount($row['price_monthly'] ?? 0) ?? 0);
            $yearlyRaw = self::parseAmount($row['price_yearly'] ?? null);
            $yearly = ($yearlyRaw === null || $yearlyRaw < 0) ? ($monthly * 12) : $yearlyRaw;
            $maxQty = $pricingType === 'toggle'
                ? 1
                : max(1, min(1000, (int) ($row['max_qty'] ?? 50)));
            $unitLabel = trim((string) ($row['unit_label'] ?? ''));
            if ($unitLabel === '') {
                $unitLabel = $pricingType === 'quantity' ? 'عدد' : 'فعال‌سازی';
            }

            $rawKey = strtolower(trim((string) ($row['key'] ?? '')));
            $rawKey = preg_replace('/[^a-z0-9_-]+/', '-', $rawKey ?? '') ?: '';
            $rawKey = trim($rawKey, '-_');
            if ($rawKey === '') {
                $rawKey = 'addon-' . ($idx + 1);
            }
            $baseKey = mb_substr($rawKey, 0, 44);
            $key = $baseKey;
            $suffix = 2;
            while (in_array($key, $usedKeys, true)) {
                $key = $baseKey . '-' . $suffix;
                $suffix++;
            }
            $usedKeys[] = $key;

            $out[] = [
                'key' => $key,
                'title' => mb_substr($title, 0, 120),
                'description' => mb_substr(trim((string) ($row['description'] ?? '')), 0, 250),
                'pricing_type' => $pricingType,
                'price_monthly' => $monthly,
                'price_yearly' => $yearly,
                'max_qty' => $maxQty,
                'unit_label' => mb_substr($unitLabel, 0, 40),
            ];
        }

        return array_slice($out, 0, 30);
    }

    /**
     * محاسبه دقیق جمع مبلغ امکانات انتخابی خریدار در سرور
     *
     * @return array{items:array<int, array{key:string, title:string, unit_label:string, qty:int, unit_price:int, subtotal:int}>, total:int}
     */
    public static function resolveSelectedAddons(array $definedAddons, array $submittedInput, string $cycle): array
    {
        $items = [];
        $total = 0;

        foreach ($definedAddons as $addon) {
            $key = $addon['key'] ?? '';
            if ($key === '') {
                continue;
            }

            $qty = max(0, (int) ($submittedInput[$key] ?? 0));
            $maxQty = ($addon['pricing_type'] ?? 'toggle') === 'toggle' ? 1 : max(1, (int) ($addon['max_qty'] ?? 50));
            $qty = min($qty, $maxQty);
            if ($qty <= 0) {
                continue;
            }

            $unitPrice = $cycle === 'yearly'
                ? max(0, (int) ($addon['price_yearly'] ?? 0))
                : max(0, (int) ($addon['price_monthly'] ?? 0));
            $subtotal = $qty * $unitPrice;
            $total += $subtotal;

            $items[] = [
                'key' => $key,
                'title' => (string) ($addon['title'] ?? $key),
                'unit_label' => (string) ($addon['unit_label'] ?? 'عدد'),
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * @return array{base:int, discount:int, vat:int, total:int}
     */
    public static function calculateTotals(
        int $baseAmount,
        int $discountAmount,
        float $vatRate,
        string $taxMode = 'exclusive',
        string $taxBasis = 'after_discount'
    ): array {
        $base = max(0, $baseAmount);
        $discount = min($base, max(0, $discountAmount));
        $afterDiscount = max(0, $base - $discount);
        $taxable = $taxBasis === 'before_discount' ? $base : $afterDiscount;
        $rate = max(0.0, $vatRate);

        if ($taxMode === 'inclusive') {
            $vat = $rate > 0 ? (int) round(($taxable * $rate) / (100 + $rate)) : 0;
            $total = $afterDiscount;
        } else {
            $vat = $rate > 0 ? (int) round(($taxable * $rate) / 100) : 0;
            $total = $afterDiscount + $vat;
        }

        return [
            'base' => $base,
            'discount' => $discount,
            'vat' => $vat,
            'total' => $total,
        ];
    }

    /**
     * تنظیمات پیش‌فرض تخفیف چندماهه (۱ ماه = ۰٪، به ازای هر ماه بیشتر ۱٪ تا سقف مجاز)
     *
     * @return array{max_months:int, step_pct:int, max_discount_pct:int}
     */
    public static function defaultMonthDiscounts(): array
    {
        return [
            'max_months' => 12,
            'step_pct' => 1,
            'max_discount_pct' => 30,
        ];
    }

    /**
     * نرمال‌سازی تنظیمات تخفیف چندماهه از فرم ادمین
     *
     * @return array{max_months:int, step_pct:int, max_discount_pct:int}
     */
    public static function parseMonthDiscounts(mixed $raw): array
    {
        $defaults = self::defaultMonthDiscounts();
        if (! is_array($raw)) {
            return $defaults;
        }

        $toInt = static function (mixed $v, int $fallback = 0): int {
            if ($v === null || $v === '') {
                return $fallback;
            }
            $latin = str_replace(['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], range(0, 9), (string) $v);

            return is_numeric($latin) ? (int) $latin : $fallback;
        };

        return [
            'max_months' => max(1, min(36, $toInt($raw['max_months'] ?? 12, 12))),
            'step_pct' => max(0, min(50, $toInt($raw['step_pct'] ?? $defaults['step_pct'], $defaults['step_pct']))),
            'max_discount_pct' => max(0, min(90, $toInt($raw['max_discount_pct'] ?? $defaults['max_discount_pct'], $defaults['max_discount_pct']))),
        ];
    }

    /**
     * محاسبه تخفیف کل بر اساس تعداد ماه انتخابی:
     * برای ۱ ماه = ۰٪، و برای بیشتر از ۱ ماه = min(سقف، (تعداد ماه - ۱) × درصد هر ماه اضافه)
     */
    public static function discountForMonths(array $config, int $months): int
    {
        if ($months <= 1) {
            return 0;
        }

        $step = max(0, (int) ($config['step_pct'] ?? 0));
        $maxCap = max(0, min(90, (int) ($config['max_discount_pct'] ?? 0)));
        if ($step === 0 || $maxCap === 0) {
            return 0;
        }

        return min($maxCap, ($months - 1) * $step);
    }

    /**
     * تبدیل خودکار عنوان فارسی یا انگلیسی به کد سیستمی استاندارد [a-z][a-z0-9-]{1,39}
     */
    public static function slugFromTitle(?string $title): string
    {
        $str = mb_strtolower(trim((string) $title));
        $str = str_replace(['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], range(0, 9), $str);
        $words = [
            'پنل' => 'panel', 'پایه' => 'basic', 'اقتصادی' => 'eco', 'استاندارد' => 'standard',
            'حرفه‌ای' => 'pro', 'حرفه ای' => 'pro', 'تخصصی' => 'expert', 'ویژه' => 'vip',
            'سازمانی' => 'enterprise', 'تجاری' => 'business', 'طلایی' => 'gold', 'نقره‌ای' => 'silver',
            'نقره ای' => 'silver', 'برنزی' => 'bronze', 'رایگان' => 'free', 'آزمایشی' => 'trial',
            'املاک' => 'amlak', 'فروشگاه' => 'shop', 'فروشگاهی' => 'store', 'کلینیک' => 'clinic',
            'خودرو' => 'auto', 'سرویس' => 'service', 'شرکتی' => 'corp', 'شخصی' => 'personal',
        ];
        foreach ($words as $fa => $en) {
            $str = str_replace($fa, ' ' . $en . ' ', $str);
        }

        $chars = [
            'آ' => 'a', 'ا' => 'a', 'ب' => 'b', 'پ' => 'p', 'ت' => 't', 'ث' => 's',
            'ج' => 'j', 'چ' => 'ch', 'ح' => 'h', 'خ' => 'kh', 'د' => 'd', 'ذ' => 'z',
            'ر' => 'r', 'ز' => 'z', 'ژ' => 'zh', 'س' => 's', 'ش' => 'sh', 'ص' => 's',
            'ض' => 'z', 'ط' => 't', 'ظ' => 'z', 'ع' => 'a', 'غ' => 'gh', 'ف' => 'f',
            'ق' => 'gh', 'ک' => 'k', 'گ' => 'g', 'ل' => 'l', 'م' => 'm', 'ن' => 'n',
            'و' => 'v', 'ه' => 'h', 'ی' => 'y', 'ي' => 'y', 'ئ' => 'y', 'ة' => 'h',
        ];
        $str = strtr($str, $chars);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $str) ?? '';
        $slug = trim($slug, '-');
        $slug = preg_replace('/-+/', '-', $slug) ?? '';

        if ($slug === '' || ! preg_match('/^[a-z]/', $slug)) {
            $slug = 'panel' . ($slug !== '' ? '-' . $slug : '');
        }
        if (strlen($slug) < 2) {
            $slug .= '-1';
        }

        return substr($slug, 0, 39);
    }

    /**
     * تشخیص اینکه قابلیت انتخابی مربوط به «کاربر اضافی» است
     */
    public static function isExtraUsersAddon(array $addon): bool
    {
        $key = strtolower(trim((string) ($addon['key'] ?? '')));
        $title = mb_strtolower(trim((string) ($addon['title'] ?? '')));

        if ($key === 'extra-users' || str_starts_with($key, 'extra-users') || str_contains($key, 'extra-user')) {
            return true;
        }

        return $title !== '' && (str_contains($title, 'کاربر اضاف') || str_contains($title, 'کاربر اضافه'));
    }

    /**
     * استخراج تعداد «کاربر اضافی» خریداری‌شده از لیست امکانات سفارش
     */
    public static function extractExtraUsersQty(array $selectedAddons): int
    {
        $sum = 0;
        foreach ($selectedAddons as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (self::isExtraUsersAddon($item)) {
                $sum += max(0, (int) ($item['qty'] ?? 0));
            }
        }

        return $sum;
    }

    /**
     * محاسبه مجموع ظرفیت کاربران مجاز = سقف کاربران پایه + کاربر اضافی خریداری‌شده
     *
     * @return array{unlimited:bool, raw_base_users:int, base_users:?int, extra_users:int, total_users:?int, label:string, detail:string}
     */
    public static function capacityBreakdown(?Panel $panel, array $selectedAddons = []): array
    {
        if (! $panel) {
            return [
                'unlimited' => false,
                'raw_base_users' => 0,
                'base_users' => 0,
                'extra_users' => 0,
                'total_users' => 0,
                'label' => 'بدون اشتراک',
                'detail' => 'ابتدا یک پنل اشتراک انتخاب کنید',
            ];
        }

        if ($panel->users_unlimited) {
            return [
                'unlimited' => true,
                'raw_base_users' => 0,
                'base_users' => null,
                'extra_users' => 0,
                'total_users' => null,
                'label' => 'نامحدود',
                'detail' => 'دعوت نامحدود اعضای تیم',
            ];
        }

        $rawBase = max(0, (int) ($panel->max_users ?? 0));
        $baseUsers = max(1, $rawBase);
        $extraUsers = self::extractExtraUsersQty($selectedAddons);
        $totalUsers = $baseUsers + $extraUsers;

        $label = ($rawBase === 0 && $extraUsers === 0)
            ? 'تک‌کاربره'
            : ($totalUsers . ' کاربر');

        $detail = $extraUsers > 0
            ? ($baseUsers . ' کاربر پایه + ' . $extraUsers . ' کاربر اضافی')
            : 'سقف کاربران پایه پنل';

        return [
            'unlimited' => false,
            'raw_base_users' => $rawBase,
            'base_users' => $baseUsers,
            'extra_users' => $extraUsers,
            'total_users' => $totalUsers,
            'label' => $label,
            'detail' => $detail,
        ];
    }

    /**
     * تبدیل تاریخ میلادی (DateTime / Carbon / timestamp / رشته) به تاریخ شمسی بدون نیاز به پکیج خارجی
     */
    public static function toJalali(mixed $date, bool $withTime = false, bool $persianDigits = false): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        try {
            $tz = new \DateTimeZone('Asia/Tehran');
            if ($date instanceof \DateTimeInterface) {
                $dt = (new \DateTimeImmutable($date->format('c')))->setTimezone($tz);
            } elseif (is_int($date)) {
                $dt = (new \DateTimeImmutable('@' . $date))->setTimezone($tz);
            } else {
                $dt = (new \DateTimeImmutable((string) $date))->setTimezone($tz);
            }
        } catch (\Throwable) {
            return is_scalar($date) ? (string) $date : '—';
        }

        $gy = (int) $dt->format('Y');
        $gm = (int) $dt->format('n');
        $gd = (int) $dt->format('j');

        [$jy, $jm, $jd] = self::gregorianToJalali($gy, $gm, $gd);
        $formatted = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
        if ($withTime) {
            $formatted .= ' ' . $dt->format('H:i');
        }

        if ($persianDigits) {
            $formatted = str_replace(
                ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
                $formatted
            );
        }

        return $formatted;
    }

    /**
     * @return array{0:int, 1:int, 2:int}
     */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666
            + (365 * $gy)
            + intdiv($gy2 + 3, 4)
            - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400)
            + $gd
            + ($g_d_m[$gm - 1] ?? 0);

        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }
}
