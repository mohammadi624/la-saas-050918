---
name: sazeh-pilot-core
description: Architecture, contracts, payment wiring, UI/theme rules, and verification guidelines for the Sazeh Pilot Laravel 12 multi-tenant SaaS core (D:\lara\la-saas).
---

# Sazeh Pilot Core — Project Engineering Skill

Use this skill whenever modifying, extending, debugging, or generating modules/plugins in `D:\lara\la-saas`.

## 1. Repository & Package Layout
- **Laravel Core Package**: `packages/sazeh-core` (`Sazeh\Core\*`, symlinked via `@dev`).
- **Platform Settings Provider**: `app/Modules/platform-settings` (`PlatformConfigServiceProvider`).
- **Feature Modules**: `app/Modules/{Auth,Api,Backup,Contact,Licensing,Media,Notifications,Panels,Plugins,PublicCustomer,Seo,Wallet}`.
- **Domain Plugins**: `app/Plugins/{Studly}` (generated via `php artisan sazeh:make-plugin`).
- **Feature Test Suite**: `tests/Feature/SazehPilotCoreTest.php`.

## 2. Autoloading & Service Provider Rules
- `composer.json` places `app/Modules/` in `exclude-from-classmap`. Any new class/interface in `app/Modules/` that may not match standard PSR-4 or must load across packages MUST be listed in `PlatformConfigServiceProvider::bootPilotFoundation()` / `register()` `require_once` maps (with `class_exists` / `interface_exists` / `trait_exists` guards).
- Never resolve heavy singletons (`GatewayManager`, `UnifiedCheckoutService`, `SettingsService`) inside `PlatformConfigServiceProvider::register()`. Bind them in `register()`, and wire resolvers/listeners in `boot()` or via `$this->app->afterResolving(...)`.

## 3. Unified Payment Architecture (`GatewayManager` <-> `PayableContract`)
- All domain plugins, custom payable orders, and panel subscriptions route through `Sazeh\Core\Contracts\PayableContract` and `App\Modules\Panels\Services\GatewayManager`:
  - `GatewayManager::resolveForPayable(PayableContract $payable, ?string $preferredDriver = null): PaymentGatewayInterface`
  - `GatewayManager::startPayable(PayableContract $payable, array $options = []): array`
  - `GatewayManager::verifyPayable(object|string $txOrUuid, array $payload = [], ?PayableContract $explicitPayable = null): array`
  - `GatewayManager::refundPayable(string $txUuid, string $reason = '', bool $toWallet = true): array`
  - `GatewayManager::registerPayableResolver(string $payableType, callable $resolver): self` (lazy via `app()->afterResolving(UnifiedCheckoutService::class, ...)` to prevent circular container recursion between `GatewayManager` and `UnifiedCheckoutService`)
  - `GatewayManager::previewCouponForPayable(PayableContract $payable, string $code, ?string $scope = null): array`
- `Sazeh\Core\Contracts\PaymentGatewayContract` is bound to `GatewayManager::resolve()`.
- `App\Modules\Panels\Models\PanelOrder` implements `PayableContract` (`payableType() === 'panel_order'`) and delegates `markAsPaid()` to `SubscriptionCheckoutService::activatePaidOrderViaContract()`, which calls `activateWorkspacePlan(..., skipCouponAndCommission: true)` so coupons and referral commissions are never double-applied after `UnifiedCheckoutService::finalizeSuccessfulTransaction()`.
- **Gateway Callback & Drivers**:
  - `panels.unified.callback` (`/panels/unified/callback`) MUST support `Route::match(['GET', 'POST'], ...)` with CSRF middleware excluded (`ValidateCsrfToken` & `VerifyCsrfToken`), and `UnifiedCheckoutController::callback()` inspects both `query()` and `input()` across all driver token keys (`Authority`, `authority`, `trackId`, `token`, `Token`, `RefId`, `RefNum`, `id`, `trans_id`).
  - `MellatGateway` routes unified payables to `panels.unified.mellat-redirect` (`/panels/unified/mellat-redirect/{uuid}`).
  - `SandboxGateway` routes unified payables to `panels.unified.sandbox`.
  - `DatabaseRestGateway` supports `sandbox: (bool) $row->is_sandbox` (`X-SANDBOX: 1`), `pasargad` verify endpoint, and idempotent already-verified codes `201` (Zibal) and `101` (IDPay).

