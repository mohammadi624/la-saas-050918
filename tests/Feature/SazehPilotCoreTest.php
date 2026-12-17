<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Media\Jobs\ProcessMediaUploadJob;
use App\Modules\Media\Services\MediaService;
use App\Modules\PublicCustomer\Services\PublicCustomerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SazehPilotCoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureInMemoryTestingSchema();
    }

    private function ensureInMemoryTestingSchema(): void
    {
        $isMemorySqlite = config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:';

        if (!$isMemorySqlite) {
            return;
        }

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->nullable()->unique();
                $table->string('mobile', 32)->nullable()->index();
                $table->string('status', 32)->default('active');
                $table->unsignedBigInteger('platform_role_id')->nullable();
                $table->string('referral_code', 32)->nullable();
                $table->unsignedBigInteger('referred_by_user_id')->nullable();
                $table->timestamp('mobile_verified_at')->nullable();
                $table->timestamp('last_login_at')->nullable();
                $table->string('last_login_ip', 64)->nullable();
                $table->rememberToken();
                $table->string('password');
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'last_login_at')) {
                    $table->timestamp('last_login_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'last_login_ip')) {
                    $table->string('last_login_ip', 64)->nullable();
                }
                if (!Schema::hasColumn('users', 'remember_token')) {
                    $table->rememberToken();
                }
            });
        }

        if (!Schema::hasTable('core_public_accounts')) {
            Schema::create('core_public_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('full_name')->nullable();
                $table->string('mobile', 32)->nullable()->index();
                $table->string('actor_type', 32)->default('user');
                $table->string('referral_code', 32)->nullable();
                $table->string('referred_by_code', 32)->nullable();
                $table->boolean('otp_verified')->default(false);
                $table->timestamp('otp_verified_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_workspaces')) {
            Schema::create('core_workspaces', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('owner_id')->nullable()->index();
                $table->string('name');
                $table->string('slug')->nullable()->unique();
                $table->string('type', 32)->default('standard');
                $table->string('status', 32)->default('active');
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->longText('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_memberships')) {
            Schema::create('core_memberships', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->string('status', 32)->default('active');
                $table->unsignedBigInteger('invited_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('core_memberships', function (Blueprint $table) {
                if (!Schema::hasColumn('core_memberships', 'invited_by')) {
                    $table->unsignedBigInteger('invited_by')->nullable();
                }
                if (!Schema::hasColumn('core_memberships', 'deleted_at')) {
                    $table->timestamp('deleted_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('core_roles')) {
            Schema::create('core_roles', function (Blueprint $table) {
                $table->id();
                $table->string('panel', 32)->default('workspace');
                $table->unsignedBigInteger('workspace_id')->nullable()->index();
                $table->string('scope_key', 120)->nullable();
                $table->string('key', 80)->nullable();
                $table->string('title', 160)->nullable();
                $table->text('description')->nullable();
                $table->boolean('grants_all')->default(false);
                $table->boolean('is_system')->default(false);
                $table->string('start_route', 120)->nullable();
                $table->string('module', 64)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('core_permissions')) {
            Schema::create('core_permissions', function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->nullable()->index();
                $table->string('name', 120)->nullable();
                $table->string('label', 180)->nullable();
                $table->string('group_name', 80)->nullable();
                $table->string('module', 64)->nullable();
                $table->text('description')->nullable();
                $table->timestamp('orphaned_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_permission_role')) {
            Schema::create('core_permission_role', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('permission_id')->index();
                $table->unsignedBigInteger('role_id')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_role_permission')) {
            Schema::create('core_role_permission', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id')->index();
                $table->unsignedBigInteger('permission_id')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_otp_codes')) {
            Schema::create('core_otp_codes', function (Blueprint $table) {
                $table->id();
                $table->string('target', 120)->index();
                $table->string('purpose', 32)->default('login');
                $table->string('code_hash');
                $table->unsignedInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
                $table->string('ip', 64)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_role_permissions')) {
            Schema::create('core_role_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id')->index();
                $table->string('permission', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_menu_item_role')) {
            Schema::create('core_menu_item_role', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('menu_item_id')->index();
                $table->unsignedBigInteger('role_id')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_audit_logs')) {
            Schema::create('core_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable()->index();
                $table->string('event', 120)->nullable();
                $table->string('action', 120)->nullable();
                $table->string('subject_type', 120)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->longText('meta')->nullable();
                $table->string('ip', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_workspace_features')) {
            Schema::create('core_workspace_features', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('feature', 64)->index();
                $table->boolean('enabled')->default(true);
                $table->integer('limit_value')->nullable();
                $table->boolean('is_unlimited')->default(false);
            });
        }

        if (!Schema::hasTable('core_menu_items')) {
            Schema::create('core_menu_items', function (Blueprint $table) {
                $table->id();
                $table->string('panel', 32);
                $table->string('key', 64)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('title');
                $table->string('icon', 64)->nullable();
                $table->string('type', 32)->default('page');
                $table->string('route', 120)->nullable();
                $table->string('url', 255)->nullable();
                $table->unsignedBigInteger('html_page_id')->nullable();
                $table->string('permission', 120)->nullable();
                $table->boolean('new_tab')->default(false);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->integer('sort')->default(50);
                $table->string('module', 64)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table) {
                $table->id();
                $table->string('scope', 32)->default('platform');
                $table->unsignedBigInteger('scope_id')->nullable();
                $table->string('group_name', 64);
                $table->string('setting_key', 120);
                $table->longText('setting_value')->nullable();
                $table->string('setting_type', 32)->default('string');
                $table->boolean('is_encrypted')->default(false);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('platform_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('platform_settings', 'setting_type')) {
                    $table->string('setting_type', 32)->default('string');
                }
                if (!Schema::hasColumn('platform_settings', 'is_encrypted')) {
                    $table->boolean('is_encrypted')->default(false);
                }
                if (!Schema::hasColumn('platform_settings', 'description')) {
                    $table->text('description')->nullable();
                }
            });
        }

        if (!Schema::hasTable('setting_audit_logs')) {
            Schema::create('setting_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_role', 64)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('scope', 32)->default('platform');
                $table->string('group_name', 64);
                $table->string('setting_key', 120);
                $table->string('old_value_masked', 255)->nullable();
                $table->string('new_value_masked', 255)->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('core_workspaces')) {
            if (!Schema::hasColumn('core_workspaces', 'uuid')) {
                Schema::table('core_workspaces', function (Blueprint $table) {
                    $table->string('uuid', 36)->nullable();
                });
            }
            if (!Schema::hasColumn('core_workspaces', 'deleted_at')) {
                Schema::table('core_workspaces', function (Blueprint $table) {
                    $table->timestamp('deleted_at')->nullable();
                });
            }
        }

        if (!Schema::hasTable('core_plans')) {
            Schema::create('core_plans', function (Blueprint $table) {
                $table->id();
                $table->string('code')->nullable();
                $table->string('title')->nullable();
                $table->unsignedInteger('storage_mb')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        } else if (!Schema::hasColumn('core_plans', 'is_active')) {
            Schema::table('core_plans', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        if (!Schema::hasTable('core_wallets')) {
            Schema::create('core_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('public_account_id')->index();
                $table->unsignedBigInteger('available_minor')->default(0);
                $table->unsignedBigInteger('pending_minor')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_wallet_transactions')) {
            Schema::create('core_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('wallet_id')->index();
                $table->unsignedBigInteger('public_account_id')->index();
                $table->string('kind', 64);
                $table->string('direction', 16);
                $table->unsignedBigInteger('amount_minor')->default(0);
                $table->string('status', 32)->default('released');
                $table->string('reference_code', 120)->nullable()->index();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('core_plan_features')) {
            Schema::create('core_plan_features', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('plan_id')->index();
                $table->string('feature', 64);
                $table->boolean('enabled')->default(true);
                $table->unsignedInteger('limit_value')->default(0);
                $table->boolean('is_unlimited')->default(false);
            });
        }

        app(MediaService::class)->ensureSchema();
        if (class_exists(\App\Modules\Panels\Services\CouponService::class)) {
            app(\App\Modules\Panels\Services\CouponService::class)->ensureSchema();
        }
        if (class_exists(\App\Modules\Panels\Services\UnifiedCheckoutService::class)) {
            app(\App\Modules\Panels\Services\UnifiedCheckoutService::class)->ensureSchema();
        }
        if (class_exists(\Sazeh\Core\Events\EventBusService::class)) {
            app(\Sazeh\Core\Events\EventBusService::class)->ensureSchema();
        }
        if (class_exists(\Sazeh\Core\Plugins\PluginManifestService::class)) {
            app(\Sazeh\Core\Plugins\PluginManifestService::class)->ensureSchema();
        }
        if (class_exists(\App\Modules\Licensing\Services\LicenseManagerService::class)) {
            app(\App\Modules\Licensing\Services\LicenseManagerService::class)->ensureSchema();
        }
    }

    public function test_core_routes_and_modules_are_registered(): void
    {
        $this->assertTrue(Route::has('customer.login'));
        $this->assertTrue(Route::has('customer.register'));
        $this->assertTrue(Route::has('customer.dashboard'));
        $this->assertTrue(Route::has('customer.upgrade'));
        $this->assertTrue(Route::has('sazeh.media.index'));
        $this->assertTrue(Route::has('sazeh.media.upload'));
        $this->assertTrue(Route::has('admin.media.index'));
        $this->assertTrue(Route::has('admin.platform-config.index'));
        $this->assertTrue(Route::has('admin.coupons.index'));
        $this->assertTrue(Route::has('admin.plugins.index'));
        $this->assertTrue(Route::has('admin.notifications.index'));
        $this->assertTrue(Route::has('sazeh.notifications.index'));

        if (class_exists(\Sazeh\Core\Modules\ModuleRegistry::class)
            && app()->bound(\Sazeh\Core\Modules\ModuleRegistry::class)) {
            $registry = app(\Sazeh\Core\Modules\ModuleRegistry::class);
            $catalog = $registry->permissionCatalog();
            $this->assertIsArray($catalog);
            $this->assertArrayHasKey('media.view', $catalog);
            $this->assertArrayHasKey('label', $catalog['media.view']);
            if (method_exists($registry, 'pages')) {
                $this->assertIsArray($registry->pages());
                $this->assertNotNull($registry->page('admin.coupons.index'));
                $this->assertNotNull($registry->page('admin.plugins.index'));
                $this->assertNotNull($registry->page('admin.notifications.index'));
                $this->assertNotNull($registry->page('sazeh.notifications.index'));
                $this->assertSame('panels.manage', $registry->page('admin.coupons.index')['permission'] ?? null);
                $this->assertSame('platform-config.view', $registry->page('admin.plugins.index')['permission'] ?? null);
                $this->assertSame('platform-config.view', $registry->page('admin.notifications.index')['permission'] ?? null);
            } elseif (method_exists($registry, 'allPages')) {
                $this->assertIsArray($registry->allPages());
            }
        }
    }

    public function test_obsolete_site_settings_menu_item_is_cleaned_up(): void
    {
        $exists = DB::table('core_menu_items')
            ->where('route', 'site-settings.index')
            ->whereNull('deleted_at')
            ->exists();

        $this->assertFalse($exists, 'آیتم منسوخ‌شده site-settings.index نباید در منوهای فعال وجود داشته باشد.');
    }

    public function test_public_customer_registers_without_workspace_or_membership(): void
    {
        /** @var PublicCustomerService $svc */
        $svc = app(PublicCustomerService::class);

        $mobile = '0999' . random_int(1000000, 9999999);
        $userId = null;

        try {
            $userPayload = [
                'name' => 'مشتری تست خودکار',
                'email' => 'cust_' . Str::lower(Str::random(6)) . '@example.test',
                'password' => Hash::make('Secret@12345'),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'mobile')) {
                $userPayload['mobile'] = $mobile;
            }
            if (Schema::hasColumn('users', 'status')) {
                $userPayload['status'] = 'active';
            }

            $userId = DB::table('users')->insertGetId($userPayload);
            $user = User::query()->findOrFail($userId);

            $acc = $svc->ensureCustomerAccount($userId, true);

            $this->assertNotNull($acc);
            $this->assertSame('customer', $acc->actor_type ?? null);
            $this->assertTrue($svc->canLoginAsPublicCustomer($user));
            $this->assertFalse($svc->hasSaaSPanelContext($user));

            if (Schema::hasColumn('core_workspaces', 'owner_id')) {
                $wsCount = DB::table('core_workspaces')->where('owner_id', $userId)->count();
                $this->assertSame(0, $wsCount);
            }
            $memCount = DB::table('core_memberships')->where('user_id', $userId)->count();
            $this->assertSame(0, $memCount);
        } finally {
            if ($userId) {
                if (Schema::hasTable('core_public_accounts')) {
                    DB::table('core_public_accounts')->where('user_id', $userId)->delete();
                }
                DB::table('users')->where('id', $userId)->delete();
            }
        }
    }

    public function test_media_upload_enforces_workspace_quota_and_dispatches_queue_job(): void
    {
        Storage::fake('public');

        /** @var MediaService $media */
        $media = app(MediaService::class);
        $media->ensureSchema();

        $ownerId = (int) (DB::table('users')->orderBy('id')->value('id') ?? 0);
        $createdTempOwner = false;
        if ($ownerId <= 0) {
            $ownerId = DB::table('users')->insertGetId([
                'name' => 'مالک تست رسانه',
                'email' => 'owner_' . Str::lower(Str::random(6)) . '@example.test',
                'password' => Hash::make('Secret@12345'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $createdTempOwner = true;
        }

        $wsId = null;
        $uploadedIds = [];
        $oldQueueConn = config('queue.default');

        try {
            $wsPayload = [
                'name' => 'فضای تست رسانه ' . Str::random(4),
                'slug' => 'media-test-' . Str::lower(Str::random(6)),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('core_workspaces', 'owner_id')) {
                $wsPayload['owner_id'] = $ownerId;
            }
            if (Schema::hasColumn('core_workspaces', 'type')) {
                $wsPayload['type'] = 'standard';
            }

            $wsId = DB::table('core_workspaces')->insertGetId($wsPayload);

            // تنظیم سهمیه تست روی 1 مگابایت
            $media->setWorkspaceQuotaMb($wsId, 1);
            $summary = $media->getWorkspaceQuotaSummary($wsId);
            $this->assertSame(1, $summary['quota_mb']);
            $this->assertFalse($summary['unlimited']);

            // تست ارسال به صف هنگام فعال بودن درایور database
            Queue::fake();
            config(['queue.default' => 'database']);

            $fakeFile = UploadedFile::fake()->create('sample-doc.pdf', 300, 'application/pdf');
            $record = $media->upload($fakeFile, [
                'workspace_id' => $wsId,
                'user_id' => $ownerId,
                'collection' => 'documents',
            ]);
            $uploadedIds[] = (int) $record->id;

            Queue::assertPushed(ProcessMediaUploadJob::class, function (ProcessMediaUploadJob $job) use ($record) {
                return $job->mediaId === (int) $record->id;
            });

            // اجرای پردازش Job به‌صورت مستقیم و بررسی آماده شدن فایل
            (new ProcessMediaUploadJob((int) $record->id))->handle($media);
            $fresh = DB::table('core_media_files')->where('id', $record->id)->first();
            $this->assertSame('ready', $fresh->processing_status);
            $this->assertNotEmpty($fresh->sha256);

            // فایل دوم 850 کیلوبایت باید از سقف 1MB عبور کرده و رد شود
            $tooLarge = UploadedFile::fake()->create('too-big.pdf', 850, 'application/pdf');
            $rejected = false;
            try {
                $over = $media->upload($tooLarge, ['workspace_id' => $wsId, 'user_id' => $ownerId]);
                $uploadedIds[] = (int) $over->id;
            } catch (\RuntimeException $e) {
                $rejected = str_contains($e->getMessage(), 'سهمیه');
            }
            $this->assertTrue($rejected, 'آپلود مازاد بر سهمیه باید با خطای سهمیه مسدود شود.');

            // حذف فایل و بررسی آزاد شدن سهمیه
            $this->assertTrue($media->deleteFile((int) $record->id, $wsId, true));
            $afterDelete = $media->getWorkspaceQuotaSummary($wsId);
            $this->assertSame(0, $afterDelete['used_bytes']);
        } finally {
            config(['queue.default' => $oldQueueConn]);
            foreach ($uploadedIds as $mid) {
                $media->deleteFile($mid, $wsId, true);
                DB::table('core_media_files')->where('id', $mid)->delete();
            }
            if ($wsId) {
                if (Schema::hasTable('core_workspace_features')) {
                    DB::table('core_workspace_features')->where('workspace_id', $wsId)->delete();
                }
                DB::table('core_workspaces')->where('id', $wsId)->delete();
            }
            if ($createdTempOwner && $ownerId) {
                DB::table('users')->where('id', $ownerId)->delete();
            }
        }
    }

    public function test_panel_definition_storage_quota_and_extra_storage_addon_apply_to_workspace(): void
    {
        /** @var MediaService $media */
        $media = app(MediaService::class);
        $media->ensureSchema();

        if (!Schema::hasTable('core_plans')) {
            Schema::create('core_plans', function (Blueprint $table) {
                $table->id();
                $table->string('code')->nullable();
                $table->string('title')->nullable();
                $table->unsignedInteger('storage_mb')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('panel_orders')) {
            Schema::create('panel_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->string('status', 32)->default('pending');
                $table->longText('meta')->nullable();
                $table->longText('selected_addons')->nullable();
                $table->timestamps();
            });
        }

        $planId = null;
        $wsId = null;
        $ordId = null;

        try {
            $planId = DB::table('core_plans')->insertGetId([
                'code' => 'pro-storage-' . Str::lower(Str::random(4)),
                'title' => 'پنل تست سهمیه',
                'storage_mb' => 500,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $wsId = DB::table('core_workspaces')->insertGetId([
                'name' => 'فضای تست پلن ' . Str::random(4),
                'slug' => 'plan-ws-' . Str::lower(Str::random(6)),
                'status' => 'active',
                'plan_id' => $planId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ordId = DB::table('panel_orders')->insertGetId([
                'workspace_id' => $wsId,
                'status' => 'paid',
                'meta' => json_encode([
                    'selected_addons' => [
                        [
                            'key' => 'extra-storage',
                            'title' => 'فضای ذخیره‌سازی اضافه (۱۰ گیگابایت)',
                            'qty' => 1,
                        ],
                    ],
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // ۵۰۰ مگابایت پایه پلن + ۱۰۲۴۰ مگابایت افزونه = ۱۰۷۴۰ مگابایت
            $summary = $media->getWorkspaceQuotaSummary($wsId);
            $this->assertSame(10740, $summary['quota_mb']);
            $this->assertSame('plan_addon', $summary['source']);

            // تنظیم دستی در /admin/media باید اولویت بالاتر داشته باشد
            $media->setWorkspaceQuotaMb($wsId, 2048);
            $override = $media->getWorkspaceQuotaSummary($wsId);
            $this->assertSame(2048, $override['quota_mb']);
            $this->assertSame('workspace_override', $override['source']);
        } finally {
            if ($ordId) DB::table('panel_orders')->where('id', $ordId)->delete();
            if ($wsId) {
                DB::table('core_workspace_features')->where('workspace_id', $wsId)->delete();
                DB::table('core_workspaces')->where('id', $wsId)->delete();
            }
            if ($planId) DB::table('core_plans')->where('id', $planId)->delete();
        }
    }

    public function test_domain_plugin_registry_collects_contracts_and_filters_by_mode(): void
    {
        /** @var \Sazeh\Core\Plugins\DomainPluginRegistry $registry */
        $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);

        $plugin = new class implements \Sazeh\Core\Contracts\DomainPluginContract {
            public function key(): string { return 'real_estate_test'; }
            public function supportedModes(): array { return ['saas_multi_tenant', 'marketplace']; }
            public function homeRoute(): ?string { return 'estate.home'; }
            public function settingsSchema(): array { return ['label' => 'تنظیمات املاک', 'fields' => []]; }
            public function publicActorRoles(): array { return ['buyer' => 'خریدار']; }
            public function billableFeatures(): array { return ['max_listings' => ['label' => 'سقف آگهی', 'type' => 'quota']]; }
            public function payableTypes(): array { return ['listing_upgrade' => 'ارتقای آگهی']; }
            public function domainEvents(): array { return ['listing.published']; }
        };

        $registry->register($plugin);

        $this->assertTrue($registry->has('real_estate_test'));
        $this->assertArrayHasKey('real_estate_test', $registry->forMode('saas_multi_tenant'));
        $this->assertArrayNotHasKey('real_estate_test', $registry->forMode('single_owner'));
        $this->assertArrayHasKey('max_listings', $registry->allBillableFeatures());
        $this->assertArrayHasKey('listing_upgrade', $registry->allPayableTypes());
        $this->assertSame('estate.home', $registry->homeRoute('real_estate_test'));
    }

    public function test_unified_checkout_coupon_wallet_sandbox_refund_and_commission_flow(): void
    {
        /** @var \App\Modules\Panels\Services\CouponService $coupons */
        $coupons = app(\App\Modules\Panels\Services\CouponService::class);
        $coupons->ensureSchema();

        /** @var \Sazeh\Core\Services\WalletReferralService $wallet */
        $wallet = app(\Sazeh\Core\Services\WalletReferralService::class);

        /** @var \App\Modules\Panels\Services\UnifiedCheckoutService $checkout */
        $checkout = app(\App\Modules\Panels\Services\UnifiedCheckoutService::class);
        $checkout->ensureSchema();

        $buyerId = DB::table('users')->insertGetId([
            'name' => 'خریدار یکپارچه',
            'email' => 'uc_' . Str::lower(Str::random(6)) . '@example.test',
            'mobile' => '0912' . random_int(1000000, 9999999),
            'password' => Hash::make('Secret@12345'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $couponCode = 'TST' . strtoupper(Str::random(5));
        DB::table('core_coupons')->insert([
            'code' => $couponCode,
            'title' => 'تخفیف ۲۰٪ تست',
            'type' => 'percent',
            'value' => 20,
            'max_discount_minor' => 0,
            'min_purchase_minor' => 10000,
            'max_uses' => 5,
            'used_count' => 0,
            'per_user_limit' => 2,
            'scope' => 'all',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txUuid = null;
        try {
            // شارژ کیف پول کاربر به مبلغ ۳۰٬۰۰۰ تومان
            $wallet->creditForUser($buyerId, 30000, 'manual_charge', 'CHG-TEST-1', 'شارژ تست');
            $this->assertSame(30000, $wallet->getAvailableBalanceForUser($buyerId));

            $paidState = (object) ['paid' => false, 'amount' => 0, 'gateway' => '', 'ref' => ''];
            $payable = new class($buyerId, $paidState) implements \Sazeh\Core\Contracts\PayableContract {
                public function __construct(private int $uid, public object $state) {}
                public function payableType(): string { return 'plugin_order'; }
                public function payableId(): int|string { return 777; }
                public function workspaceId(): ?int { return null; }
                public function payerUserId(): ?int { return $this->uid; }
                public function grossAmountMinor(): int { return 100000; }
                public function description(): string { return 'سفارش تست افزونه'; }
                public function referralCode(): ?string { return null; }
                public function markAsPaid(string $gatewayDriver, string $referenceId, int $paidAmountMinor): void {
                    $this->state->paid = true;
                    $this->state->gateway = $gatewayDriver;
                    $this->state->ref = $referenceId;
                    $this->state->amount = $paidAmountMinor;
                }
                public function markAsFailed(string $reason): void {}
            };

            // ۱۰۰٬۰۰۰ - ۲۰٪ تخفیف (۲۰٬۰۰۰) - ۳۰٬۰۰۰ کیف پول = ۵۰٬۰۰۰ قابل پرداخت درگاه
            $init = $checkout->initiatePayment($payable, [
                'promo_code' => $couponCode,
                'use_wallet' => true,
                'gateway_driver' => 'sandbox',
            ]);

            $this->assertTrue($init['ok']);
            $this->assertFalse($init['paid_immediately']);
            $tx = $init['transaction'];
            $txUuid = (string) $tx->uuid;
            $this->assertSame(20000, (int) $tx->discount_amount_minor);
            $this->assertSame(30000, (int) $tx->wallet_used_minor);
            $this->assertSame(50000, (int) $tx->gateway_amount_minor);
            $this->assertSame(0, $wallet->getAvailableBalanceForUser($buyerId));

            // تایید بازگشت موفق درگاه
            $verify = $checkout->verifyCallback($txUuid, ['Status' => 'OK'], $payable);
            $this->assertTrue($verify['ok']);
            $this->assertTrue($paidState->paid);
            $this->assertSame(80000, $paidState->amount);

            // شمارش مصرف کوپن
            $usedCount = (int) DB::table('core_coupons')->where('code', $couponCode)->value('used_count');
            $this->assertSame(1, $usedCount);

            // استرداد کامل به کیف پول + برگشت مصرف کوپن
            $refund = $checkout->refundTransaction($txUuid, 'لغو تست سفارش');
            $this->assertTrue($refund['ok']);
            $this->assertSame(80000, $refund['refunded_amount_minor']);
            $this->assertSame(80000, $wallet->getAvailableBalanceForUser($buyerId));

            $usedAfterRefund = (int) DB::table('core_coupons')->where('code', $couponCode)->value('used_count');
            $this->assertSame(0, $usedAfterRefund);
        } finally {
            if ($txUuid) {
                DB::table('core_payable_transactions')->where('uuid', $txUuid)->delete();
                DB::table('core_coupon_redemptions')->where('reference_code', $txUuid)->delete();
            }
            DB::table('core_coupons')->where('code', $couponCode)->delete();
            $accId = DB::table('core_public_accounts')->where('user_id', $buyerId)->value('id');
            if ($accId) {
                DB::table('core_wallet_transactions')->where('public_account_id', $accId)->delete();
                DB::table('core_wallets')->where('public_account_id', $accId)->delete();
                DB::table('core_public_accounts')->where('id', $accId)->delete();
            }
            DB::table('users')->where('id', $buyerId)->delete();
        }
    }

    public function test_entitlement_quota_and_subscription_lifecycle_statuses(): void
    {
        if (!Schema::hasTable('panel_orders')) {
            Schema::create('panel_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->string('status', 32)->default('pending');
                $table->timestamp('ends_at')->nullable();
                $table->longText('meta')->nullable();
                $table->longText('selected_addons')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('panel_orders', 'ends_at')) {
            Schema::table('panel_orders', function (Blueprint $table) {
                $table->timestamp('ends_at')->nullable();
            });
        }

        config(['sazeh.billing.enabled' => true]);
        config(['sazeh.subscriptions.grace_days' => 3]);
        config(['sazeh.subscriptions.read_only_days' => 7]);

        /** @var \Sazeh\Core\Billing\EntitlementService $entitlements */
        $entitlements = app(\Sazeh\Core\Billing\EntitlementService::class);
        $entitlements->flushCache();

        $planId = DB::table('core_plans')->insertGetId([
            'code' => 'quota-plan-' . Str::lower(Str::random(4)),
            'title' => 'پلن تست سهمیه عددی',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('core_plan_features')->insert([
            'plan_id' => $planId,
            'feature' => 'max_listings',
            'enabled' => 1,
            'limit_value' => 10,
            'is_unlimited' => 0,
        ]);

        $wsId = DB::table('core_workspaces')->insertGetId([
            'name' => 'فضای تست سهمیه ' . Str::random(4),
            'slug' => 'quota-ws-' . Str::lower(Str::random(6)),
            'status' => 'active',
            'plan_id' => $planId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ordId = null;
        try {
            $ws = \Sazeh\Core\Models\Workspace::findOrFail($wsId);
            $this->assertTrue($entitlements->withinQuota($ws, 'max_listings', 9, 1));
            $this->assertFalse($entitlements->withinQuota($ws, 'max_listings', 10, 1));

            // افزایش اختصاصی سهمیه در فضای کاری (اولویت بالاتر از پلن)
            DB::table('core_workspace_features')->insert([
                'workspace_id' => $wsId,
                'feature' => 'max_listings',
                'enabled' => 1,
                'limit_value' => 25,
                'is_unlimited' => 0,
            ]);
            $entitlements->flushCache($wsId);
            $this->assertTrue($entitlements->withinQuota($ws, 'max_listings', 20, 5));

            // چرخه اشتراک: active -> grace -> read_only -> expired
            $ordId = DB::table('panel_orders')->insertGetId([
                'workspace_id' => $wsId,
                'status' => 'paid',
                'ends_at' => now()->addDays(5),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->assertSame('active', $entitlements->subscriptionStatus($ws)['status']);

            DB::table('panel_orders')->where('id', $ordId)->update(['ends_at' => now()->subDay()]);
            $this->assertSame('grace', $entitlements->subscriptionStatus($ws)['status']);

            DB::table('panel_orders')->where('id', $ordId)->update(['ends_at' => now()->subDays(5)]);
            $this->assertSame('read_only', $entitlements->subscriptionStatus($ws)['status']);

            DB::table('panel_orders')->where('id', $ordId)->update(['ends_at' => now()->subDays(15)]);
            $this->assertSame('expired', $entitlements->subscriptionStatus($ws)['status']);
        } finally {
            if ($ordId) {
                DB::table('panel_orders')->where('id', $ordId)->delete();
            }
            DB::table('core_workspace_features')->where('workspace_id', $wsId)->delete();
            DB::table('core_workspaces')->where('id', $wsId)->delete();
            DB::table('core_plan_features')->where('plan_id', $planId)->delete();
            DB::table('core_plans')->where('id', $planId)->delete();
        }
    }

    public function test_sms_manager_notification_center_and_expiry_command(): void
    {
        /** @var \App\Modules\Notifications\Services\SmsManager $sms */
        $sms = app(\Sazeh\Core\Sms\SmsGateway::class);
        $this->assertInstanceOf(\App\Modules\Notifications\Services\SmsManager::class, $sms);

        $this->assertSame('09123456789', $sms->normalizeMobile('+98 912-345-6789'));
        $this->assertSame('09123456789', $sms->normalizeMobile('۰۹۱۲۳۴۵۶۷۸۹'));

        /** @var \App\Modules\Notifications\Services\NotificationService $notifications */
        $notifications = app(\App\Modules\Notifications\Services\NotificationService::class);
        $notifications->ensureSchema();

        $userId = DB::table('users')->insertGetId([
            'name' => 'کاربر اعلان تست',
            'mobile' => '09' . random_int(100000000, 999999999),
            'password' => bcrypt('Secret#12345'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $res = $notifications->notifyUser(
                $userId,
                'test.notification',
                'عنوان تست اعلان',
                'متن اعلان و پیامک آزمایشی',
                ['channels' => ['in_app', 'sms'], 'force' => true]
            );

            $this->assertTrue((bool) ($res['in_app']['ok'] ?? false));
            $this->assertTrue((bool) ($res['sms']['ok'] ?? false));
            $this->assertSame(1, $notifications->unreadCountForUser($userId));

            $item = $notifications->forUser($userId, 5)->first();
            $this->assertNotNull($item);
            $this->assertTrue($notifications->markAsRead((int) $item->id, $userId));
            $this->assertSame(0, $notifications->unreadCountForUser($userId));

            $this->artisan('sazeh:subscriptions:notify-expiring', ['--days' => 3])->assertExitCode(0);
        } finally {
            DB::table('core_notification_logs')->where('user_id', $userId)->delete();
            DB::table('users')->where('id', $userId)->delete();
        }
    }

    public function test_domain_plugin_settings_merge_and_home_resolver(): void
    {
        /** @var \Sazeh\Core\Plugins\DomainPluginRegistry $registry */
        $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);

        $plugin = new class implements \Sazeh\Core\Contracts\DomainPluginContract {
            public function key(): string { return 'pilot_test_domain'; }
            public function supportedModes(): array { return ['saas_multi_tenant', 'marketplace']; }
            public function homeRoute(): ?string { return 'sazeh.login'; }
            public function settingsSchema(): array {
                return [
                    'label' => 'تنظیمات افزونه تست پایلوت',
                    'fields' => [
                        'enabled' => ['label' => 'فعال', 'type' => 'toggle', 'default' => true],
                    ],
                ];
            }
            public function publicActorRoles(): array { return ['buyer']; }
            public function billableFeatures(): array { return ['pilot_quota' => 'سهمیه تست']; }
            public function payableTypes(): array { return ['pilot_order' => 'سفارش تست']; }
            public function domainEvents(): array { return ['pilot.created']; }
        };

        $prevGroups = config('platform-config.groups');
        try {
            $registry->register($plugin);
            \Saas\PlatformConfig\PlatformConfigServiceProvider::syncPluginsToPlatformConfig();

            $mergedGroup = config('platform-config.groups.plugin_pilot_test_domain');
            $this->assertIsArray($mergedGroup);
            $this->assertSame('تنظیمات افزونه تست پایلوت', $mergedGroup['label'] ?? null);

            $homeOpts = config('platform-config.groups.operating_mode.fields.active_home_module.options', []);
            $this->assertArrayHasKey('plugin:pilot_test_domain', $homeOpts);

            /** @var \Sazeh\Core\Plugins\HomeResolverService $homeResolver */
            $homeResolver = app(\Sazeh\Core\Plugins\HomeResolverService::class);
            $this->assertNotEmpty($homeResolver->resolveUrl());

            // بررسی جدول core_plugin_manifests، غیرفعال‌سازی افزونه و واکنش روت ریشه (/)
            /** @var \Sazeh\Core\Plugins\PluginManifestService $manifests */
            $manifests = app(\Sazeh\Core\Plugins\PluginManifestService::class);
            $manifests->syncFromRegistry($registry);
            $this->assertTrue(Schema::hasTable('core_plugin_manifests'));
            $this->assertTrue($manifests->isActive('pilot_test_domain'));

            // هنگامی که افزونه فعال و دارای homeRoute باشد و حالت خودکار انتخاب شده باشد، روت '/' به آن هدایت می‌کند
            if ($homeResolver->activePlugin()?->key() === 'pilot_test_domain') {
                $this->get('/')->assertStatus(200);
            }

            // پس از غیرفعال‌سازی در core_plugin_manifests، افزونه از تنظیمات و ریشه حذف شده و صفحه فرود 200 برمی‌گردد
            $manifests->setActive('pilot_test_domain', false);
            $this->assertFalse($manifests->isActive('pilot_test_domain'));
            $this->assertArrayNotHasKey('pilot_test_domain', $registry->active());
            $this->assertNull(config('platform-config.groups.plugin_pilot_test_domain'));

            if ($homeResolver->configuredProviderKey() === 'auto_discovered_plugin'
                && $homeResolver->activePlugin() === null) {
                $this->get('/')->assertStatus(200);
            }
        } finally {
            $registry->unregister('pilot_test_domain');
            if (Schema::hasTable('core_plugin_manifests')) {
                DB::table('core_plugin_manifests')->where('plugin_key', 'pilot_test_domain')->delete();
            }
            if (app()->bound(\Sazeh\Core\Plugins\PluginManifestService::class)) {
                app(\Sazeh\Core\Plugins\PluginManifestService::class)->flushCache();
            }
            config(['platform-config.groups' => $prevGroups]);
        }
    }

    public function test_make_plugin_command_generates_valid_scaffold_and_cleans_up(): void
    {
        $dir = base_path('app/Plugins/PilotScaffoldTmp');
        try {
            $this->artisan('sazeh:make-plugin', [
                'name' => 'PilotScaffoldTmp',
                '--title' => 'تست ژنراتور افزونه',
                '--force' => true,
            ])->assertExitCode(0);

            $this->assertFileExists($dir . '/PilotScaffoldTmpPlugin.php');
            $this->assertFileExists($dir . '/PilotScaffoldTmpServiceProvider.php');
            $this->assertFileExists($dir . '/Models/SamplePayableItem.php');
            $this->assertFileExists($dir . '/Http/Controllers/PilotScaffoldTmpController.php');
            $this->assertFileExists($dir . '/routes.php');
            $this->assertFileExists($dir . '/views/home.blade.php');
            $this->assertFileExists($dir . '/views/workspace.blade.php');

            require_once $dir . '/PilotScaffoldTmpPlugin.php';
            require_once $dir . '/Models/SamplePayableItem.php';

            $pluginObj = new \App\Plugins\PilotScaffoldTmp\PilotScaffoldTmpPlugin();
            $this->assertInstanceOf(\Sazeh\Core\Contracts\DomainPluginContract::class, $pluginObj);
            $this->assertSame('pilot_scaffold_tmp', $pluginObj->key());

            $payableObj = new \App\Plugins\PilotScaffoldTmp\Models\SamplePayableItem('tmp-1', null, null, 25000);
            $this->assertInstanceOf(\Sazeh\Core\Contracts\PayableContract::class, $payableObj);
            $this->assertSame(25000, $payableObj->grossAmountMinor());
        } finally {
            if (is_dir($dir)) {
                \Illuminate\Support\Facades\File::deleteDirectory($dir);
            }
        }
    }

    public function test_seo_manager_dynamic_sitemap_robots_and_noindex_headers(): void
    {
        /** @var \Sazeh\Core\Seo\SeoManager $seo */
        $seo = app(\Sazeh\Core\Seo\SeoManager::class);
        $this->assertTrue($seo->isPrivatePath('admin/platform-config'));
        $this->assertTrue($seo->isPrivatePath('panel/members'));
        $this->assertTrue($seo->isPrivatePath('login'));
        $this->assertFalse($seo->isPrivatePath('p/real-estate'));

        /** @var \Sazeh\Core\Seo\SitemapRegistry $sitemap */
        $sitemap = app(\Sazeh\Core\Seo\SitemapRegistry::class);
        $sitemap->registerProvider('pilot_seo_test', static fn () => [
            ['loc' => url('/p/pilot-seo-sample'), 'changefreq' => 'daily', 'priority' => '0.8'],
        ]);

        // بررسی هدر noindex روی صفحات خصوصی احراز هویت
        $loginResp = $this->get('/login');
        $loginResp->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // بررسی خروجی کنترلر robots.txt و sitemap.xml (مستقل از وجود فایل استاتیک public/robots.txt)
        $prevIndexing = null;
        $prevSitemap = null;
        $hadIndexingRow = false;
        $hadSitemapRow = false;
        try {
            if (Schema::hasTable('platform_settings')) {
                $existingIdx = DB::table('platform_settings')
                    ->where('scope', 'platform')->whereNull('scope_id')
                    ->where('group_name', 'storage')->where('setting_key', 'allow_indexing')
                    ->first();
                $hadIndexingRow = $existingIdx !== null;
                $prevIndexing = $existingIdx?->setting_value;

                $existingMap = DB::table('platform_settings')
                    ->where('scope', 'platform')->whereNull('scope_id')
                    ->where('group_name', 'storage')->where('setting_key', 'auto_sitemap')
                    ->first();
                $hadSitemapRow = $existingMap !== null;
                $prevSitemap = $existingMap?->setting_value;

                /** @var \Saas\PlatformConfig\Services\SettingsService $settingsSvc */
                $settingsSvc = app(\Saas\PlatformConfig\Services\SettingsService::class);
                $settingsSvc->set('storage', 'allow_indexing', true, \Saas\PlatformConfig\Enums\SettingType::BOOLEAN);
                $settingsSvc->set('storage', 'auto_sitemap', true, \Saas\PlatformConfig\Enums\SettingType::BOOLEAN);

                $robotsResp = $this->get(route('sazeh.seo.robots'));
                $robotsResp->assertStatus(200);
                $robotsResp->assertSee('Allow: /', false);
                $robotsResp->assertSee('Disallow: /admin', false);
                $robotsResp->assertSee('Sitemap:', false);

                $mapResp = $this->get(route('sazeh.seo.sitemap'));
                $mapResp->assertStatus(200);
                $mapResp->assertSee('<urlset', false);
                $mapResp->assertSee('/p/pilot-seo-sample', false);

                // بررسی تاثیر خاموش کردن allow_indexing
                $settingsSvc->set('storage', 'allow_indexing', false, \Saas\PlatformConfig\Enums\SettingType::BOOLEAN);
                $robotsOff = $this->get(route('sazeh.seo.robots'));
                $robotsOff->assertStatus(200);
                $robotsOff->assertSee('Disallow: /', false);
                $this->get(route('sazeh.seo.sitemap'))->assertStatus(404);
            }
        } finally {
            if (Schema::hasTable('platform_settings')) {
                if ($hadIndexingRow) {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')->whereNull('scope_id')
                        ->where('group_name', 'storage')->where('setting_key', 'allow_indexing')
                        ->update(['setting_value' => $prevIndexing]);
                } else {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')->whereNull('scope_id')
                        ->where('group_name', 'storage')->where('setting_key', 'allow_indexing')
                        ->delete();
                }
                if ($hadSitemapRow) {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')->whereNull('scope_id')
                        ->where('group_name', 'storage')->where('setting_key', 'auto_sitemap')
                        ->update(['setting_value' => $prevSitemap]);
                } else {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')->whereNull('scope_id')
                        ->where('group_name', 'storage')->where('setting_key', 'auto_sitemap')
                        ->delete();
                }
                $cachePrefix = config('platform-config.cache_prefix', 'saas_platform_config');
                \Illuminate\Support\Facades\Cache::forget("{$cachePrefix}:platform:global:storage:allow_indexing");
                \Illuminate\Support\Facades\Cache::forget("{$cachePrefix}:platform:global:storage:auto_sitemap");
            }
        }
    }

    public function test_coupon_controller_parses_jalali_start_and_expiry_dates(): void
    {
        /** @var \App\Modules\Panels\Services\CouponService $coupons */
        $coupons = app(\App\Modules\Panels\Services\CouponService::class);
        $coupons->ensureSchema();

        $code = 'JTEST' . random_int(100, 999);
        try {
            $resp = $this->withoutMiddleware()->post(route('admin.coupons.store'), [
                'code' => $code,
                'title' => 'تست تاریخ شمسی',
                'type' => 'percent',
                'value' => 15,
                'starts_at' => '۱۴۰۵/۰۹/۱۱ ۱۲:۰۰',
                'ends_at' => '1405/09/30 23:59',
            ]);
            $resp->assertRedirect();
            $resp->assertSessionHasNoErrors();

            $row = DB::table('core_coupons')->where('code', $code)->first();
            $this->assertNotNull($row);
            $this->assertStringStartsWith('2026-12-02', (string) $row->starts_at);
            $this->assertStringStartsWith('2026-12-21', (string) $row->ends_at);

            $badResp = $this->withoutMiddleware()->post(route('admin.coupons.store'), [
                'code' => $code . 'BAD',
                'title' => 'تاریخ نامعتبر',
                'type' => 'percent',
                'value' => 10,
                'starts_at' => '1405/12/30 10:00',
            ]);
            $badResp->assertSessionHasErrors(['starts_at']);
        } finally {
            DB::table('core_coupons')->whereIn('code', [$code, $code . 'BAD'])->delete();
        }
    }

    // =========================================================================
    // تست‌های ۸ گانه تضمین کیفیت معماری (Architecture Quality Gate Tests)
    // =========================================================================

    public function test_arch_1_tenant_isolation_blocks_read_write_delete_and_url_tampering(): void
    {
        if (! Schema::hasTable('arch_tenant_records')) {
            Schema::create('arch_tenant_records', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title', 160);
                $table->timestamps();
            });
        }

        $modelClass = new class extends \Illuminate\Database\Eloquent\Model {
            use \Sazeh\Core\Tenancy\Concerns\BelongsToWorkspace;

            protected $table = 'arch_tenant_records';
            protected $fillable = ['workspace_id', 'title'];
        };

        $wsA = DB::table('core_workspaces')->insertGetId([
            'name' => 'مستأجر الف ' . Str::random(4),
            'slug' => 'tenant-a-' . Str::lower(Str::random(6)),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $wsB = DB::table('core_workspaces')->insertGetId([
            'name' => 'مستأجر ب ' . Str::random(4),
            'slug' => 'tenant-b-' . Str::lower(Str::random(6)),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $recAId = DB::table('arch_tenant_records')->insertGetId([
                'workspace_id' => $wsA,
                'title' => 'پرونده محرمانه الف',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $recBId = DB::table('arch_tenant_records')->insertGetId([
                'workspace_id' => $wsB,
                'title' => 'پرونده محرمانه ب',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // شبیه‌سازی نشست فعال در فضای کاری مستأجر الف
            app()->instance('sazeh.tenancy.test_workspace_id', $wsA);

            // ۱. مشتری A نمی‌تواند اطلاعات مشتری B را بخواند (Global Scope + IDOR URL Tampering)
            $visible = $modelClass::query()->pluck('id')->all();
            $this->assertContains($recAId, $visible);
            $this->assertNotContains($recBId, $visible);
            $this->assertNull($modelClass::query()->find($recBId));

            // بررسی گارد صریح مالکیت روی مدل لودشده بدون اسکوپ (مثل تغییر ID در URL)
            $rawB = $modelClass::query()->withoutGlobalScope('workspace')->findOrFail($recBId);
            $readBlocked = false;
            try {
                $rawB->assertOwnedByCurrentWorkspace();
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $readBlocked = $e->getStatusCode() === 403;
            }
            $this->assertTrue($readBlocked);

            // ۲. مشتری A نمی‌تواند به اسم مشتری B رکورد بسازد
            $createBlocked = false;
            try {
                $modelClass::query()->create(['workspace_id' => $wsB, 'title' => 'تزریق به مستأجر ب']);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $createBlocked = $e->getStatusCode() === 403;
            }
            $this->assertTrue($createBlocked);

            // ۳. مشتری A نمی‌تواند رکورد مشتری B را ویرایش کند
            $updateBlocked = false;
            try {
                $rawB->update(['title' => 'ویرایش غیرمجاز']);
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $updateBlocked = $e->getStatusCode() === 403;
            }
            $this->assertTrue($updateBlocked);

            // ۴. مشتری A نمی‌تواند رکورد مشتری B را حذف کند
            $deleteBlocked = false;
            try {
                $rawB->delete();
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $deleteBlocked = $e->getStatusCode() === 403;
            }
            $this->assertTrue($deleteBlocked);
            $this->assertDatabaseHas('arch_tenant_records', ['id' => $recBId, 'title' => 'پرونده محرمانه ب']);
        } finally {
            app()->forgetInstance('sazeh.tenancy.test_workspace_id');
            Schema::dropIfExists('arch_tenant_records');
            DB::table('core_workspaces')->whereIn('id', [$wsA, $wsB])->delete();
        }
    }

    public function test_arch_2_permission_rbac_and_api_guard_block_unauthorized_access(): void
    {
        $userId = DB::table('users')->insertGetId([
            'name' => 'کاربر عادی بدون مجوز',
            'email' => 'noperm_' . Str::lower(Str::random(6)) . '@example.test',
            'password' => Hash::make('Secret@12345'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $user = User::query()->findOrFail($userId);

            // ۱. درخواست مهمان نباید به صفحات مدیریت و API مدیریتی دسترسی داشته باشد
            $this->get(route('admin.license.index'))->assertRedirect();
            $this->assertContains($this->get(route('api.v1.plugins.index'))->getStatusCode(), [302, 401, 403]);

            // ۲. کاربر لاگین‌شده بدون کانتکست و نقش پلتفرمی توسط EnsureContext / گارد دسترسی مسدود می‌شود (302 یا 403)
            $respAdmin = $this->actingAs($user)->get(route('admin.license.index'));
            $this->assertContains(
                $respAdmin->getStatusCode(),
                [302, 403],
                $respAdmin->exception ? ('Unexpected ' . get_class($respAdmin->exception) . ': ' . $respAdmin->exception->getMessage() . ' at ' . $respAdmin->exception->getFile() . ':' . $respAdmin->exception->getLine()) : ''
            );
            $respApi = $this->actingAs($user)->get(route('api.v1.plugins.index'));
            $this->assertContains(
                $respApi->getStatusCode(),
                [302, 403],
                $respApi->exception ? ('Unexpected ' . get_class($respApi->exception) . ': ' . $respApi->exception->getMessage() . ' at ' . $respApi->exception->getFile() . ':' . $respApi->exception->getLine()) : ''
            );

            // ۳. بررسی صریح لایه RBAC (sazeh.can:platform-config.view) پس از عبور از EnsureContext: باید دقیقاً 403 برگرداند
            $this->withoutMiddleware([\Sazeh\Core\Http\Middleware\EnsureContext::class]);
            $this->actingAs($user)->get(route('admin.license.index'))->assertStatus(403);
            $this->actingAs($user)->get(route('api.v1.plugins.index'))->assertStatus(403);

            // نقطه پایانی سلامت سرویس (v1) باید همیشه قابل دسترس و دارای ساختار استاندارد باشد
            $health = $this->getJson(route('api.v1.health'));
            $health->assertStatus(200);
            $health->assertJsonStructure(['ok', 'status', 'api_version', 'core_version', 'checks' => ['database', 'cache']]);
        } finally {
            DB::table('users')->where('id', $userId)->delete();
        }
    }

    public function test_arch_3_plugin_activation_preserves_data_and_updates_manifest(): void
    {
        /** @var \Sazeh\Core\Plugins\PluginManifestService $manifests */
        $manifests = app(\Sazeh\Core\Plugins\PluginManifestService::class);
        $manifests->ensureSchema();

        $key = 'arch_preserve_' . Str::lower(Str::random(5));
        $tbl = $key . '_data';

        try {
            Schema::create($tbl, function (Blueprint $table): void {
                $table->id();
                $table->string('note');
            });
            $rowId = DB::table($tbl)->insertGetId(['note' => 'داده حیاتی باید حفظ شود']);

            $manifests->setActive($key, true);
            $this->assertTrue($manifests->isActive($key));

            $manifests->setActive($key, false);
            $this->assertFalse($manifests->isActive($key));
            // غیرفعال‌سازی افزونه هرگز نباید داده‌ها یا جدول افزونه را حذف کند
            $this->assertTrue(Schema::hasTable($tbl));
            $this->assertSame('داده حیاتی باید حفظ شود', DB::table($tbl)->where('id', $rowId)->value('note'));
        } finally {
            Schema::dropIfExists($tbl);
            DB::table('core_plugin_manifests')->where('plugin_key', $key)->delete();
            $manifests->flushCache();
        }
    }

    public function test_arch_4_plugin_dependency_and_core_version_check(): void
    {
        /** @var \Sazeh\Core\Plugins\DomainPluginRegistry $registry */
        $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);
        /** @var \Sazeh\Core\Plugins\PluginManifestService $manifests */
        $manifests = app(\Sazeh\Core\Plugins\PluginManifestService::class);
        $manifests->ensureSchema();

        $baseKey = 'arch_base_' . Str::lower(Str::random(4));
        $childKey = 'arch_child_' . Str::lower(Str::random(4));
        $badCoreKey = 'arch_future_' . Str::lower(Str::random(4));

        $basePlugin = new class($baseKey) implements \Sazeh\Core\Contracts\ManifestAwarePluginContract {
            public function __construct(private string $k) {}
            public function key(): string { return $this->k; }
            public function supportedModes(): array { return ['saas_multi_tenant']; }
            public function homeRoute(): ?string { return null; }
            public function settingsSchema(): array { return ['label' => 'پایه']; }
            public function publicActorRoles(): array { return []; }
            public function billableFeatures(): array { return []; }
            public function payableTypes(): array { return []; }
            public function domainEvents(): array { return []; }
            public function version(): string { return '1.0.0'; }
            public function minCoreVersion(): string { return '1.0.0'; }
            public function dependencies(): array { return []; }
            public function manifest(): array { return ['id' => $this->k, 'version' => '1.0.0', 'min_core_version' => '1.0.0', 'dependencies' => []]; }
        };

        $childPlugin = new class($childKey, $baseKey) implements \Sazeh\Core\Contracts\ManifestAwarePluginContract {
            public function __construct(private string $k, private string $dep) {}
            public function key(): string { return $this->k; }
            public function supportedModes(): array { return ['saas_multi_tenant']; }
            public function homeRoute(): ?string { return null; }
            public function settingsSchema(): array { return ['label' => 'فرزند']; }
            public function publicActorRoles(): array { return []; }
            public function billableFeatures(): array { return []; }
            public function payableTypes(): array { return []; }
            public function domainEvents(): array { return []; }
            public function version(): string { return '1.0.0'; }
            public function minCoreVersion(): string { return '1.0.0'; }
            public function dependencies(): array { return [$this->dep]; }
            public function manifest(): array { return ['id' => $this->k, 'version' => '1.0.0', 'min_core_version' => '1.0.0', 'dependencies' => [$this->dep]]; }
        };

        $futurePlugin = new class($badCoreKey) implements \Sazeh\Core\Contracts\ManifestAwarePluginContract {
            public function __construct(private string $k) {}
            public function key(): string { return $this->k; }
            public function supportedModes(): array { return ['saas_multi_tenant']; }
            public function homeRoute(): ?string { return null; }
            public function settingsSchema(): array { return ['label' => 'آینده']; }
            public function publicActorRoles(): array { return []; }
            public function billableFeatures(): array { return []; }
            public function payableTypes(): array { return []; }
            public function domainEvents(): array { return []; }
            public function version(): string { return '2.0.0'; }
            public function minCoreVersion(): string { return '9.9.9'; }
            public function dependencies(): array { return []; }
            public function manifest(): array { return ['id' => $this->k, 'version' => '2.0.0', 'min_core_version' => '9.9.9', 'dependencies' => []]; }
        };

        try {
            $registry->register($childPlugin);
            $registry->register($futurePlugin);

            // ۱. پیش‌نیاز اصلاً ثبت نشده است
            $missing = $manifests->checkDependencies($childKey, $registry);
            $this->assertFalse($missing['ok']);
            $this->assertContains($baseKey, $missing['missing']);

            // ۲. پیش‌نیاز ثبت شده ولی غیرفعال است
            $registry->register($basePlugin);
            $manifests->setActive($baseKey, false);
            $inactive = $manifests->checkDependencies($childKey, $registry);
            $this->assertFalse($inactive['ok']);
            $this->assertContains($baseKey, $inactive['inactive']);

            // ۳. پس از فعال‌سازی پیش‌نیاز، بررسی موفق می‌شود و dependentsOf مانع غیرفعال‌سازی پایه خواهد شد
            $manifests->setActive($baseKey, true);
            $manifests->syncFromRegistry($registry);
            $ok = $manifests->checkDependencies($childKey, $registry);
            $this->assertTrue($ok['ok']);
            $this->assertContains($childKey, $manifests->dependentsOf($baseKey));

            // ۴. ناسازگاری حداقل نسخه هسته تشخیص داده می‌شود
            $coreFail = $manifests->checkDependencies($badCoreKey, $registry);
            $this->assertFalse($coreFail['ok']);
            $this->assertSame('9.9.9', $coreFail['core_incompatible']);
        } finally {
            DB::table('core_plugin_manifests')->whereIn('plugin_key', [$baseKey, $childKey, $badCoreKey])->delete();
            $manifests->flushCache();
        }
    }

    public function test_arch_5_payment_and_event_bus_idempotency_guards_against_replay(): void
    {
        /** @var \Sazeh\Core\Events\EventBusService $bus */
        $bus = app(\Sazeh\Core\Events\EventBusService::class);
        $bus->ensureSchema();

        $txKey = 'idem-tx-' . Str::lower(Str::random(8));
        $counter = 0;

        try {
            $first = $bus->consumeOnce(
                \Sazeh\Core\Events\EventBusService::PAYMENT_SUCCEEDED,
                'arch_test_listener',
                $txKey,
                function () use (&$counter): void {
                    $counter++;
                },
                ['amount' => 150000]
            );

            $second = $bus->consumeOnce(
                \Sazeh\Core\Events\EventBusService::PAYMENT_SUCCEEDED,
                'arch_test_listener',
                $txKey,
                function () use (&$counter): void {
                    $counter++;
                },
                ['amount' => 150000]
            );

            // شنونده دوم با نام متفاوت می‌تواند همان رویداد را یک بار مستقل مصرف کند
            $otherListener = $bus->consumeOnce(
                \Sazeh\Core\Events\EventBusService::PAYMENT_SUCCEEDED,
                'arch_other_listener',
                $txKey,
                function () use (&$counter): void {
                    $counter += 10;
                },
                ['amount' => 150000]
            );

            $this->assertTrue($first);
            $this->assertFalse($second);
            $this->assertTrue($otherListener);
            $this->assertSame(11, $counter);
            $this->assertTrue($bus->hasProcessed(\Sazeh\Core\Events\EventBusService::PAYMENT_SUCCEEDED, 'arch_test_listener', $txKey));
        } finally {
            DB::table('core_event_deliveries')->where('idempotency_key', $txKey)->delete();
        }
    }

    public function test_arch_6_subscription_expiration_grace_readonly_and_expired_cycle(): void
    {
        if (! Schema::hasTable('panel_orders')) {
            Schema::create('panel_orders', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('workspace_id');
                $table->string('status', 32)->default('pending');
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
            });
        }

        config(['sazeh.subscriptions.grace_days' => 2]);
        config(['sazeh.subscriptions.read_only_days' => 5]);

        /** @var \Sazeh\Core\Billing\EntitlementService $entitlements */
        $entitlements = app(\Sazeh\Core\Billing\EntitlementService::class);
        $wsId = DB::table('core_workspaces')->insertGetId([
            'name' => 'فضای تست انقضا ' . Str::random(4),
            'slug' => 'exp-ws-' . Str::lower(Str::random(6)),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ordId = DB::table('panel_orders')->insertGetId([
            'workspace_id' => $wsId,
            'status' => 'paid',
            'ends_at' => now()->subDays(4),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $ws = \Sazeh\Core\Models\Workspace::findOrFail($wsId);
            $ro = $entitlements->subscriptionStatus($ws);
            $this->assertSame('read_only', $ro['status']);
            $this->assertFalse($ro['active']);

            DB::table('panel_orders')->where('id', $ordId)->update(['ends_at' => now()->subDays(10)]);
            $exp = $entitlements->subscriptionStatus($ws);
            $this->assertSame('expired', $exp['status']);
            $this->assertFalse($exp['active']);
        } finally {
            DB::table('panel_orders')->where('id', $ordId)->delete();
            DB::table('core_workspaces')->where('id', $wsId)->delete();
        }
    }

    public function test_arch_7_license_lifecycle_offline_grace_transfer_and_hmac_signature(): void
    {
        /** @var \App\Modules\Licensing\Services\LicenseManagerService $mgr */
        $mgr = app(\App\Modules\Licensing\Services\LicenseManagerService::class);
        $mgr->ensureSchema();

        $lic = $mgr->issueLicense([
            'holder_name' => 'تست لایسنس آفلاین',
            'max_installations' => 1,
            'offline_grace_days' => 7,
            'validity_days' => 365,
        ]);

        try {
            // فعال‌سازی دستگاه ۱ و دریافت پاسخ امضاشده
            $act1 = $mgr->activate($lic->license_key, 'machine-fp-001', ['domain' => 'client1.test']);
            $this->assertTrue($act1['ok']);
            $this->assertTrue($mgr->verifySignedResponse($act1['signed']));

            // دستکاری پاسخ امضاشده باید بلافاصله رد شود
            $tampered = $act1['signed'];
            $tampered['offline_grace_days'] = 999;
            $this->assertFalse($mgr->verifySignedResponse($tampered));
            $this->assertSame('invalid_signature', $mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-001', $tampered)['status']);

            // دستگاه دوم در سقف ۱ نصب مسدود می‌شود
            $act2Blocked = $mgr->activate($lic->license_key, 'machine-fp-002');
            $this->assertFalse($act2Blocked['ok']);
            $this->assertSame('limit_exceeded', $act2Blocked['status']);

            // مهلت آفلاین در روز ۳ معتبر و در روز ۱۰ منقضی است
            $withinGrace = $mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-001', $act1['signed'], now()->addDays(3));
            $this->assertTrue($withinGrace['ok']);
            $this->assertSame('offline_grace', $withinGrace['status']);

            $afterGrace = $mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-001', $act1['signed'], now()->addDays(10));
            $this->assertFalse($afterGrace['ok']);
            $this->assertSame('offline_expired', $afterGrace['status']);

            // انتقال لایسنس به دستگاه ۲ و تعلیق/تمدید
            $transferred = $mgr->transfer($lic->license_key, 'machine-fp-001', 'machine-fp-002', ['domain' => 'client2.test']);
            $this->assertTrue($transferred['ok']);
            $this->assertFalse($mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-001')['ok']);
            $this->assertTrue($mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-002')['ok']);

            $this->assertTrue($mgr->suspend($lic->license_key, 'تست تعلیق'));
            $this->assertFalse($mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-002')['ok']);

            $renewed = $mgr->renew($lic->license_key, 365);
            $this->assertTrue($renewed['ok']);
            $this->assertTrue($mgr->checkEffectiveStatus($lic->license_key, 'machine-fp-002')['ok']);
        } finally {
            DB::table('core_license_installations')->where('license_id', $lic->id)->delete();
            DB::table('core_licenses')->where('id', $lic->id)->delete();
        }
    }

    public function test_arch_8_upgrade_compatibility_with_existing_data_and_legacy_manifests(): void
    {
        /** @var \Sazeh\Core\Plugins\DomainPluginRegistry $registry */
        $registry = app(\Sazeh\Core\Plugins\DomainPluginRegistry::class);
        /** @var \Sazeh\Core\Plugins\PluginManifestService $manifests */
        $manifests = app(\Sazeh\Core\Plugins\PluginManifestService::class);
        $manifests->ensureSchema();

        $legacyKey = 'arch_legacy_' . Str::lower(Str::random(5));
        $legacyPlugin = new class($legacyKey) implements \Sazeh\Core\Contracts\DomainPluginContract {
            public function __construct(private string $k) {}
            public function key(): string { return $this->k; }
            public function supportedModes(): array { return ['saas_multi_tenant']; }
            public function homeRoute(): ?string { return null; }
            public function settingsSchema(): array { return ['label' => 'افزونه قدیمی سازگار']; }
            public function publicActorRoles(): array { return []; }
            public function billableFeatures(): array { return []; }
            public function payableTypes(): array { return []; }
            public function domainEvents(): array { return []; }
        };

        try {
            DB::table('core_plugin_manifests')->insert([
                'plugin_key' => $legacyKey,
                'name' => 'قدیمی',
                'version' => '0.9.0',
                'is_installed' => 1,
                'is_active' => 0,
                'installed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $registry->register($legacyPlugin);
            $manifests->syncFromRegistry($registry);

            // همگام‌سازی نسخه جدید نباید وضعیت غیرفعال قبلی مدیر کل را بازنویسی کند
            $this->assertFalse($manifests->isActive($legacyKey));
            $resolved = $manifests->resolveManifest($legacyPlugin);
            $this->assertSame('1.0.0', $resolved['min_core_version']);
            $this->assertSame([], $resolved['dependencies']);
        } finally {
            DB::table('core_plugin_manifests')->where('plugin_key', $legacyKey)->delete();
            $manifests->flushCache();
        }
    }

    public function test_arch_9_platform_owner_separate_two_factor_login_enforcement(): void
    {
        $this->assertTrue(Route::has('sazeh.platform.login'));
        $this->assertTrue(Route::has('sazeh.platform.login.verify'));
        $this->assertTrue(Route::has('sazeh.platform.login.code'));

        /** @var \Sazeh\Core\Seo\SeoManager $seo */
        $seo = app(\Sazeh\Core\Seo\SeoManager::class);
        $prefix = \App\Modules\Auth\Support\PlatformOwnerAuthService::loginPrefix();
        $this->assertTrue($seo->isPrivatePath($prefix . '/login'));

        $prevCaptchaConfig = config('sazeh.login.captcha');
        $prevOtpConfig = config('sazeh.login.otp');
        $prevPasswordConfig = config('sazeh.login.password');
        $prevEnforceTests = config('sazeh.platform_login.enforce_in_tests');
        $prevSmsDriver = config('sazeh.sms.driver');
        $prevSmsGateway = app()->bound(\Sazeh\Core\Sms\SmsGateway::class) ? app(\Sazeh\Core\Sms\SmsGateway::class) : null;
        if (class_exists(\Sazeh\Core\Sms\LogSmsGateway::class)) {
            $this->app->singleton(\Sazeh\Core\Sms\SmsGateway::class, \Sazeh\Core\Sms\LogSmsGateway::class);
        }
        $this->app->instance(\Sazeh\Core\Auth\OtpService::class, app(\Sazeh\Core\Auth\OtpService::class));

        $prevCaptchaRow = Schema::hasTable('platform_settings')
            ? DB::table('platform_settings')
                ->where('scope', 'platform')
                ->whereNull('scope_id')
                ->where('group_name', 'auth')
                ->where('setting_key', 'captcha_enabled')
                ->value('setting_value')
            : null;

        $roleId = DB::table('core_roles')->insertGetId([
            'panel' => 'platform',
            'workspace_id' => null,
            'scope_key' => 'platform',
            'key' => 'admin_' . Str::lower(Str::random(4)),
            'title' => 'مالک تست امنیتی',
            'grants_all' => 1,
            'is_system' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ownerMobile = '0912' . random_int(1000000, 9999999);
        $ownerEmail = 'owner_' . Str::lower(Str::random(6)) . '@example.test';
        $ownerId = DB::table('users')->insertGetId([
            'name' => 'مالک تست',
            'email' => $ownerEmail,
            'mobile' => $ownerMobile,
            'status' => 'active',
            'platform_role_id' => $roleId,
            'password' => Hash::make('OwnerStrong#2026'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $membershipId = DB::table('core_memberships')->insertGetId([
            'workspace_id' => 0,
            'user_id' => $ownerId,
            'role_id' => $roleId,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $regularEmail = 'regular_' . Str::lower(Str::random(6)) . '@example.test';
        $regularId = DB::table('users')->insertGetId([
            'name' => 'کاربر عادی',
            'email' => $regularEmail,
            'mobile' => '0913' . random_int(1000000, 9999999),
            'status' => 'active',
            'password' => Hash::make('UserPass#2026'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wsId = DB::table('core_workspaces')->insertGetId([
            'owner_id' => $regularId,
            'name' => 'فضای کاری عادی',
            'slug' => 'reg-ws-' . Str::lower(Str::random(5)),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wsRoleId = DB::table('core_roles')->insertGetId([
            'panel' => 'workspace',
            'workspace_id' => $wsId,
            'scope_key' => 'workspace:' . $wsId,
            'key' => 'owner',
            'title' => 'مدیر فضای کاری',
            'grants_all' => 1,
            'is_system' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wsMembershipId = DB::table('core_memberships')->insertGetId([
            'workspace_id' => $wsId,
            'user_id' => $regularId,
            'role_id' => $wsRoleId,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $assertStepRedirect = function ($resp, string $stepLabel, ?string $expectedUrl = null): void {
            $status = $resp->getStatusCode();
            $diag = '';
            if ($resp->exception) {
                $diag = get_class($resp->exception) . ': ' . $resp->exception->getMessage()
                    . ' at ' . $resp->exception->getFile() . ':' . $resp->exception->getLine();
            }
            $this->assertTrue(
                in_array($status, [201, 301, 302, 303, 307, 308], true),
                "[{$stepLabel}] Expected redirect, got HTTP {$status}. {$diag}"
            );
            if ($expectedUrl !== null) {
                $resp->assertRedirect($expectedUrl);
            }
        };

        try {
            config([
                'sazeh.login.captcha' => false,
                'sazeh.login.otp' => true,
                'sazeh.login.password' => true,
                'sazeh.sms.driver' => 'log',
                'sazeh.platform_login.enforce_in_tests' => true,
            ]);
            if (Schema::hasTable('platform_settings')) {
                DB::table('platform_settings')->updateOrInsert(
                    ['scope' => 'platform', 'scope_id' => null, 'group_name' => 'auth', 'setting_key' => 'captcha_enabled'],
                    ['setting_value' => '0', 'updated_at' => now(), 'created_at' => now()]
                );
            }

            // ۱. ورود مالک از مسیر عمومی /login باید مسدود شود و کاربر لاگین نشود
            $pubAttempt = $this->post(route('sazeh.login.password'), [
                'identifier' => $ownerEmail,
                'password' => 'OwnerStrong#2026',
            ]);
            $assertStepRedirect($pubAttempt, 'step-1-block-public-owner');
            $this->assertGuest();

            // ۲. ورود کاربر عادی از مسیر عمومی /login همچنان بدون تغییر مجاز است
            $regularUser = User::query()->findOrFail($regularId);
            $regAttempt = $this->post(route('sazeh.login.password'), [
                'identifier' => $regularEmail,
                'password' => 'UserPass#2026',
            ]);
            $assertStepRedirect($regAttempt, 'step-2-regular-user-login');
            $this->assertAuthenticatedAs($regularUser);
            $this->post('/logout');
            $this->assertGuest();

            // ۳. دسترسی به /admin با نشست فاقد تایید دوعاملی باید مسدود و به درگاه اختصاصی مالک هدایت شود
            $owner = User::query()->findOrFail($ownerId);
            $bypassAttempt = $this->actingAs($owner)->get(route('admin.license.index'));
            $assertStepRedirect($bypassAttempt, 'step-3-block-admin-without-2fa', route('sazeh.platform.login'));
            $this->assertGuest();

            // ۴. مرحله اول درگاه اختصاصی مالک (رمز عبور): هنوز Auth::login انجام نمی‌شود
            $step1 = $this->post(route('sazeh.platform.login.verify'), [
                'identifier' => $ownerEmail,
                'password' => 'OwnerStrong#2026',
            ]);
            $assertStepRedirect($step1, 'step-4-owner-password-stage', route('sazeh.platform.login'));
            $this->assertGuest();
            $this->assertTrue(session()->has(\App\Modules\Auth\Support\PlatformOwnerAuthService::SESSION_PENDING_KEY));

            // ۵. کد اشتباه در مرحله دوم نباید اجازه ورود بدهد
            $badStep2 = $this->post(route('sazeh.platform.login.code'), ['code' => '000000']);
            $assertStepRedirect($badStep2, 'step-5-owner-bad-otp', route('sazeh.platform.login'));
            $this->assertGuest();

            // ۶. کد صحیح در مرحله دوم باید مالک را با نشست دوعاملی معتبر وارد /admin کند
            /** @var \Sazeh\Core\Auth\OtpService $otpSvc */
            $otpSvc = app(\Sazeh\Core\Auth\OtpService::class);
            $issuedCode = method_exists($otpSvc, 'lastIssuedCode') ? $otpSvc->lastIssuedCode() : null;
            $this->assertNotEmpty($issuedCode);

            $goodStep2 = $this->post(route('sazeh.platform.login.code'), ['code' => $issuedCode]);
            $assertStepRedirect($goodStep2, 'step-6-owner-valid-otp');
            $this->assertAuthenticatedAs($owner);
            $this->assertTrue(
                \App\Modules\Auth\Support\PlatformOwnerAuthService::hasValidTwoFactorSession(request(), $owner)
            );
        } finally {
            if ($prevSmsGateway !== null) {
                $this->app->instance(\Sazeh\Core\Sms\SmsGateway::class, $prevSmsGateway);
            }
            config([
                'sazeh.login.captcha' => $prevCaptchaConfig,
                'sazeh.login.otp' => $prevOtpConfig,
                'sazeh.login.password' => $prevPasswordConfig,
                'sazeh.sms.driver' => $prevSmsDriver,
                'sazeh.platform_login.enforce_in_tests' => $prevEnforceTests,
            ]);
            if (Schema::hasTable('platform_settings')) {
                if ($prevCaptchaRow === null) {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')
                        ->whereNull('scope_id')
                        ->where('group_name', 'auth')
                        ->where('setting_key', 'captcha_enabled')
                        ->delete();
                } else {
                    DB::table('platform_settings')
                        ->where('scope', 'platform')
                        ->whereNull('scope_id')
                        ->where('group_name', 'auth')
                        ->where('setting_key', 'captcha_enabled')
                        ->update(['setting_value' => $prevCaptchaRow]);
                }
            }
            DB::table('core_memberships')->whereIn('id', [$membershipId, $wsMembershipId])->delete();
            DB::table('core_workspaces')->where('id', $wsId)->delete();
            DB::table('core_roles')->whereIn('id', [$roleId, $wsRoleId])->delete();
            DB::table('users')->whereIn('id', [$ownerId, $regularId])->delete();
        }
    }

    public function test_gateway_manager_connects_directly_to_payable_contract_and_panel_order(): void
    {
        $this->assertTrue(Route::has('panels.unified.callback'));
        $this->assertTrue(Route::has('panels.unified.mellat-redirect'));
        $this->assertTrue(Route::has('panels.unified.sandbox'));

        $gatewayContract = app(\Sazeh\Core\Contracts\PaymentGatewayContract::class);
        $this->assertInstanceOf(\Sazeh\Core\Contracts\PaymentGatewayContract::class, $gatewayContract);

        /** @var \App\Modules\Panels\Services\GatewayManager $gateways */
        $gateways = app(\App\Modules\Panels\Services\GatewayManager::class);
        /** @var \App\Modules\Panels\Services\CouponService $coupons */
        $coupons = app(\App\Modules\Panels\Services\CouponService::class);
        $coupons->ensureSchema();

        if (!Schema::hasTable('panel_definitions')) {
            Schema::create('panel_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('title');
                $table->text('description')->nullable();
                $table->unsignedBigInteger('price_monthly')->default(0);
                $table->unsignedBigInteger('price_yearly')->default(0);
                $table->integer('max_users')->default(5);
                $table->boolean('users_unlimited')->default(false);
                $table->integer('storage_mb')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort')->default(0);
                $table->unsignedBigInteger('core_plan_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->longText('addons')->nullable();
                $table->longText('addon_features')->nullable();
                $table->longText('month_discounts')->nullable();
                $table->longText('features')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            Schema::table('panel_definitions', function (Blueprint $table) {
                foreach ([
                    'description' => fn () => $table->text('description')->nullable(),
                    'storage_mb' => fn () => $table->integer('storage_mb')->nullable(),
                    'is_active' => fn () => $table->boolean('is_active')->default(true),
                    'sort' => fn () => $table->integer('sort')->default(0),
                    'core_plan_id' => fn () => $table->unsignedBigInteger('core_plan_id')->nullable(),
                    'created_by' => fn () => $table->unsignedBigInteger('created_by')->nullable(),
                    'addon_features' => fn () => $table->longText('addon_features')->nullable(),
                    'month_discounts' => fn () => $table->longText('month_discounts')->nullable(),
                    'features' => fn () => $table->longText('features')->nullable(),
                    'deleted_at' => fn () => $table->timestamp('deleted_at')->nullable(),
                ] as $col => $add) {
                    if (!Schema::hasColumn('panel_definitions', $col)) {
                        $add();
                    }
                }
            });
        }
        if (!Schema::hasTable('panel_orders')) {
            Schema::create('panel_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('panel_definition_id')->nullable();
                $table->unsignedBigInteger('core_plan_id')->nullable();
                $table->string('billing_cycle', 32)->default('monthly');
                $table->unsignedInteger('months_count')->default(1);
                $table->unsignedInteger('month_discount_pct')->default(0);
                $table->unsignedBigInteger('month_discount_amount')->default(0);
                $table->string('order_type', 32)->default('purchase');
                $table->unsignedBigInteger('base_amount')->default(0);
                $table->unsignedBigInteger('addons_amount')->default(0);
                $table->longText('selected_addons')->nullable();
                $table->unsignedInteger('extra_users_count')->default(0);
                $table->integer('effective_max_users')->nullable();
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('vat_amount')->default(0);
                $table->unsignedBigInteger('total_amount')->default(0);
                $table->string('currency', 16)->default('IRT');
                $table->string('status', 32)->default('pending');
                $table->string('invoice_number', 64)->nullable();
                $table->string('gateway', 64)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->longText('meta')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('panel_orders', function (Blueprint $table) {
                foreach ([
                    'user_id' => fn () => $table->unsignedBigInteger('user_id')->nullable(),
                    'panel_definition_id' => fn () => $table->unsignedBigInteger('panel_definition_id')->nullable(),
                    'core_plan_id' => fn () => $table->unsignedBigInteger('core_plan_id')->nullable(),
                    'billing_cycle' => fn () => $table->string('billing_cycle', 32)->default('monthly'),
                    'months_count' => fn () => $table->unsignedInteger('months_count')->default(1),
                    'month_discount_pct' => fn () => $table->unsignedInteger('month_discount_pct')->default(0),
                    'month_discount_amount' => fn () => $table->unsignedBigInteger('month_discount_amount')->default(0),
                    'order_type' => fn () => $table->string('order_type', 32)->default('purchase'),
                    'base_amount' => fn () => $table->unsignedBigInteger('base_amount')->default(0),
                    'addons_amount' => fn () => $table->unsignedBigInteger('addons_amount')->default(0),
                    'selected_addons' => fn () => $table->longText('selected_addons')->nullable(),
                    'extra_users_count' => fn () => $table->unsignedInteger('extra_users_count')->default(0),
                    'effective_max_users' => fn () => $table->integer('effective_max_users')->nullable(),
                    'discount_amount' => fn () => $table->unsignedBigInteger('discount_amount')->default(0),
                    'vat_amount' => fn () => $table->unsignedBigInteger('vat_amount')->default(0),
                    'total_amount' => fn () => $table->unsignedBigInteger('total_amount')->default(0),
                    'currency' => fn () => $table->string('currency', 16)->default('IRT'),
                    'invoice_number' => fn () => $table->string('invoice_number', 64)->nullable(),
                    'gateway' => fn () => $table->string('gateway', 64)->nullable(),
                    'starts_at' => fn () => $table->timestamp('starts_at')->nullable(),
                    'ends_at' => fn () => $table->timestamp('ends_at')->nullable(),
                ] as $col => $add) {
                    if (!Schema::hasColumn('panel_orders', $col)) {
                        $add();
                    }
                }
            });
        }
        if (!Schema::hasTable('panel_transactions')) {
            Schema::create('panel_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->unsignedBigInteger('workspace_id')->default(0);
                $table->unsignedBigInteger('user_id')->default(0);
                $table->string('gateway', 64);
                $table->string('authority', 190)->nullable();
                $table->string('ref_id', 190)->nullable();
                $table->unsignedBigInteger('amount')->default(0);
                $table->string('status', 32)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->longText('raw_response')->nullable();
                $table->timestamps();
            });
        }

        $buyerId = DB::table('users')->insertGetId([
            'name' => 'خریدار تست قرارداد',
            'email' => 'gw_' . Str::lower(Str::random(6)) . '@example.test',
            'mobile' => '0912' . random_int(1000000, 9999999),
            'password' => Hash::make('Secret@12345'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $wsId = DB::table('core_workspaces')->insertGetId([
            'owner_id' => $buyerId,
            'name' => 'فضای تست Gateway',
            'slug' => 'gw-ws-' . Str::lower(Str::random(5)),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('core_plans')->insertGetId([
            'code' => 'gw-plan-' . Str::lower(Str::random(4)),
            'title' => 'پلن اتصال درگاه',
            'storage_mb' => 750,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $panel = \App\Modules\Panels\Models\Panel::create([
            'code' => 'gw-pnl-' . Str::lower(Str::random(4)),
            'title' => 'پنل تست یکپارچه',
            'price_monthly' => 120000,
            'price_yearly' => 1200000,
            'max_users' => 12,
            'users_unlimited' => false,
            'storage_mb' => 750,
            'is_active' => true,
            'core_plan_id' => $planId,
        ]);

        $order = \App\Modules\Panels\Models\PanelOrder::create([
            'workspace_id' => $wsId,
            'user_id' => $buyerId,
            'panel_definition_id' => $panel->getKey(),
            'core_plan_id' => $planId,
            'billing_cycle' => 'monthly',
            'months_count' => 1,
            'order_type' => 'purchase',
            'base_amount' => 120000,
            'total_amount' => 120000,
            'status' => 'pending',
            'invoice_number' => 'INV-GW-' . Str::upper(Str::random(5)),
            'gateway' => 'sandbox',
        ]);

        $this->assertInstanceOf(\Sazeh\Core\Contracts\PayableContract::class, $order);

        $couponCode = 'GWP' . strtoupper(Str::random(5));
        DB::table('core_coupons')->insert([
            'code' => $couponCode,
            'title' => 'تخفیف ۲۵٪ تست درگاه',
            'type' => 'percent',
            'value' => 25,
            'max_discount_minor' => 0,
            'min_purchase_minor' => 10000,
            'max_uses' => 5,
            'used_count' => 0,
            'per_user_limit' => 2,
            'scope' => 'all',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $txUuid = null;
        try {
            $preview = $gateways->previewCouponForPayable($order, $couponCode);
            $this->assertTrue($preview['valid']);
            $this->assertSame(30000, $preview['discount_minor']);
            $this->assertSame(90000, $preview['final_amount_minor']);

            $start = $gateways->startPayable($order, [
                'gateway_driver' => 'sandbox',
                'promo_code' => $couponCode,
                'return_url' => '/panel/panels',
            ]);

            $this->assertTrue($start['ok']);
            $this->assertNotEmpty($start['redirect_url']);
            $txUuid = $start['transaction']->uuid;
            $this->assertSame(90000, (int) $start['transaction']->gateway_amount_minor);

            /** @var \App\Modules\Panels\Services\UnifiedCheckoutService $checkout */
            $checkout = app(\App\Modules\Panels\Services\UnifiedCheckoutService::class);
            $sig = $checkout->signUuid((string) $txUuid);

            // ارسال بازگشت به‌صورت POST بدون خطای CSRF (شبیه‌سازی درگاه‌های ملت/سامان)
            $resp = $this->post(route('panels.unified.callback', ['uuid' => $txUuid, 'sig' => $sig]), [
                'Status' => 'OK',
            ]);
            $resp->assertRedirect('/panel/panels');

            $freshOrder = $order->fresh();
            $this->assertSame('paid', $freshOrder->status);

            $wsStorage = DB::table('core_workspace_features')
                ->where('workspace_id', $wsId)
                ->where('feature', 'storage_mb')
                ->first();
            $this->assertNotNull($wsStorage);
            $this->assertSame(750, (int) $wsStorage->limit_value);

            // اطمینان از عدم مصرف دوباره کد تخفیف بین UnifiedCheckoutService و SubscriptionCheckoutService
            $couponRow = DB::table('core_coupons')->where('code', $couponCode)->first();
            $this->assertSame(1, (int) $couponRow->used_count);

            // تست verifyPayable مجدد (Idempotent) و refundPayable از طریق GatewayManager
            $reVerify = $gateways->verifyPayable((string) $txUuid, ['Status' => 'OK']);
            $this->assertTrue($reVerify['ok']);
            $this->assertTrue((bool) ($reVerify['already_paid'] ?? false));

            $refund = $gateways->refundPayable((string) $txUuid, 'استرداد تست GatewayManager', true);
            $this->assertTrue($refund['ok']);
            $this->assertSame(90000, $refund['refunded_amount_minor']);
        } finally {
            if ($txUuid) {
                DB::table('core_coupon_redemptions')->where('order_reference', $txUuid)->delete();
                DB::table('core_payable_transactions')->where('uuid', $txUuid)->delete();
            }
            DB::table('core_coupons')->where('code', $couponCode)->delete();
            DB::table('panel_transactions')->where('order_id', $order->getKey())->delete();
            DB::table('panel_orders')->where('id', $order->getKey())->delete();
            DB::table('panel_definitions')->where('id', $panel->getKey())->delete();
            DB::table('core_workspace_features')->where('workspace_id', $wsId)->delete();
            DB::table('core_workspaces')->where('id', $wsId)->delete();
            DB::table('core_plans')->where('id', $planId)->delete();
            DB::table('users')->where('id', $buyerId)->delete();
        }
    }

    public function test_audit_fixes_backup_job_plugin_quota_sitemap_and_coupons_modal(): void
    {
        // ۱) بررسی متد واقعی ایجاد بکاپ زمان‌بندی‌شده
        $this->assertTrue(method_exists(\App\Modules\Backup\Services\BackupService::class, 'createFullBackup'));
        $jobPath = base_path('app/Modules/Backup/Jobs/RunScheduledBackupJob.php');
        $this->assertFileExists($jobPath);
        $jobSrc = file_get_contents($jobPath) ?: '';
        $this->assertStringContainsString('createFullBackup', $jobSrc);
        $this->assertStringNotContainsString('createFullArchive', $jobSrc);

        // ۲) بررسی استفاده صحیح از SeatPolicy و GatewayManager در ژنراتور افزونه
        $makePluginSrc = file_get_contents(base_path('app/Modules/Plugins/Console/MakePluginCommand.php')) ?: '';
        $this->assertStringContainsString('SeatPolicy::of(20)', $makePluginSrc);
        $this->assertStringContainsString('startPayable(', $makePluginSrc);

        // ۳) بررسی حذف confirm مرورگر از لیست کدهای تخفیف
        $couponsView = file_get_contents(base_path('app/Modules/Panels/views/coupons/index.blade.php')) ?: '';
        $this->assertStringContainsString('data-confirm=', $couponsView);
        $this->assertStringNotContainsString('onsubmit="return confirm(', $couponsView);

        // ۴) بررسی نقشه سایت و مسیرهای قوانین/فروشگاه پلن‌ها
        /** @var \Sazeh\Core\Seo\SitemapRegistry $sitemap */
        $sitemap = app(\Sazeh\Core\Seo\SitemapRegistry::class);
        $urls = array_column($sitemap->collect(), 'loc');
        if (Route::has('auth.terms')) {
            $this->assertContains(route('auth.terms'), $urls);
        }
        if (Route::has('panels.subscribe.index')) {
            $this->assertContains(route('panels.subscribe.index'), $urls);
        }
    }

    public function test_full_and_customer_backup_include_and_restore_dedicated_plugin_sqlite_database(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('ZipArchive is not enabled.');
        }

        /** @var \Sazeh\Core\Plugins\PluginDatabaseManager $dbMgr */
        $dbMgr = app(\Sazeh\Core\Plugins\PluginDatabaseManager::class);
        /** @var \App\Modules\Backup\Services\BackupService $backup */
        $backup = app(\App\Modules\Backup\Services\BackupService::class);

        $pluginKey = 'test_bkp_plug';
        $connName = 'plugin_' . $pluginKey;
        $relSqlite = 'database/plugins/' . $pluginKey . '.sqlite';
        $absSqlite = base_path($relSqlite);
        $fullZipPath = null;
        $custZipPath = null;
        $custTmpDir = null;
        $restoreTmpSql = null;
        $userId = null;
        $otherUserId = null;
        $ws1Id = null;
        $ws2Id = null;

        try {
            if (!is_dir(dirname($absSqlite))) {
                @mkdir(dirname($absSqlite), 0755, true);
            }
            if (is_file($absSqlite)) {
                DB::disconnect($connName);
                DB::purge($connName);
                @unlink($absSqlite);
            }
            @touch($absSqlite);

            $saved = $dbMgr->saveConfig($pluginKey, [
                'mode' => 'dedicated',
                'driver' => 'sqlite',
                'sqlite_path' => $relSqlite,
            ], [], true);
            $this->assertTrue((bool) ($saved['ok'] ?? false), (string) ($saved['error'] ?? $saved['message'] ?? 'saveConfig failed'));

            Schema::connection($connName)->create('tbp_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->string('title');
            });

            $now = now();
            $userId = (int) DB::table('users')->insertGetId([
                'name' => 'Backup Test Owner',
                'email' => 'bkp_' . Str::lower(Str::random(8)) . '@example.test',
                'password' => Hash::make('Secret#12345'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $otherUserId = (int) DB::table('users')->insertGetId([
                'name' => 'Backup Test Other',
                'email' => 'bkp2_' . Str::lower(Str::random(8)) . '@example.test',
                'password' => Hash::make('Secret#12345'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $buildWsRow = static function (int $ownerId, string $name, string $slugPrefix) use ($now): array {
                $row = [
                    'owner_id' => $ownerId,
                    'name' => $name,
                    'slug' => $slugPrefix . '-' . Str::lower(Str::random(6)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (Schema::hasColumn('core_workspaces', 'uuid')) {
                    $row['uuid'] = (string) Str::uuid();
                }
                if (Schema::hasColumn('core_workspaces', 'type')) {
                    $row['type'] = 'business';
                }
                if (Schema::hasColumn('core_workspaces', 'status')) {
                    $row['status'] = 'active';
                }
                return $row;
            };
            $ws1Id = (int) DB::table('core_workspaces')->insertGetId($buildWsRow($userId, 'WS One', 'ws-one'));
            $ws2Id = (int) DB::table('core_workspaces')->insertGetId($buildWsRow($otherUserId, 'WS Two', 'ws-two'));

            DB::connection($connName)->table('tbp_items')->insert([
                ['workspace_id' => $ws1Id, 'title' => 'Alpha Item'],
                ['workspace_id' => $ws2Id, 'title' => 'Other Tenant Item'],
            ]);

            // ۱) بکاپ کامل ZIP باید دیتابیس اختصاصی پلاگین را خودکار شامل شود
            $full = $backup->createFullBackup('zip', false, true, $userId, false, true);
            $fullZipPath = $full['path'];
            $this->assertFileExists($fullZipPath);
            $this->assertGreaterThanOrEqual(1, (int) ($full['plugin_databases_count'] ?? 0));
            $this->assertSame('ok', $full['plugin_databases'][$pluginKey]['status'] ?? null);

            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($fullZipPath) === true);
            $manifestRaw = (string) $zip->getFromName('manifest.json');
            $sqlRaw = (string) $zip->getFromName("plugin-databases/{$pluginKey}/database.sql");
            $jsonRaw = (string) $zip->getFromName("plugin-databases/{$pluginKey}/data.json");
            $hasSqliteEntry = $zip->locateName("plugin-databases/{$pluginKey}/{$pluginKey}.sqlite") !== false;
            $zip->close();

            $manifest = json_decode($manifestRaw, true);
            $this->assertIsArray($manifest);
            $this->assertSame('ok', $manifest['plugin_databases'][$pluginKey]['status'] ?? null);
            $this->assertStringContainsString('Alpha Item', $sqlRaw);
            $this->assertStringContainsString('Alpha Item', $jsonRaw);
            $this->assertTrue($hasSqliteEntry);

            // ۲) بکاپ اختصاصی مشتری فقط رکوردهای فضای کاری خودش را از دیتابیس اختصاصی بگیرد
            $cust = $backup->createCustomerBackup($userId, $ws1Id, 'zip', $userId);
            $custZipPath = $cust['path'];
            $custTmpDir = $cust['temp_dir'] ?? null;
            $this->assertFileExists($custZipPath);

            $czip = new \ZipArchive();
            $this->assertTrue($czip->open($custZipPath) === true);
            $cPluginJson = (string) $czip->getFromName("plugin-databases/{$pluginKey}/customer-data.json");
            $cPluginSql = (string) $czip->getFromName("plugin-databases/{$pluginKey}/customer-data.sql");
            $czip->close();

            $this->assertStringContainsString('Alpha Item', $cPluginJson);
            $this->assertStringNotContainsString('Other Tenant Item', $cPluginJson);
            $this->assertStringContainsString('Alpha Item', $cPluginSql);

            // ۳) حذف داده‌های دیتابیس اختصاصی و بازیابی موفق با restorePluginDatabase
            DB::connection($connName)->table('tbp_items')->delete();
            $this->assertSame(0, (int) DB::connection($connName)->table('tbp_items')->count());

            $restoreTmpSql = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sazeh_tbp_' . bin2hex(random_bytes(4)) . '.sql';
            file_put_contents($restoreTmpSql, $sqlRaw);
            $restored = $backup->restorePluginDatabase($pluginKey, $restoreTmpSql, 'sql');
            $this->assertSame($pluginKey, $restored['plugin_key']);
            $this->assertSame(2, (int) DB::connection($connName)->table('tbp_items')->count());
        } finally {
            if ($restoreTmpSql && is_file($restoreTmpSql)) {
                @unlink($restoreTmpSql);
            }
            if ($fullZipPath && is_file($fullZipPath)) {
                @unlink($fullZipPath);
            }
            if ($custZipPath && is_file($custZipPath)) {
                @unlink($custZipPath);
            }
            if ($custTmpDir && is_dir($custTmpDir)) {
                $backup->removeDir($custTmpDir);
            }
            try {
                DB::disconnect($connName);
                DB::purge($connName);
            } catch (\Throwable) {
            }
            if (Schema::hasTable('platform_settings')) {
                DB::table('platform_settings')
                    ->where('group_name', 'plugin_databases')
                    ->where('setting_key', $pluginKey)
                    ->delete();
            }
            if ($ws1Id) {
                DB::table('core_workspaces')->where('id', $ws1Id)->delete();
            }
            if ($ws2Id) {
                DB::table('core_workspaces')->where('id', $ws2Id)->delete();
            }
            if ($userId) {
                DB::table('users')->where('id', $userId)->delete();
            }
            if ($otherUserId) {
                DB::table('users')->where('id', $otherUserId)->delete();
            }
            if (is_file($absSqlite)) {
                @unlink($absSqlite);
            }
            foreach (['-wal', '-shm'] as $sfx) {
                if (is_file($absSqlite . $sfx)) {
                    @unlink($absSqlite . $sfx);
                }
            }
        }
    }

    public function test_role_start_page_service_persists_and_prioritizes_exact_role(): void
    {
        if (! Schema::hasTable('platform_settings')) {
            $this->markTestSkipped('platform_settings table missing in this test schema.');
        }

        $svc = app(\Sazeh\Core\Auth\RoleStartPageService::class);
        $tplScope = 'workspace:test_agent_role';
        $exactScope = 'role:999881';

        try {
            $svc->setRule($tplScope, 'sazeh.backup.index');
            $roleObj = (object) ['id' => 999881, 'key' => 'test_agent_role'];
            $this->assertSame('sazeh.backup.index', $svc->getRouteForRole($roleObj, 'workspace'));
            $this->assertNull($svc->getRouteForRole($roleObj, 'platform'));

            // نقش دقیق باید بر الگوی کلید نقش اولویت داشته باشد
            $svc->setRule($exactScope, 'sazeh.media.index');
            $this->assertSame('sazeh.media.index', $svc->getRouteForRole($roleObj, 'workspace'));

            // حذف قاعده دقیق -> بازگشت به الگوی کلید نقش
            $svc->setRule($exactScope, null);
            $this->assertSame('sazeh.backup.index', $svc->getRouteForRole($roleObj, 'workspace'));

            // حذف الگوی کلید نقش -> null
            $svc->setRule($tplScope, '');
            $this->assertNull($svc->getRouteForRole($roleObj, 'workspace'));
        } finally {
            try {
                $svc->setRule($exactScope, null);
                $svc->setRule($tplScope, null);
            } catch (\Throwable) {
            }
        }
    }

    public function test_plugins_reset_command_dry_run_succeeds_without_deleting(): void
    {
        $this->artisan('sazeh:plugins:reset', ['--dry-run' => true])
            ->assertExitCode(0);
    }

    public function test_subscription_access_service_resolves_matrix_and_atomic_quota(): void
    {
        $svc = app(\Sazeh\Core\Tenancy\SubscriptionAccessService::class);
        $this->assertInstanceOf(\Sazeh\Core\Tenancy\SubscriptionAccessService::class, $svc);

        $origMode = config('sazeh.operating_mode');
        try {
            // حالت SaaS بدون اشتراک -> فقط داشبورد محدود باز؛ اطلاعات حساس، ثبت و خروجی بسته
            config(['sazeh.operating_mode' => 'saas_multi_tenant']);
            $denied = $svc->pluginAccess(999991, 'demo_check', true);
            $this->assertFalse($denied['allowed']);
            $this->assertSame('no_plan', $denied['status']);
            $this->assertTrue($denied['can_read_dashboard']);
            $this->assertFalse($denied['can_read_sensitive']);
            $this->assertFalse($denied['can_write']);
            $this->assertFalse($denied['can_export']);
            $this->assertFalse($denied['can_download_docs']);

            // بررسی کنترل اتمیک سهمیه (سقف ۲ مورد)
            $counter = 0;
            $r1 = $svc->runWithAtomicQuota(
                999991,
                'demo_check_max_items',
                static function () use (&$counter): int {
                    return $counter;
                },
                static function () use (&$counter): int {
                    return ++$counter;
                },
                null,
                1,
                5,
                2,
                false
            );
            $this->assertSame(1, $r1);

            $r2 = $svc->runWithAtomicQuota(
                999991,
                'demo_check_max_items',
                static function () use (&$counter): int {
                    return $counter;
                },
                static function () use (&$counter): int {
                    return ++$counter;
                },
                null,
                1,
                5,
                2,
                false
            );
            $this->assertSame(2, $r2);

            $overflowCaught = false;
            try {
                $svc->runWithAtomicQuota(
                    999991,
                    'demo_check_max_items',
                    static function () use (&$counter): int {
                        return $counter;
                    },
                    static function () use (&$counter): int {
                        return ++$counter;
                    },
                    null,
                    1,
                    5,
                    2,
                    false
                );
            } catch (\OverflowException) {
                $overflowCaught = true;
            }
            $this->assertTrue($overflowCaught, 'Expected OverflowException once quota limit is reached');
            $this->assertSame(2, $counter);

            // حالت نصب مستقل (single_owner) -> بدون نیاز به خرید اشتراک
            config(['sazeh.operating_mode' => 'single_owner']);
            $standalone = $svc->pluginAccess(999991, 'demo_check', true);
            $this->assertTrue($standalone['allowed']);
            $this->assertSame('standalone', $standalone['status']);
            $this->assertTrue($standalone['can_write']);
            $this->assertTrue($standalone['can_export']);
        } finally {
            config(['sazeh.operating_mode' => $origMode]);
        }
    }
}
