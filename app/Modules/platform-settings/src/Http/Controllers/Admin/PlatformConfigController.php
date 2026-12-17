<?php

namespace Saas\PlatformConfig\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Saas\PlatformConfig\Enums\SettingType;
use Saas\PlatformConfig\Models\RegistrationFieldPolicy;
use Saas\PlatformConfig\Models\SettingAuditLog;
use Saas\PlatformConfig\Services\BillingCalculatorService;
use Saas\PlatformConfig\Services\SettingsService;

class PlatformConfigController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly BillingCalculatorService $billing,
    ) {
    }

    public function index(Request $request)
    {
        return $this->renderIndexView($request, null);
    }

    public function overview(Request $request)
    {
        return $this->renderIndexView($request, 'overview');
    }

    private function renderIndexView(Request $request, ?string $initialTab = null)
    {
        $groups = config('platform-config.groups', []);
        $values = [];

        foreach ($groups as $groupKey => $group) {
            foreach (($group['fields'] ?? []) as $key => $meta) {
                if (($meta['type'] ?? 'string') === 'password') {
                    $values[$groupKey][$key] = '';
                    continue;
                }

                $values[$groupKey][$key] = $this->settings->get(
                    (string) $groupKey,
                    (string) $key,
                    $meta['default'] ?? ''
                );
            }
        }

        try {
            app(\Saas\PlatformConfig\Services\RegistrationPolicyService::class)->ensureDefaultPolicies();
        } catch (\Throwable) {
        }

        $registrationFields = RegistrationFieldPolicy::query()
            ->orderBy('sort_order')
            ->get();

        $auditLogs = SettingAuditLog::query()
            ->where('scope', 'platform')
            ->latest('created_at')
            ->limit(100)
            ->get();

        $panelPurchase = [];
        $ppDefaults = [
            'require_complete_profile' => true,
            'require_mobile' => true,
            'require_national_code' => false,
            'require_purchase_otp' => true,
            'otp_channel' => 'auto',
            'otp_ttl_seconds' => 120,
            'otp_max_attempts' => 5,
            'require_terms_acceptance' => true,
            'allow_midcycle_addon_upgrade' => true,
            'purchase_terms_title' => 'شرایط و قوانین خرید و تمدید اشتراک پنل',
            'purchase_terms_text' => "۱. مسئولیت صحت مشخصات فردی ثبت‌شده (نام، نام خانوادگی و شماره تماس) بر عهده خریدار است.
۲. اشتراک و ظرفیت کاربران (پایه + کاربر اضافی) بلافاصله پس از تایید تراکنش بانکی فعال می‌شود.
۳. در صورت تمدید پیش از پایان دوره، مدت جدید به انتهای اعتبار فعلی اضافه خواهد شد.",
        ];
        foreach ($ppDefaults as $ppKey => $ppDef) {
            $panelPurchase[$ppKey] = $this->settings->get('panel_purchase', $ppKey, $ppDef);
        }

        $viewName = view()->exists('platform-config::admin.platform-config.index')
            ? 'platform-config::admin.platform-config.index'
            : 'platform-config::admin.index';

        return view($viewName, [
            'groups' => $groups,
            'values' => $values,
            'panelPurchase' => $panelPurchase,
            'registrationFields' => $registrationFields,
            'auditLogs' => $auditLogs,
            'initialTab' => $initialTab,
        ]);
    }

    public function exportMasked(Request $request)
    {
        $groups = config('platform-config.groups', []);
        $exported = [];

        foreach ($groups as $groupKey => $group) {
            foreach (($group['fields'] ?? []) as $key => $meta) {
                if (($meta['type'] ?? 'string') === 'password') {
                    $exported[$groupKey][$key] = '******';
                    continue;
                }

                $exported[$groupKey][$key] = $this->settings->get(
                    (string) $groupKey,
                    (string) $key,
                    $meta['default'] ?? ''
                );
            }
        }

        return response()->json([
            'exported_at' => now()->toIso8601String(),
            'settings' => $exported,
            'registration_fields' => RegistrationFieldPolicy::query()->orderBy('sort_order')->get(),
        ], 200, [
            'Content-Disposition' => 'attachment; filename="platform-config.json"',
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function updateSettings(Request $request, string $group)
    {
        return $this->updateGroup($request, $group);
    }

    public function updateGroup(Request $request, string $group)
    {
        $groups = config('platform-config.groups', []);
        if (!array_key_exists($group, $groups)) {
            abort(404, 'گروه تنظیمات مورد نظر یافت نشد.');
        }

        $groupConfig = $groups[$group];
        $fields = $groupConfig['fields'] ?? [];

        $rules = [
            'uploads' => ['nullable', 'array'],
        ];
        foreach ($fields as $key => $meta) {
            $rules["settings.{$key}"] = $meta['validation'] ?? 'nullable';
            $fType = (string) ($meta['type'] ?? 'string');
            if ($fType === 'image') {
                $rules["uploads.{$key}"] = ['nullable', 'image', 'max:4096'];
            } elseif ($fType === 'html_file') {
                $rules["uploads.{$key}"] = ['nullable', 'file', 'mimes:html,htm,txt', 'max:512'];
            }
        }

        $data = $request->validate($rules);
        $settingsInput = $data['settings'] ?? [];
        $reason = $request->input('reason');
        $uploadedBodyKey = null;

        if ($group === 'landing') {
            $htmlUpload = $request->file('uploads.body_html_upload');
            if ($htmlUpload && $htmlUpload->isValid() && class_exists(\App\Modules\Plugins\Services\LandingContentService::class)) {
                try {
                    /** @var \App\Modules\Plugins\Services\LandingContentService $landingSvc */
                    $landingSvc = app(\App\Modules\Plugins\Services\LandingContentService::class);
                    $uploadedBodyKey = $landingSvc->storeUploadedHtml($htmlUpload);
                    $settingsInput['body_file'] = $uploadedBodyKey;
                } catch (\InvalidArgumentException $e) {
                    return redirect()
                        ->to(route('admin.platform-config.index') . '#group-landing')
                        ->withErrors(['uploads.body_html_upload' => $e->getMessage()])
                        ->withInput();
                }
            }
            if (array_key_exists('body_file', $settingsInput) && class_exists(\App\Modules\Plugins\Services\LandingContentService::class)) {
                $settingsInput['body_file'] = app(\App\Modules\Plugins\Services\LandingContentService::class)
                    ->normalizeBodyKey((string) $settingsInput['body_file']);
            }
        }

        DB::transaction(function () use ($request, $group, $fields, $settingsInput, $reason, $uploadedBodyKey) {
            foreach ($fields as $key => $meta) {
                $uploadedFile = $request->file("uploads.{$key}");
                $hasKey = array_key_exists($key, $settingsInput);
                if (!$hasKey && !($uploadedFile && $uploadedFile->isValid())) {
                    continue;
                }

                $val = $hasKey ? $settingsInput[$key] : '';

                if (($meta['type'] ?? 'string') === 'image' && $uploadedFile && $uploadedFile->isValid()) {
                    $destDir = public_path('uploads/platform-config');
                    if (!is_dir($destDir)) {
                        @mkdir($destDir, 0755, true);
                    }
                    $ext = strtolower($uploadedFile->getClientOriginalExtension() ?: 'png');
                    $safeExt = preg_replace('/[^a-z0-9]/', '', $ext) ?: 'png';
                    $filename = $group . '_' . $key . '_' . date('YmdHis') . '_' . \Illuminate\Support\Str::random(6) . '.' . $safeExt;
                    $uploadedFile->move($destDir, $filename);
                    $val = '/uploads/platform-config/' . $filename;
                }

                if (($meta['type'] ?? 'string') === 'color') {
                    $rawHex = trim((string) $val);
                    if (preg_match('/^#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $rawHex, $hm)) {
                        $hex = $hm[1];
                        if (strlen($hex) === 3) {
                            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
                        }
                        $val = '#' . strtolower($hex);
                    } else {
                        $val = (string) ($meta['default'] ?? '#3157c8');
                    }
                }

                if (($meta['type'] ?? 'string') === 'html_file') {
                    if ($uploadedBodyKey === null) {
                        continue;
                    }
                    $val = $uploadedBodyKey;
                }

                if (($meta['type'] ?? 'string') === 'password' && blank($val)) {
                    continue;
                }

                $type = $this->mapType($meta['type'] ?? 'string');
                $oldVal = $this->settings->get($group, $key);

                $this->settings->set($group, $key, $val, $type);

                $isSecret = in_array($meta['type'] ?? 'string', ['password', 'secret'], true) || !empty($meta['encrypted']);
                $newVal = $isSecret ? '********' : $val;
                $oldAudit = $isSecret ? '********' : $oldVal;
                if ($oldVal != $val) {
                    $this->writeAuditLog($group, $key, $oldAudit, $newVal, $reason);
                }
            }

            if ($group === 'registration' && $request->has('fields')) {
                foreach ($request->input('fields', []) as $fieldKey => $attrs) {
                    RegistrationFieldPolicy::where('field_key', $fieldKey)->update([
                        'state' => $attrs['state'] ?? 'optional',
                        'sort_order' => (int) ($attrs['sort_order'] ?? 0),
                    ]);
                }
            }
        });

        if ($request->ajax()) {
            $this->flushSazehRuntimeCaches();
            return response()->json([
                'ok' => true,
                'message' => 'تنظیمات با موفقیت ذخیره شد.',
            ]);
        }

        if ($group === 'general') {
            $panelColorMap = [
                'owner_primary_color' => 'sazeh.panels.platform.color',
                'owner_sidebar_color' => 'sazeh.panels.platform.sidebar',
                'buyer_primary_color' => 'sazeh.panels.workspace.color',
                'buyer_sidebar_color' => 'sazeh.panels.workspace.sidebar',
                'user_primary_color' => 'sazeh.panels.user.color',
                'user_sidebar_color' => 'sazeh.panels.user.sidebar',
            ];
            foreach ($panelColorMap as $ck => $cfgKey) {
                $cv = $this->settings->get('general', $ck, null);
                if (is_string($cv) && $cv !== '') {
                    config([$cfgKey => $cv]);
                }
            }
            $savedFont = strtolower(trim((string) $this->settings->get('general', 'ui_font_family', 'vazirmatn'), " \t\n\r\0\x0B\"\x27"));
            if (!in_array($savedFont, ['vazirmatn', 'sahel', 'shabnam'], true)) {
                $savedFont = 'vazirmatn';
            }
            config(['sazeh.ui_font' => $savedFont]);
            $fsDefs = [
                'h1' => 19.0, 'h2' => 16.0, 'h3' => 14.5,
                'menu' => 13.5, 'submenu' => 13.0, 'input' => 14.0,
                'body' => 14.0, 'label' => 13.0, 'btn' => 13.5, 'sm' => 12.5,
            ];
            $fsOut = [];
            foreach ($fsDefs as $fk => $fDef) {
                $rv = $this->settings->get('general', 'fs_' . $fk, null);
                $nv = is_numeric($rv) ? (float) $rv : $fDef;
                $fsOut[$fk] = round(max(10.5, min(28.0, $nv)), 1);
            }
            config(['sazeh.ui_font_sizes' => $fsOut]);
        }

        if ($group === 'security') {
            $savedMin = $this->settings->get('security', 'password_min', null);
            if (is_numeric($savedMin) && (int) $savedMin >= 4) {
                $newMin = max(4, min(64, (int) $savedMin));
                $this->settings->set('security', 'password_min_length', $newMin, $this->mapType('integer'));
                config([
                    'sazeh.security.password_min' => $newMin,
                    'sazeh.password_min' => $newMin,
                    'auth.password_min' => $newMin,
                ]);
            }
        }

        $this->flushSazehRuntimeCaches();

        return redirect()
            ->to(route('admin.platform-config.index') . '#group-' . $group)
            ->with('status', 'تنظیمات با موفقیت ذخیره شد.');
    }

    public function updateRegistrationPolicy(Request $request)
    {
        return $this->updateRegistrationFields($request);
    }

    public function updateRegistrationFields(Request $request)
    {
        $validated = $request->validate([
            'fields' => ['required', 'array'],
            'fields.*.state' => ['required', 'in:required,optional,hidden'],
            'fields.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'password_min' => ['nullable', 'integer', 'min:4', 'max:64'],
        ]);

        $reason = $request->input('reason', 'به‌روزرسانی سیاست‌های ثبت‌نام');

        DB::transaction(function () use ($validated, $reason) {
            foreach ($validated['fields'] as $fieldKey => $attrs) {
                $policy = RegistrationFieldPolicy::where('field_key', $fieldKey)->first();
                if (!$policy) {
                    continue;
                }

                $oldState = $policy->state instanceof \BackedEnum ? $policy->state->value : (string) $policy->state;
                $newState = (string) $attrs['state'];
                $newOrder = (int) ($attrs['sort_order'] ?? $policy->sort_order ?? 0);

                $policy->update([
                    'state' => $newState,
                    'sort_order' => $newOrder,
                ]);

                if ($oldState !== $newState) {
                    $this->writeAuditLog('registration', "{$fieldKey}.state", $oldState, $newState, $reason);
                }
            }

            if (isset($validated['password_min']) && is_numeric($validated['password_min'])) {
                $newMin = max(4, min(64, (int) $validated['password_min']));
                $oldMin = $this->settings->get('security', 'password_min', 10);
                $this->settings->set('security', 'password_min', $newMin, $this->mapType('integer'));
                $this->settings->set('security', 'password_min_length', $newMin, $this->mapType('integer'));
                config([
                    'sazeh.security.password_min' => $newMin,
                    'sazeh.password_min' => $newMin,
                    'auth.password_min' => $newMin,
                ]);
                if ((int) $oldMin !== $newMin) {
                    $this->writeAuditLog('security', 'password_min', $oldMin, $newMin, $reason);
                }
            }
        });

        $this->flushSazehRuntimeCaches();

        return redirect()
            ->to(route('admin.platform-config.index') . '#policy')
            ->with('status', 'سیاست‌های ثبت‌نام و حداقل طول رمز عبور با موفقیت ذخیره شد.');
    }

    public function previewBilling(Request $request)
    {
        return response()->json([
            'ok' => true,
            'service' => get_class($this->billing),
        ]);
    }

    public function updateGateways(Request $request)
    {
        if (!Schema::hasTable('payment_gateways')) {
            return redirect()
                ->back()
                ->withErrors(['gateways' => 'جدول payment_gateways یافت نشد. لطفاً دستور php artisan migrate را اجرا کنید.']);
        }

        $validated = $request->validate([
            'default_driver' => ['nullable', 'string', 'max:40'],
            'gateways' => ['required', 'array'],
            'gateways.*.merchant_id' => ['nullable', 'string', 'max:255'],
            'gateways.*.terminal_id' => ['nullable', 'string', 'max:255'],
            'gateways.*.username' => ['nullable', 'string', 'max:255'],
            'gateways.*.api_key' => ['nullable', 'string', 'max:1000'],
            'gateways.*.is_sandbox' => ['nullable', 'boolean'],
            'gateways.*.is_active' => ['nullable', 'boolean'],
        ]);

        $reason = $request->input('reason', 'به‌روزرسانی کدهای درگاه‌های پرداخت');

        DB::transaction(function () use ($validated, $reason) {
            $rows = DB::table('payment_gateways')->get()->keyBy('driver');
            if ($rows->isEmpty()) {
                return;
            }

            $requestedDefault = (string) ($validated['default_driver'] ?? '');
            $currentDefault = (string) ($rows->firstWhere('is_default', 1)?->driver ?? $rows->keys()->first());
            $defaultDriver = $rows->has($requestedDefault) ? $requestedDefault : $currentDefault;
            $now = now();

            foreach ($rows as $driver => $row) {
                $input = $validated['gateways'][$driver] ?? [];
                $isDefault = ($driver === $defaultDriver);
                $isActive = $isDefault ? true : filter_var($input['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $isSandbox = $driver === 'sandbox'
                    ? true
                    : filter_var($input['is_sandbox'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $merchantId = trim((string) ($input['merchant_id'] ?? $row->merchant_id ?? ''));
                $terminalId = $row->supports_terminal
                    ? trim((string) ($input['terminal_id'] ?? $row->terminal_id ?? ''))
                    : $row->terminal_id;
                $username = $row->supports_username
                    ? trim((string) ($input['username'] ?? $row->username ?? ''))
                    : $row->username;

                $apiKeyRaw = trim((string) ($input['api_key'] ?? ''));
                $apiKeyEncrypted = $row->api_key;
                $apiKeyChanged = false;
                if ($row->supports_api_key && $apiKeyRaw !== '') {
                    $apiKeyEncrypted = Crypt::encryptString($apiKeyRaw);
                    $apiKeyChanged = true;
                }

                DB::table('payment_gateways')
                    ->where('id', $row->id)
                    ->update([
                        'merchant_id' => $merchantId !== '' ? $merchantId : null,
                        'terminal_id' => ($terminalId !== null && $terminalId !== '') ? $terminalId : null,
                        'username' => ($username !== null && $username !== '') ? $username : null,
                        'api_key' => $apiKeyEncrypted,
                        'is_sandbox' => $isSandbox ? 1 : 0,
                        'is_active' => $isActive ? 1 : 0,
                        'is_default' => $isDefault ? 1 : 0,
                        'updated_at' => $now,
                    ]);

                if ((string) ($row->merchant_id ?? '') !== $merchantId) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.merchant_id", $row->merchant_id, $merchantId, $reason);
                }
                if ($row->supports_terminal && (string) ($row->terminal_id ?? '') !== (string) ($terminalId ?? '')) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.terminal_id", $row->terminal_id, $terminalId, $reason);
                }
                if ($row->supports_username && (string) ($row->username ?? '') !== (string) ($username ?? '')) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.username", $row->username, $username, $reason);
                }
                if ($apiKeyChanged) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.api_key", '********', '********', $reason);
                }
                if ((bool) $row->is_sandbox !== $isSandbox) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.is_sandbox", (int) $row->is_sandbox, (int) $isSandbox, $reason);
                }
                if ((bool) $row->is_active !== $isActive) {
                    $this->writeAuditLog('finance', "gateway.{$driver}.is_active", (int) $row->is_active, (int) $isActive, $reason);
                }
                if ((bool) $row->is_default !== $isDefault && $isDefault) {
                    $this->writeAuditLog('finance', 'gateway.default_driver', $currentDefault, $defaultDriver, $reason);
                }
            }
        });

        $groups = config('platform-config.groups', []);
        $targetGroup = array_key_exists('finance', $groups) ? 'finance' : 'billing';

        return redirect()
            ->to(route('admin.platform-config.index') . '#group-' . $targetGroup)
            ->with('status', 'کدها و وضعیت درگاه‌های پرداخت با موفقیت ذخیره شد.');
    }

    public function updatePanelPurchase(Request $request)
    {
        $validated = $request->validate([
            'panel_purchase' => ['required', 'array'],
            'panel_purchase.require_complete_profile' => ['nullable', 'boolean'],
            'panel_purchase.require_mobile' => ['nullable', 'boolean'],
            'panel_purchase.require_national_code' => ['nullable', 'boolean'],
            'panel_purchase.require_purchase_otp' => ['nullable', 'boolean'],
            'panel_purchase.otp_channel' => ['nullable', 'in:auto,sms,email'],
            'panel_purchase.otp_ttl_seconds' => ['nullable', 'integer', 'min:30', 'max:600'],
            'panel_purchase.otp_max_attempts' => ['nullable', 'integer', 'min:1', 'max:10'],
            'panel_purchase.require_terms_acceptance' => ['nullable', 'boolean'],
            'panel_purchase.allow_midcycle_addon_upgrade' => ['nullable', 'boolean'],
            'panel_purchase.purchase_terms_title' => ['nullable', 'string', 'max:255'],
            'panel_purchase.purchase_terms_text' => ['nullable', 'string', 'max:5000'],
        ]);

        $input = $validated['panel_purchase'] ?? [];
        $reason = $request->input('reason', 'به‌روزرسانی شرایط خرید پنل');

        $schema = [
            'require_complete_profile' => ['type' => 'boolean', 'val' => filter_var($input['require_complete_profile'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'require_mobile' => ['type' => 'boolean', 'val' => filter_var($input['require_mobile'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'require_national_code' => ['type' => 'boolean', 'val' => filter_var($input['require_national_code'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'require_purchase_otp' => ['type' => 'boolean', 'val' => filter_var($input['require_purchase_otp'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'otp_channel' => ['type' => 'string', 'val' => (string) ($input['otp_channel'] ?? 'auto')],
            'otp_ttl_seconds' => ['type' => 'integer', 'val' => max(30, min(600, (int) ($input['otp_ttl_seconds'] ?? 120)))],
            'otp_max_attempts' => ['type' => 'integer', 'val' => max(1, min(10, (int) ($input['otp_max_attempts'] ?? 5)))],
            'require_terms_acceptance' => ['type' => 'boolean', 'val' => filter_var($input['require_terms_acceptance'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'allow_midcycle_addon_upgrade' => ['type' => 'boolean', 'val' => filter_var($input['allow_midcycle_addon_upgrade'] ?? false, FILTER_VALIDATE_BOOLEAN)],
            'purchase_terms_title' => ['type' => 'string', 'val' => trim((string) ($input['purchase_terms_title'] ?? 'شرایط و قوانین خرید و تمدید اشتراک پنل'))],
            'purchase_terms_text' => ['type' => 'string', 'val' => trim((string) ($input['purchase_terms_text'] ?? ''))],
        ];

        DB::transaction(function () use ($schema, $reason) {
            foreach ($schema as $key => $cfg) {
                $oldVal = $this->settings->get('panel_purchase', $key, null);
                $type = $this->mapType($cfg['type']);
                $this->settings->set('panel_purchase', $key, $cfg['val'], $type);
                if ($oldVal != $cfg['val']) {
                    $this->writeAuditLog('panel_purchase', $key, $oldVal, $cfg['val'], $reason);
                }
            }
        });

        return redirect()
            ->to(route('admin.platform-config.index') . '#panel-purchase')
            ->with('status', 'شرایط خرید پنل با موفقیت ذخیره شد.');
    }

    public function testGateway(Request $request)
    {
        $driver = strtolower(trim((string) $request->input('driver', '')));
        if ($driver === '' || !Schema::hasTable('payment_gateways')) {
            return response()->json(['ok' => false, 'message' => 'درگاه یا جدول درگاه‌ها یافت نشد.'], 422);
        }

        $row = DB::table('payment_gateways')->where('driver', $driver)->first();
        if (!$row) {
            return response()->json(['ok' => false, 'message' => 'رکورد درگاه در دیتابیس وجود ندارد.'], 404);
        }

        if ($driver === 'sandbox') {
            return response()->json([
                'ok' => true,
                'message' => 'شبیه‌ساز تست داخلی (Sandbox) همیشه آماده تست پرداخت و تایید بدون کسر وجه است.',
            ]);
        }

        $merchant = trim((string) ($row->merchant_id ?? ''));
        $terminal = trim((string) ($row->terminal_id ?? ''));
        $username = trim((string) ($row->username ?? ''));
        $hasApiKey = !empty($row->api_key);

        if ($merchant === '' && !$hasApiKey && $terminal === '') {
            return response()->json([
                'ok' => false,
                'message' => 'کدهای اتصال درگاه هنوز وارد و ذخیره نشده‌اند. ابتدا کدها را ذخیره کنید.',
            ]);
        }

        if ($row->supports_terminal && $terminal === '') {
            return response()->json(['ok' => false, 'message' => 'شماره پایانه (Terminal ID) برای این درگاه وارد نشده است.']);
        }
        if ($row->supports_username && $username === '') {
            return response()->json(['ok' => false, 'message' => 'نام کاربری (Username) برای این درگاه وارد نشده است.']);
        }
        if ($row->supports_api_key && !$hasApiKey) {
            return response()->json(['ok' => false, 'message' => 'کلید امنیتی / رمز (API Key) برای این درگاه وارد نشده است.']);
        }

        if ($driver === 'behpardakht' && !class_exists(\SoapClient::class)) {
            return response()->json(['ok' => false, 'message' => 'افزونه PHP SOAP روی سرور فعال نیست؛ برای به‌پرداخت ملت SOAP لازم است.']);
        }

        return response()->json([
            'ok' => true,
            'message' => "پیکربندی درگاه «{$row->title}» کامل و معتبر است (حالت: " . ($row->is_sandbox ? 'تست Sandbox' : 'عملیاتی') . ').',
        ]);
    }

    public function resetGroup(Request $request, string $group)
    {
        $groups = config('platform-config.groups', []);
        if (!array_key_exists($group, $groups)) {
            abort(404, 'گروه تنظیمات مورد نظر یافت نشد.');
        }

        $groupConfig = $groups[$group];
        $fields = $groupConfig['fields'] ?? [];

        DB::transaction(function () use ($group, $fields) {
            foreach ($fields as $key => $meta) {
                $default = $meta['default'] ?? null;
                $type = $this->mapType($meta['type'] ?? 'string');
                $oldVal = $this->settings->get($group, $key);

                $this->settings->set($group, $key, $default, $type);
                $isSecret = in_array($meta['type'] ?? 'string', ['password', 'secret'], true) || !empty($meta['encrypted']);
                $this->writeAuditLog(
                    $group,
                    $key,
                    $isSecret ? '********' : $oldVal,
                    $isSecret ? '********' : $default,
                    'بازنشانی به پیش‌فرض'
                );
            }
        });

        $this->flushSazehRuntimeCaches();

        if ($request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => 'تنظیمات گروه به حالت پیش‌فرض بازگشت.',
            ]);
        }

        return redirect()
            ->route('admin.platform-config.index')
            ->with('status', 'تنظیمات گروه به حالت پیش‌فرض بازگشت.');
    }

    private function mapType(string $type): SettingType
    {
        $candidates = match ($type) {
            'toggle', 'boolean', 'bool' => ['boolean', 'bool'],
            'integer', 'int' => ['integer', 'int', 'number', 'decimal'],
            'number', 'float', 'decimal' => ['decimal', 'float', 'number', 'integer'],
            'json', 'array' => ['json', 'array', 'string'],
            'password', 'secret' => ['secret', 'encrypted', 'password', 'string'],
            default => ['string', 'text'],
        };

        foreach ($candidates as $caseValue) {
            $enum = SettingType::tryFrom($caseValue);
            if ($enum !== null) {
                return $enum;
            }
        }

        return SettingType::cases()[0];
    }

    private function writeAuditLog(string $group, string $key, mixed $old, mixed $new, ?string $reason = null): void
    {
        $oldStr = is_scalar($old) || $old === null ? (string) ($old ?? 'null') : json_encode($old, JSON_UNESCAPED_UNICODE);
        $newStr = is_scalar($new) || $new === null ? (string) ($new ?? 'null') : json_encode($new, JSON_UNESCAPED_UNICODE);

        SettingAuditLog::create([
            'actor_id' => auth()->id(),
            'actor_role' => 'admin',
            'ip_address' => request()->ip(),
            'scope' => 'platform',
            'group_name' => $group,
            'setting_key' => $key,
            'old_value_masked' => mb_substr((string) $oldStr, 0, 250),
            'new_value_masked' => mb_substr((string) $newStr, 0, 250),
            'reason' => $reason !== null ? mb_substr((string) $reason, 0, 490) : null,
        ]);
    }

    private function flushSazehRuntimeCaches(): void
    {
        $keys = [
            'sazeh:boot:auth_config_v1',
            'sazeh:boot:public_registration_v1',
            'sazeh:boot:referral_policy_v1',
            'sazeh:boot:pilot_menus_synced_v1',
            'sazeh:ui_theme_rows:v1',
            'sazeh:landing_config_v1',
            'sazeh:dash_wallet_enabled:v1',
            'sazeh:dash_pending_payouts:v1',
            'sazeh:dash_menu_flags_v1_platform',
            'sazeh:dash_menu_flags_v1_workspace',
            'sazeh:dash_menu_flags_v1_user',
            'sazeh:dash_menu_flags_v1_platform_routes',
            'sazeh:dash_menu_flags_v1_workspace_routes',
            'sazeh:dash_menu_flags_v1_user_routes',
        ];
        foreach ($keys as $cacheKey) {
            try {
                Cache::forget($cacheKey);
            } catch (\Throwable) {
            }
        }
    }
}
