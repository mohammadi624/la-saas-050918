<?php

namespace App\Modules\PublicCustomer\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Sazeh\Core\Actions\CreateWorkspace;
use Sazeh\Core\Actions\ResolveIdentity;
use Sazeh\Core\Audit\AuditLogger;
use Sazeh\Core\Contracts\PlatformSettingsContract;
use Sazeh\Core\Contracts\WalletReferralContract;
use Sazeh\Core\Exceptions\SazehException;
use Sazeh\Core\Services\WalletReferralService;
use Sazeh\Core\Support\OperatingModeResolver;
use Sazeh\Core\Tenancy\CurrentContext;

final class PublicCustomerService
{
    /** @var array<int, array<string, mixed>> */
    private static array $pluginMenuItems = [];

    /** @var array<int, array<string, mixed>> */
    private static array $pluginWidgets = [];

    public function __construct(
        private readonly PlatformSettingsContract $settings,
    ) {
    }

    public static function registerMenuItem(array $item): void
    {
        self::$pluginMenuItems[] = $item;
    }

    public static function registerWidget(array $widget): void
    {
        self::$pluginWidgets[] = $widget;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerMenuItems(): array
    {
        $configItems = config('sazeh.customer_portal_menu', []);
        $items = array_merge(
            is_array($configItems) ? $configItems : [],
            self::$pluginMenuItems
        );

        usort($items, static fn (array $a, array $b): int => ((int) ($a['sort'] ?? 50)) <=> ((int) ($b['sort'] ?? 50)));

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCustomerWidgets(): array
    {
        $configWidgets = config('sazeh.customer_portal_widgets', []);
        $widgets = array_merge(
            is_array($configWidgets) ? $configWidgets : [],
            self::$pluginWidgets
        );

        usort($widgets, static fn (array $a, array $b): int => ((int) ($a['sort'] ?? 50)) <=> ((int) ($b['sort'] ?? 50)));

        return $widgets;
    }

    public function operatingMode(): string
    {
        if (class_exists(OperatingModeResolver::class) && app()->bound(OperatingModeResolver::class)) {
            return app(OperatingModeResolver::class)->mode();
        }

        $raw = (string) $this->settings->get('operating_mode', 'tenancy_mode', 'saas_multi_tenant');

        return in_array($raw, ['single_owner', 'single_team', 'saas_multi_tenant', 'marketplace'], true)
            ? $raw
            : 'saas_multi_tenant';
    }

    public function isMultiTenant(): bool
    {
        if (class_exists(OperatingModeResolver::class) && app()->bound(OperatingModeResolver::class)) {
            return app(OperatingModeResolver::class)->isMultiTenant();
        }

        return in_array($this->operatingMode(), ['saas_multi_tenant', 'marketplace'], true);
    }

    public function isPanelsEnabled(): bool
    {
        if (class_exists(OperatingModeResolver::class) && app()->bound(OperatingModeResolver::class)) {
            return app(OperatingModeResolver::class)->isPanelsEnabled();
        }

        if (in_array($this->operatingMode(), ['single_owner', 'single_team'], true)) {
            return false;
        }

        return filter_var(
            $this->settings->get('operating_mode', 'panels_enabled', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function isPublicCustomerEnabled(): bool
    {
        if (class_exists(OperatingModeResolver::class) && app()->bound(OperatingModeResolver::class)) {
            return app(OperatingModeResolver::class)->allowsPublicCustomers();
        }

        return filter_var(
            $this->settings->get('operating_mode', 'allow_public_customers', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function defaultRegistrationAccountType(): string
    {
        $val = strtolower(trim((string) $this->settings->get('operating_mode', 'default_registration_account_type', 'ask_user')));

        return in_array($val, ['ask_user', 'public_customer', 'workspace_owner'], true)
            ? $val
            : 'ask_user';
    }

    public function shouldShowRegistrationTypeChoice(): bool
    {
        return $this->isPublicCustomerEnabled()
            && $this->isPanelsEnabled()
            && $this->isMultiTenant()
            && $this->defaultRegistrationAccountType() === 'ask_user';
    }

    public function resolveRegistrationAccountType(?string $requestedType = null): string
    {
        if (!$this->isPublicCustomerEnabled()) {
            return 'workspace_owner';
        }

        if (!$this->isPanelsEnabled() || !$this->isMultiTenant()) {
            return 'public_customer';
        }

        $req = strtolower(trim((string) $requestedType));
        if (in_array($req, ['customer', 'public', 'public_customer'], true)) {
            return 'public_customer';
        }
        if (in_array($req, ['workspace', 'workspace_owner', 'panel', 'seller'], true)) {
            return 'workspace_owner';
        }

        $policyDefault = $this->defaultRegistrationAccountType();
        if ($policyDefault === 'public_customer') {
            return 'public_customer';
        }
        if ($policyDefault === 'workspace_owner') {
            return 'workspace_owner';
        }

        if ($this->operatingMode() === 'marketplace') {
            return 'public_customer';
        }

        return config('sazeh.registration.on_register') === 'own_workspace'
            ? 'workspace_owner'
            : 'public_customer';
    }

    public function hasSaaSPanelContext(Authenticatable $user): bool
    {
        try {
            if (class_exists(CurrentContext::class) && app()->bound(CurrentContext::class)) {
                $ctx = app(CurrentContext::class);
                if ($ctx->available($user)->where('ok', true)->isNotEmpty()) {
                    return true;
                }
            }
        } catch (\Throwable) {
        }

        $userId = (int) $user->getAuthIdentifier();
        if ($userId <= 0) {
            return false;
        }

        if (!empty($user->platform_role_id)) {
            return true;
        }

        if (Schema::hasTable('core_memberships')) {
            return DB::table('core_memberships')
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->exists();
        }

        return false;
    }

    public function canLoginAsPublicCustomer(Authenticatable $user): bool
    {
        if (!$this->isPublicCustomerEnabled()) {
            return false;
        }

        if (method_exists($user, 'isActiveIdentity') && !$user->isActiveIdentity()) {
            return false;
        }

        if (isset($user->status) && strtolower((string) $user->status) !== 'active') {
            return false;
        }

        $userId = (int) $user->getAuthIdentifier();
        if ($userId <= 0) {
            return false;
        }

        if (Schema::hasTable('core_public_accounts')) {
            $acc = DB::table('core_public_accounts')->where('user_id', $userId)->first();
            if ($acc && ($acc->actor_type ?? '') === 'customer') {
                return true;
            }
        }

        $hasPlatformRole = !empty($user->platform_role_id);
        $hasAnyMembership = Schema::hasTable('core_memberships')
            && DB::table('core_memberships')->where('user_id', $userId)->exists();

        return !$hasPlatformRole && !$hasAnyMembership;
    }

    public function ensureCustomerAccount(int $userId, bool $markOtpVerified = false): ?object
    {
        if ($userId <= 0 || !Schema::hasTable('core_public_accounts')) {
            return null;
        }

        $walletService = $this->walletService();
        $account = $walletService?->ensureAccountForUser($userId);

        $account ??= DB::table('core_public_accounts')->where('user_id', $userId)->first();
        if (!$account) {
            return null;
        }

        $updates = [];
        if (($account->actor_type ?? 'user') !== 'customer') {
            $updates['actor_type'] = 'customer';
        }
        if ($markOtpVerified && empty($account->otp_verified)) {
            $updates['otp_verified'] = 1;
            $updates['otp_verified_at'] = now();
        }

        if (!empty($updates)) {
            $updates['updated_at'] = now();
            DB::table('core_public_accounts')->where('id', $account->id)->update($updates);
            $account = DB::table('core_public_accounts')->where('id', $account->id)->first();
        }

        return $account;
    }

    /**
     * @throws SazehException
     */
    public function registerCustomer(array $data, ?string $referralCode = null, bool $otpVerified = false): Authenticatable
    {
        if (!$this->isPublicCustomerEnabled()) {
            throw SazehException::forbidden('ثبت‌نام مشتری عمومی در تنظیمات پلتفرم غیرفعال است.');
        }

        if (config('sazeh.registration.mode') !== 'public') {
            throw SazehException::forbidden('ثبت‌نام عمومی در این سایت فعال نیست.');
        }

        $user = DB::transaction(function () use ($data, $otpVerified) {
            /** @var ResolveIdentity $identity */
            $identity = app(ResolveIdentity::class);
            [$user, $existed] = $identity->handle($data);

            if ($existed) {
                throw new SazehException('این شماره موبایل یا ایمیل قبلاً ثبت شده است؛ لطفاً از صفحه ورود استفاده کنید.');
            }

            $userId = (int) $user->getAuthIdentifier();
            if (Schema::hasTable('users')) {
                $extra = [];
                foreach (['first_name', 'last_name', 'username', 'national_code', 'phone', 'province', 'city', 'postal_code', 'address'] as $col) {
                    $val = trim((string) ($data[$col] ?? ''));
                    if ($val !== '' && Schema::hasColumn('users', $col)) {
                        $extra[$col] = $val;
                    }
                }
                if (!empty($data['clear_mobile']) && Schema::hasColumn('users', 'mobile')) {
                    $extra['mobile'] = null;
                }
                if ($otpVerified && empty($data['clear_mobile']) && Schema::hasColumn('users', 'mobile_verified_at')) {
                    $extra['mobile_verified_at'] = now();
                }
                if (!empty($extra)) {
                    $extra['updated_at'] = now();
                    try {
                        DB::table('users')->where('id', $userId)->update($extra);
                        if (method_exists($user, 'refresh')) {
                            $user->refresh();
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            if (class_exists(AuditLogger::class) && app()->bound(AuditLogger::class)) {
                app(AuditLogger::class)->log('customer.registered', $user, ['actor_type' => 'customer'], $userId);
            }

            return $user;
        });

        $userId = (int) $user->getAuthIdentifier();
        $this->ensureCustomerAccount($userId, $otpVerified);

        $cleanRef = strtoupper(trim((string) $referralCode));
        $walletService = $this->walletService();
        if ($walletService && method_exists($walletService, 'bindReferrerForNewUser')) {
            try {
                $walletService->bindReferrerForNewUser($userId, $cleanRef);
            } catch (\Throwable) {
            }
        }

        return $user;
    }

    /**
     * @throws SazehException
     */
    public function upgradeToWorkspace(Authenticatable $user, string $workspaceName): object
    {
        if (!$this->isPanelsEnabled() || !$this->isMultiTenant()) {
            throw SazehException::forbidden('امکان ایجاد پنل اشتراک در حالت بهره‌برداری فعلی پلتفرم فعال نیست.');
        }

        $cleanName = trim($workspaceName);
        if ($cleanName === '') {
            $cleanName = 'کسب‌وکار ' . trim((string) ($user->name ?? 'جدید'));
        }

        $base = Str::slug($cleanName) ?: 'ws';
        $slug = preg_match('/^[a-z]/', $base) ? $base : ('ws-' . $base);
        $slug = mb_substr($slug, 0, 40) . '-' . Str::lower(Str::random(5));

        /** @var CreateWorkspace $creator */
        $creator = app(CreateWorkspace::class);

        return $creator->handle($user, $cleanName, $slug, null, $user);
    }

    public function walletService(): ?WalletReferralService
    {
        if (app()->bound(WalletReferralContract::class)) {
            $svc = app(WalletReferralContract::class);
            if ($svc instanceof WalletReferralService) {
                return $svc;
            }
        }

        return class_exists(WalletReferralService::class)
            ? app(WalletReferralService::class)
            : null;
    }
}