## 4. Multi-Tenancy, Plans, Quotas & Backups
- **Workspace Quotas**: `EntitlementService::quota(Workspace $ws, string $feature, bool $respectBillingFlag = true)` returns `Sazeh\Core\Support\SeatPolicy` (`->unlimited`, `->limit`), **NOT** an `int`. Convert via `$policy->unlimited ? null : $policy->limit`. Do NOT pass an integer into `$respectBillingFlag`.
- **Storage Sync**: Workspace `storage_mb` in `core_workspace_features` is synced both on `Panel::saved` (in `PlatformConfigServiceProvider::bootMediaModule()`) and inside `PlanSynchronizer::syncPanel()`. When computing `extra-storage` add-ons from `panel_orders`, read `$order->selected_addons` column first with fallback to `meta['selected_addons']` / `meta['addons']`, and respect `storage_quota_manual` overrides on `core_workspaces.settings`.
- **Backups**: `BackupService::createFullBackup(string $format = 'zip', bool $includeFiles = true, bool $saveToArchive = false, ?int $actorId = null, bool $includeCode = false)` is the real backup method (`RunScheduledBackupJob` must call `createFullBackup`, never `createFullArchive`). Keep `BackupService::extractZipSafely()` Zip-Slip protection intact.

## 5. Auth, Security, Routing & SEO Conventions
- **Custom Owner 2FA Portal & Auth Module Sync**: All 13 custom `app/Modules/Auth` files are preserved inside cumulative core ZIPs (`PlatformOwnerAuthController`, `PlatformOwnerAuthService`, `EnforcePlatformAdminTwoFactor`, `RefreshCsrfAndHandleContext`, `PasswordRecoveryController`, `platform-login.blade.php`, `platform-forgot-password.blade.php`, `reset-password.blade.php`, plus `routes.php` with `sazeh.platform.password.*`, `VerifyLoginCaptcha` covering owner recovery send, `VerifyRegistrationCode` landline-safe mobile lookup, `SazehAuthBridge` preferring `mobile`/`name`, and `forgot-password.blade.php` with `from=customer` + eye icon toggle). Initial captcha SVG on owner portal pages falls back to `SazehAuthBridge::issueCaptcha()['svg']` when `resolveContract()` omits `captchaSvg`.
- **Auth & 2FA**: Preserve `OtpService::lastIssuedCode()` (required by owner 2FA & feature tests), `PlatformOwnerAuthService` (2-step login isolation for platform roles), `'mixed'` `login_method` support in `PlatformSettingsAdapter`, and `PublicCustomer` registration without workspace/membership creation.
- **Canonical Route Names**:
  - Panel storefront / plans list: `panels.subscribe.index` (`/panel/panels`). Avoid referencing non-existent `panels.storefront` or `sazeh.panels.subscribe` without fallback in `HomeController`, `HomeResolverService`, `landing.blade.php`, or `SitemapRegistry`.
  - Terms page: `auth.terms` (with optional `sazeh.terms` fallback in `SitemapRegistry`).
- **SEO**: Keep `ApplySeoHeaders` (`X-Robots-Tag: noindex, nofollow` on customer/portal/panel pages) and `SitemapRegistry` in sync.

## 6. UI, Theme, Typography & Dialog Standards
- **Zero Native Browser Dialogs**: Never write raw `confirm(...)`, `alert(...)`, or `prompt(...)` in Blade templates or inline JS. Use `data-confirm="پیام..."` on forms/buttons (handled by `#sazehConfirmModal` in `packages/sazeh-core/resources/views/layouts/dashboard.blade.php`) and `window.sazehToast(...)` / `window.sazehAlert(...)`.
- **Panel Theme Tokens**: Support separate primary & sidebar colors for Platform (`--pri`, `--side` via `owner_primary_color`/`owner_sidebar_color`), Workspace (`buyer_*`), and Public Customer (`user_*`).
- **Fonts & Sizes**: Support the 3 bundled UI fonts (`vazirmatn`, `sahel`, `shabnam` -> `--font-ui`) and dynamic typography scale (`--fs-h1`, `--fs-h2`, `--fs-h3`, `--fs-menu`, `--fs-submenu`, `--fs-input`, `--fs-body`, `--fs-label`, `--fs-btn`, `--fs-sm`).
- **Auth Captcha**: Keep Latin digit normalization and auto-refresh on invalid login captcha (`VerifyLoginCaptcha`).

