<?php

namespace App\Modules\Panels;

use App\Modules\Panels\Models\PanelRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PanelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('panels.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $toLatin = static fn (mixed $v): string => strtr((string) $v, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $priceMonthly = max(0, PanelRules::parseAmount($this->input('price_monthly')) ?? 0);
        $monthDiscounts = PanelRules::parseMonthDiscounts($this->input('month_discounts', []));
        $disc12 = PanelRules::discountForMonths($monthDiscounts, 12);
        $rawYearly = $this->input('price_yearly');
        $parsedYearly = PanelRules::parseAmount($rawYearly);
        if ($parsedYearly === null || $parsedYearly <= 0) {
            $parsedYearly = (int) round($priceMonthly * 12 * (100 - $disc12) / 100);
        }

        $rawCode = strtolower(trim((string) $this->input('code')));
        if ($rawCode === '') {
            $rawCode = PanelRules::slugFromTitle((string) $this->input('title'));
        }

        $sortRaw = (int) $toLatin($this->input('sort', 0));
        $maxUsersRaw = (int) $toLatin($this->input('max_users', 0));

        $storageUnlimited = $this->boolean('storage_unlimited');
        $rawStorage = str_replace([',', '٬', '،', ' '], '', trim($toLatin($this->input('storage_mb', ''))));
        if ($storageUnlimited) {
            $storageMb = 0;
        } elseif ($rawStorage === '') {
            $storageMb = null;
        } elseif (ctype_digit($rawStorage)) {
            $storageMb = max(0, (int) $rawStorage);
        } else {
            $storageMb = $rawStorage;
        }

        $this->merge([
            'code' => $rawCode,
            'price_monthly' => $priceMonthly,
            'price_yearly' => max(0, $parsedYearly),
            'max_users' => max(0, $maxUsersRaw),
            'storage_unlimited' => $storageUnlimited,
            'storage_mb' => $storageMb,
            'sort' => max(0, $sortRaw),
            'users_unlimited' => $this->boolean('users_unlimited'),
            'is_active' => $this->boolean('is_active'),
            'features' => PanelRules::parseFeatures($this->input('features_text')),
            'addon_features' => PanelRules::parseAddons($this->input('addons', [])),
            'month_discounts' => $monthDiscounts,
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('panel');

        return [
            'title' => ['required', 'string', 'max:100'],
            'code' => ['required', 'regex:/^[a-z][a-z0-9-]{1,39}$/', Rule::unique('panel_definitions', 'code')->ignore($id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_monthly' => ['integer', 'min:0', 'max:100000000000'],
            'price_yearly' => ['integer', 'min:0', 'max:1000000000000'],
            'users_unlimited' => ['boolean'],
            'max_users' => ['integer', 'min:0', 'max:100000'],
            'storage_unlimited' => ['boolean'],
            'storage_mb' => ['nullable', 'integer', 'min:0', 'max:10485760'],
            'features' => ['array', 'max:30'],
            'features.*' => ['string', 'max:150'],
            'addon_features' => ['array', 'max:30'],
            'addon_features.*.key' => ['required', 'string', 'max:50'],
            'addon_features.*.title' => ['required', 'string', 'max:120'],
            'addon_features.*.description' => ['nullable', 'string', 'max:250'],
            'addon_features.*.pricing_type' => ['required', 'in:toggle,quantity'],
            'addon_features.*.price_monthly' => ['required', 'integer', 'min:0', 'max:100000000000'],
            'addon_features.*.price_yearly' => ['required', 'integer', 'min:0', 'max:1000000000000'],
            'addon_features.*.max_qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'addon_features.*.unit_label' => ['nullable', 'string', 'max:40'],
            'month_discounts' => ['array'],
            'month_discounts.max_months' => ['required', 'integer', 'min:1', 'max:36'],
            'month_discounts.step_pct' => ['required', 'integer', 'min:0', 'max:50'],
            'month_discounts.max_discount_pct' => ['required', 'integer', 'min:0', 'max:90'],
            'is_active' => ['boolean'],
            'sort' => ['integer', 'min:0', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'عنوان',
            'code' => 'کد',
            'description' => 'توضیحات',
            'price_monthly' => 'قیمت دوره ۱ ماهه',
            'price_yearly' => 'قیمت دوره ۱۲ ماهه',
            'max_users' => 'سقف کاربران',
            'storage_mb' => 'سهمیه فضای ذخیره‌سازی پایه',
            'sort' => 'ترتیب نمایش',
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'کد باید با حرف لاتین کوچک شروع شود و فقط حروف کوچک، عدد و خط تیره داشته باشد (مثل pro یا basic-1).',
            'code.unique' => 'این کد برای پنل دیگری استفاده شده است.',
            'price_monthly.min' => 'قیمت دوره ۱ ماهه نمی‌تواند منفی باشد.',
            'price_yearly.min' => 'قیمت دوره ۱۲ ماهه معتبر نیست.',
            'storage_mb.integer' => 'سهمیه فضای ذخیره‌سازی پایه باید یک عدد صحیح (بر حسب مگابایت) باشد.',
            'storage_mb.min' => 'سهمیه فضای ذخیره‌سازی پایه نمی‌تواند منفی باشد.',
            'sort.min' => 'ترتیب نمایش نمی‌تواند منفی باشد.',
        ];
    }
}