## 7. In-Memory SQLite Testing Schema & Verification
- Any test in `tests/Feature/SazehPilotCoreTest.php` running against `:memory:` SQLite must ensure `core_role_permission`, `core_otp_codes` (singular pivot used by `Role` Eloquent relation), `core_plans.is_active`, and full `panel_definitions` columns (`sort`, `storage_mb`, `addon_features`, `month_discounts`, `core_plan_id`, `description`, `created_by`, `deleted_at`) exist via `Schema::hasTable` / `Schema::hasColumn` guards.

## 8. Verification Checklist After Every Change
Always clear caches and run the verification & core feature tests in `D:\lara\la-saas`:
```bash
php artisan view:clear
php artisan optimize:clear
php artisan sazeh:verify
php artisan test --filter=SazehPilotCoreTest
```

## 9. Industry Domain Plugins & Separate Skills
- Domain plugins live under `app/Plugins/<Name>` and are auto-discovered by `PlatformConfigServiceProvider::discoverLocalPlugins()` without editing core files.
- **Generic Plan ↔ Plugin Binding (`plugin.<key>`)**: Any registered plugin is automatically shown inside `/admin/panels` (`form.blade.php`). `PlanSynchronizer::syncPluginEntitlements()` stores `plugin.<key>` (`enabled = 1`) plus the plugin's `billableFeatures()` in `core_plan_features` (and updates `ps_plans.modules`). On purchase/renewal, `SubscriptionCheckoutService::activateWorkspacePlan()` copies those rows to `core_workspace_features` via `PlanSynchronizer::syncWorkspacePluginFeaturesForWorkspace()`.
- **Auto-Bridge to `ModuleRegistry` (`/admin/menus`)**: `PlatformConfigServiceProvider::syncDomainPluginsToModuleRegistry()` automatically registers every domain plugin's dedicated `<Name>Module` (or constructs a dynamic `Sazeh\Core\Modules\Module` adapter from `manifest()['pages']` + `manifest()['menus']`) into `Sazeh\Core\Modules\ModuleRegistry` so plugin routes (`admin.<key>.*`, `<key>.*`) resolve with real URLs and role checkboxes inside `/admin/menus` instead of reporting missing destinations.
- **Per-Plugin Dedicated Databases (`/admin/plugins`)**: `Sazeh\Core\Plugins\PluginDatabaseManager` stores encrypted per-plugin connection configs inside `platform_settings` (`group_name = 'plugin_databases'`, `is_encrypted = 1`, `Crypt::encryptString`), auto-registers `plugin_<key>` connections at boot without editing `config/database.php`, supports SQLite (strictly confined under `database/plugins/*.sqlite`) and MySQL/MariaDB (connect existing or `CREATE DATABASE` when privileged), exposes AJAX test connection + scoped plugin `migrate` (`try/finally` default connection switch), never exposes plaintext passwords, and warns/requires confirmation (`confirm_switch`) before switching away from a populated DB.
- **Separate Skill Per Plugin**: Keep each industry plugin's skill in its own folder under `.agent/skills/sazeh-plugin-<slug>/SKILL.md` (shipped ONLY inside that plugin's separate ZIP so extracting a plugin never overwrites `sazeh-pilot-core/SKILL.md`).

### Standalone Database Console (`/admin/databases`)
- Dedicated platform sidebar menu item **`p.databases` («مدیریت دیتابیس‌ها»)** → `admin.databases.index` (`app/Modules/Plugins/views/databases.blade.php`), also registered in `ModuleRegistry` under `databases`.
- Works even with **0 installed plugins**: lets owners view core DB summary (read-only, no credentials), pre-create or connect SQLite (`database/plugins/<key>.sqlite`) and MySQL/MariaDB databases for any valid key (`plugin_<key>`), run live AJAX tests, inspect `database/plugins/*.sqlite`, and trigger migrations once the plugin is installed.

### Automatic Dedicated Plugin Database Backup & Restore (`/admin/backups` & `sazeh:backup`)
- `BackupService` (`app/Modules/Backup/Services/BackupService.php`) automatically discovers all active dedicated plugin connections (`plugin_<key>`) via `PluginDatabaseManager` (`listDedicatedPluginDatabases()`, never exposing DB credentials).
- **Full Platform Backup (`createFullBackup(..., bool $includePluginDbs = true)`)**:
  - **ZIP**: writes each plugin DB into `plugin-databases/<key>/database.sql`, `data.json`, and (for SQLite after `PRAGMA wal_checkpoint(TRUNCATE)`) `<key>.sqlite`; records counts/status in `manifest.json['plugin_databases']` without aborting the backup if one plugin DB is temporarily unreachable.
  - **JSON**: streams a top-level `plugin_databases` object.
  - **SQL**: keeps core `database.sql` strictly core-only with a header comment listing dedicated plugin keys.
  - **CLI**: `php artisan sazeh:backup` includes dedicated plugin DBs by default; pass `--no-plugin-dbs` to skip them. `RunScheduledBackupJob` inherits the default (`true`).
- **Isolated Customer Backup (`createCustomerBackup` / `/backup`)**: automatically scans every dedicated plugin DB table containing `workspace_id` for the customer's owned workspaces and exports `plugin-databases/<key>/customer-data.json`, `customer-data.sql`, and `csv/<table>.csv`.
- **Restore & Pre-Restore Safety**:
  - Full restore (`POST /admin/backups/restore`) automatically takes a `pre-restore-*.zip` safety backup including plugin DBs when any exist, restores core DB, re-registers plugin connections, and restores non-symlink `plugin-databases/<key>/` archives.
  - Single-plugin restore (`POST /admin/backups/restore-plugin` → `BackupService::restorePluginDatabase($key, $path, $ext, $withSafetyBackup, $actorId)`) restores **only** one plugin DB from `.sql`, `.json` (single or full backup), or a full `.zip` archive (`plugin-databases/<key>/`) without touching core tables, saving a `pre-restore-plugin-<key>-*.sql` safety backup first.

### Plugin Health Auditor, Upgraded Scaffold & Per-Role Start Pages
- **`php artisan sazeh:verify [--plugin=<key>] [--strict-plugins]`** (`app/Modules/Media/Console/SazehVerifyCommand.php`): audits every folder in `app/Plugins/*` for exact `Sazeh\Core\Contracts\ManifestAwarePluginContract` namespace, all 12 required contract methods, active `DomainPluginRegistry` registration, `<Name>Module.php` presence and `permission => null` workspace pages (`[WARN]`), dedicated `plugin_<key>` live ping, unguarded `loadMigrationsFrom()`, explicit & implicit cross-DB foreign keys to core tables, bare `Schema::` calls, duplicate `manifest()['pages']` alongside `Module::pages()`, and direct queries to `panel_orders`/`ps_subscriptions`/`core_subscriptions` bypassing `SubscriptionAccessService`.
- **`php artisan sazeh:make-plugin <Name> [--title=...] [--prefix=...] [--force]`** (`app/Modules/Plugins/Console/MakePluginCommand.php`): generates the full 7-group standard scaffold including `<Name>Module.php` (granular permissions + `w.plugins.group` nesting), `Support/<Name>Db.php` (`PluginDatabaseManager` wrapper), 2-tier RTL `views/layouts/<slug>.blade.php` (extended properly by `views/workspace.blade.php`), exact `--prefix` sync in `manifest()['tables']`, both `<key>.view` and `<key>.manage` in `manifest()['permissions']`, `SubscriptionAccessService` matrix & renewal banner in controller/view, guarded `loadMigrationsFrom()` when dedicated DB is active, and `sazeh.can:<key>.view/manage` route middleware.
- **Per-Role Default Start Page (`Sazeh\Core\Auth\RoleStartPageService`)**: stores optional post-login landing routes in `platform_settings` (`group_name = 'role_start_pages'`, zero migrations) with exact `role:<id>` overriding panel template `workspace:<key>` / `platform:<key>`. Checked in `LoginController::complete()` before falling back to `StartPage::resolve()`, with permission/panel/parameterless-GET verification. Managed in `/admin/plugins` (`admin.plugins.role_start_pages.save`) or workspace-scoped `POST /panel/role-start-pages` (`sazeh.role_start_pages.save`).
- **`php artisan sazeh:plugins:reset [--dry-run] [--force] [--drop-shared-tables] [--keep-db-files] [--no-backup]`** (`app/Modules/Plugins/Console/ResetPluginsCommand.php`): safely removes all installed/preconfigured domain plugins (`app/Plugins/*`, `database/plugins/*.sqlite*`, `.agent/skills/sazeh-plugin-*`, `tests/Feature/*PluginTest.php`, and core DB rows in `core_plugin_manifests`, `core_menu_items`, `core_permissions`, `core_plan_features`, `core_workspace_features`, `ps_plans.modules`, `platform_settings`) while taking a pre-purge ZIP safety backup and preserving 100% of core platform data and `.agent/skills/sazeh-pilot-core/`.

### Runtime Performance Caching & Local-First Font Loading
- **Cross-Request Boot & UI Caching** (automatically bypassed when `app()->runningUnitTests()` so `:memory:` SQLite tests remain isolated):
  - `PlatformConfigServiceProvider`: caches `ensureReferralRegistrationPolicy()` (`sazeh:boot:referral_policy_v1`, 3600s), `syncPilotModuleMenusToCoreMenuItems()` (`sazeh:boot:pilot_menus_synced_v1`, 3600s), and the full computed `syncSazehAuthConfig()` config bundle (`sazeh:boot:auth_config_v1`, 300s; SMTP password is stored encrypted via `Crypt::encryptString`).
  - `PluginDatabaseManager::registerAllConnections()`: caches raw `plugin_databases` setting rows under `sazeh:plugin_db_rows:v1` (300s) and invalidates automatically on save/delete.
  - `RoleStartPageService::allRules()`: caches rules under `sazeh:role_start_pages:v1` (300s) and invalidates automatically in `setRule()`.
  - `dashboard.blade.php` & `auth.blade.php`: share `sazeh:ui_theme_rows:v1` (300s); dashboard also caches wallet flag (`sazeh:dash_wallet_enabled:v1`, 300s), pending payouts badge (`sazeh:dash_pending_payouts:v1`, 60s), and sidebar menu flags (`sazeh:dash_menu_flags_v1_*`, 300s).
  - `PlatformConfigController::flushSazehRuntimeCaches()` automatically clears all boot/UI caches on `updateGroup()`, `updateRegistrationFields()`, and `resetGroup()`.
- **Local-First Single Active UI Font**: `dashboard.blade.php`, `auth.blade.php`, and `portal.blade.php` load only the active font (`vazirmatn` / `sahel` / `shabnam`), checking `public/fonts/<font>/font-face.css` first before falling back to `cdn.jsdelivr.net` with `rel="preconnect"`. `/admin/platform-config` loads all 3 for instant live preview, and `window.__sazehLoadFont(font)` lazily loads personal `localStorage` overrides (`sazeh_user_typo_v1_<id>`).

### Sazeh Plugin Standard 2.0 — Central Subscription Access & Atomic Quotas
- **`Sazeh\Core\Tenancy\SubscriptionAccessService`** (`packages/sazeh-core/src/Tenancy/SubscriptionAccessService.php`, registered singleton):
  - **Single Source of Truth** replacing ad-hoc multi-table subscription queries in plugins; resolves deterministic priority: standalone `operating_mode` (`single_owner` / `single_team`) → `panel_orders` (`status='paid'`) → `ps_subscriptions` → `core_subscriptions`.
  - **`pluginAccess($workspaceId, $pluginKey)`**: returns strict matrix (`allowed`, `status`, `can_read_dashboard`, `can_read_sensitive`, `can_write`, `can_export`, `can_download_docs`). Expired/missing plans block writes, Excel/CSV exports, sensitive reads, and doc downloads by default while keeping auth, workspace membership, and `sazeh.can:<key>.*` role checks strictly independent.
  - **`runWithAtomicQuota($workspaceId, $featureKey, $countCb, $createCb, $connection)`**: enforces quota inside `Cache::lock` (when supported) + `DB::connection($connection)->transaction()` and throws `\OverflowException` on limit exhaustion to prevent concurrent race conditions across both shared and dedicated `plugin_<key>` DBs.
  - Automatic cache invalidation (`flushCache($workspaceId)`) wired into `SubscriptionCheckoutService` and `PlanSynchronizer`.
- **Octane-Safe Explicit-Connection Migrations**: `PluginDatabaseManager::runMigrations(..., bool $strictExplicitConnection = false)` skips global `DB::setDefaultConnection()` entirely when all plugin migrations use explicit `Schema::connection(...)` / `<Name>Db::schema()`. `sazeh:make-plugin` now generates explicit-connection migrations, and `sazeh:verify` emits a `[WARN]` on bare `Schema::` calls.
