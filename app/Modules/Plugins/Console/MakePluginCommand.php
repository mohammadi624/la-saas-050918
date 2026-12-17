<?php

namespace App\Modules\Plugins\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakePluginCommand extends Command
{
    protected $signature = 'sazeh:make-plugin
                            {name : نام لاتین افزونه به‌صورت StudlyCase}
                            {--title= : عنوان فارسی افزونه برای نمایش در تنظیمات}
                            {--prefix= : پیشوند کوتاه جداول دیتابیس (پیش‌فرض: کلید پلاگین)}
                            {--force : بازنویسی در صورت وجود پوشه}';

    protected $description = 'ساخت اسکلت استاندارد افزونه دامنه (DomainPluginContract + PayableContract + Entitlement Guard)';

    public function handle(): int
    {
        $rawName = trim((string) $this->argument('name'));
        $studly = Str::studly($rawName);
        if ($studly === '' || ! preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $studly)) {
            $this->error('نام افزونه باید فقط شامل حروف و اعداد انگلیسی بوده و با حرف شروع شود (فقط حروف و اعداد لاتین).');

            return self::FAILURE;
        }

        $slug = Str::kebab($studly);
        $key = Str::snake($studly);
        $title = trim((string) ($this->option('title') ?: ('افزونه ' . $studly)));
        $baseDir = base_path('app/Plugins/' . $studly);

        if (is_dir($baseDir) && ! $this->option('force')) {
            $this->error("پوشه {$baseDir} از قبل وجود دارد. برای بازنویسی از --force استفاده کنید.");

            return self::FAILURE;
        }

        $rawPrefix = trim((string) ($this->option('prefix') ?: $key));
        $prefix = rtrim(strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', $rawPrefix)), '_');
        if ($prefix === '' || ! preg_match('/^[a-z]/', $prefix)) {
            $prefix = $key;
        }

        File::ensureDirectoryExists($baseDir . '/Http/Controllers');
        File::ensureDirectoryExists($baseDir . '/Models');
        File::ensureDirectoryExists($baseDir . '/Policies');
        File::ensureDirectoryExists($baseDir . '/Support');
        File::ensureDirectoryExists($baseDir . '/views/layouts');
        File::ensureDirectoryExists($baseDir . '/database/migrations');

        File::put($baseDir . "/{$studly}Plugin.php", $this->pluginStub($studly, $slug, $key, $title, $prefix));
        File::put($baseDir . "/{$studly}Module.php", $this->moduleStub($studly, $slug, $key, $title));
        File::put($baseDir . "/{$studly}ServiceProvider.php", $this->providerStub($studly, $slug, $key));
        File::put($baseDir . "/Support/{$studly}Db.php", $this->dbHelperStub($studly, $key));
        File::put($baseDir . '/Models/SamplePayableItem.php', $this->payableStub($studly, $key));
        File::put($baseDir . "/Http/Controllers/{$studly}Controller.php", $this->controllerStub($studly, $slug, $key, $title));
        File::put($baseDir . '/routes.php', $this->routesStub($studly, $slug, $key));
        File::put($baseDir . "/views/layouts/{$slug}.blade.php", $this->layoutViewStub($studly, $slug, $key, $title));
        File::put($baseDir . '/views/home.blade.php', $this->homeViewStub($studly, $key, $title));
        File::put($baseDir . '/views/workspace.blade.php', $this->workspaceViewStub($studly, $slug, $key, $title));
        File::put($baseDir . '/database/migrations/0001_01_01_000001_create_' . $prefix . '_items_table.php', $this->migrationStub($prefix, $studly));

        $this->info("افزونه دامنه «{$studly}» با موفقیت در app/Plugins/{$studly} ساخته شد.");
        $this->line("مسیر عمومی (Home): /p/{$slug}  |  مسیر پنل فضای کاری: /{$slug}");
        $this->line('برای ثبت تغییرات و بررسی سلامت پلاگین: php artisan optimize:clear && php artisan sazeh:verify --plugin=' . $key);

        return self::SUCCESS;
    }

    private function pluginStub(string $studly, string $slug, string $key, string $title, string $prefix = ''): string
    {
        $tablePrefix = $prefix !== '' ? $prefix : $key;

        return <<<PHP
<?php

namespace App\Plugins\\{$studly};

use Sazeh\Core\Contracts\ManifestAwarePluginContract;

final class {$studly}Plugin implements ManifestAwarePluginContract
{
    public function key(): string
    {
        return '{$key}';
    }

    public function supportedModes(): array
    {
        return ['single_owner', 'single_team', 'saas_multi_tenant', 'marketplace'];
    }

    public function homeRoute(): ?string
    {
        return '{$key}.home';
    }

    public function settingsSchema(): array
    {
        return [
            'label' => 'افزونه: {$title}',
            'description' => 'تنظیمات اختصاصی افزونه {$title}',
            'fields' => [
                'enabled' => [
                    'label' => 'فعال‌بودن بخش عمومی افزونه',
                    'type' => 'toggle',
                    'default' => true,
                ],
                'default_quota' => [
                    'label' => 'سهمیه پایه پیش‌فرض',
                    'type' => 'number',
                    'default' => 20,
                ],
                'featured_fee_minor' => [
                    'label' => 'تعرفه ویژه/ارتقای نمونه (تومان)',
                    'type' => 'number',
                    'default' => 50000,
                ],
            ],
        ];
    }

    public function publicActorRoles(): array
    {
        return [
            'customer' => ['label' => 'مشتری عمومی {$title}'],
        ];
    }

    public function billableFeatures(): array
    {
        return [
            '{$key}_max_items' => [
                'label' => 'سقف ثبت آیتم در {$title}',
                'type' => 'numeric',
                'default' => 20,
            ],
        ];
    }

    public function payableTypes(): array
    {
        return [
            '{$key}_item' => [
                'label' => 'پرداخت نمونه {$title}',
            ],
        ];
    }

    public function domainEvents(): array
    {
        return [
            '{$key}.item.created',
            '{$key}.item.paid',
        ];
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function minCoreVersion(): string
    {
        return '1.2.0';
    }

    public function dependencies(): array
    {
        return [];
    }

    public function manifest(): array
    {
        return [
            'id' => '{$key}',
            'name' => '{$title}',
            'version' => \$this->version(),
            'min_core_version' => \$this->minCoreVersion(),
            'dependencies' => \$this->dependencies(),
            'tables' => ['{$tablePrefix}_items'],
            'migrations' => ['database/migrations'],
            'permissions' => ['{$key}.view', '{$key}.manage'],
            'menus' => [['key' => 'w.{$key}', 'route' => '{$key}.workspace']],
        ];
    }
}
PHP;
    }

    private function providerStub(string $studly, string $slug, string $key): string
    {
        return <<<PHP
<?php

namespace App\Plugins\\{$studly};

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sazeh\Core\Plugins\DomainPluginRegistry;

class {$studly}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        \$this->app->singleton({$studly}Plugin::class);
    }

    public function boot(): void
    {
        if (\$this->app->bound(DomainPluginRegistry::class)) {
            \$this->app->make(DomainPluginRegistry::class)->register({$studly}Plugin::class);
        }

        \$viewsDir = __DIR__ . '/views';
        if (is_dir(\$viewsDir)) {
            \$this->loadViewsFrom(\$viewsDir, 'plugin_{$key}');
        }

        \$routesFile = __DIR__ . '/routes.php';
        if (file_exists(\$routesFile) && ! Route::has('{$key}.home')) {
            \$this->loadRoutesFrom(\$routesFile);
        }

        if (class_exists(\Sazeh\Core\Modules\ModuleRegistry::class)) {
            \$registerModule = static function (\Sazeh\Core\Modules\ModuleRegistry \$registry): void {
                \$registry->register(new {$studly}Module());
            };
            if (\$this->app->bound(\Sazeh\Core\Modules\ModuleRegistry::class)) {
                \$registerModule(\$this->app->make(\Sazeh\Core\Modules\ModuleRegistry::class));
            } else {
                \$this->app->afterResolving(\Sazeh\Core\Modules\ModuleRegistry::class, \$registerModule);
            }
        }

        if (class_exists(\Sazeh\Core\Plugins\PluginDatabaseManager::class)
            && \$this->app->bound(\Sazeh\Core\Plugins\PluginDatabaseManager::class)) {
            \$this->app->make(\Sazeh\Core\Plugins\PluginDatabaseManager::class)->registerAllConnections();
        }

        // در حالت دیتابیس اختصاصی (plugin_{$key})، مایگریشن فقط از طریق /admin/databases اجرا می‌شود
        if (! Support\{$studly}Db::isDedicated() && is_dir(__DIR__ . '/database/migrations')) {
            \$this->loadMigrationsFrom(__DIR__ . '/database/migrations');
        }

        if (\$this->app->bound(\Sazeh\Core\Seo\SitemapRegistry::class)) {
            \$this->app->make(\Sazeh\Core\Seo\SitemapRegistry::class)->registerProvider('{$key}', static function (): array {
                return Route::has('{$key}.home')
                    ? [['loc' => route('{$key}.home'), 'changefreq' => 'daily', 'priority' => '0.9']]
                    : [];
            });
        }
    }
}
PHP;
    }

    private function payableStub(string $studly, string $key): string
    {
        return <<<PHP
<?php

namespace App\Plugins\\{$studly}\Models;

use Sazeh\Core\Contracts\PayableContract;

final class SamplePayableItem implements PayableContract
{
    public function __construct(
        private readonly string \$id,
        private readonly ?int \$workspaceId,
        private readonly ?int \$userId,
        private readonly int \$amountMinor,
        private readonly string \$title = 'سفارش نمونه {$studly}',
    ) {
    }

    public function payableType(): string
    {
        return '{$key}_item';
    }

    public function payableId(): int|string
    {
        return \$this->id;
    }

    public function workspaceId(): ?int
    {
        return \$this->workspaceId;
    }

    public function payerUserId(): ?int
    {
        return \$this->userId;
    }

    public function grossAmountMinor(): int
    {
        return \$this->amountMinor;
    }

    public function description(): string
    {
        return \$this->title;
    }

    public function referralCode(): ?string
    {
        return null;
    }

    public function markAsPaid(string \$gatewayDriver, string \$referenceId, int \$paidAmountMinor): void
    {
        // منطق فعال‌سازی آیتم یا ارسال کالا پس از پرداخت موفق
    }

    public function markAsFailed(string \$reason): void
    {
        // ثبت خطای پرداخت روی سفارش
    }
}
PHP;
    }

    private function controllerStub(string $studly, string $slug, string $key, string $title): string
    {
        return <<<PHP
<?php

namespace App\Plugins\\{$studly}\Http\Controllers;

use App\Modules\Panels\Services\UnifiedCheckoutService;
use App\Plugins\\{$studly}\Models\SamplePayableItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Sazeh\Core\Tenancy\SubscriptionAccessService;
use Sazeh\Core\Tenancy\CurrentContext;
use Sazeh\Core\Contracts\PlatformSettingsContract;

class {$studly}Controller extends Controller
{
    public function home(
        PlatformSettingsContract \$settings,
        \Sazeh\Core\Plugins\PluginManifestService \$manifests,
        \Sazeh\Core\Seo\SeoManager \$seo
    ): View {
        if (! \$manifests->isActive('{$key}')) {
            abort(404);
        }
        \$enabled = filter_var(\$settings->get('plugin_{$key}', 'enabled', true), FILTER_VALIDATE_BOOLEAN);
        \$seo->setTitle('{$title}')
            ->setDescription('صفحه اختصاصی {$title} — پیکربندی‌شده روی هسته سئوی سازه')
            ->setCanonicalIfEmpty(url('/p/{$slug}'));

        return view('plugin_{$key}::home', [
            'title' => '{$title}',
            'enabled' => \$enabled,
        ]);
    }

    public function workspace(CurrentContext \$ctx, SubscriptionAccessService \$subscriptionAccess, \Sazeh\Core\Plugins\PluginManifestService \$manifests): View
    {
        if (! \$manifests->isActive('{$key}')) {
            abort(404, 'این افزونه توسط مدیر کل غیرفعال شده است.');
        }
        \$ws = \$ctx->workspace();
        \$wsId = (int) (\$ws?->getKey() ?? 0);
        \$access = \$wsId > 0
            ? \$subscriptionAccess->pluginAccess(\$wsId, '{$key}')
            : [
                'allowed' => true,
                'status' => 'active',
                'can_read_dashboard' => true,
                'can_read_sensitive' => true,
                'can_write' => true,
                'can_export' => true,
                'can_download_docs' => true,
                'subscription' => ['status' => 'active', 'days_left' => null],
            ];
        \$quotaInfo = \$wsId > 0
            ? \$subscriptionAccess->featureQuota(\$wsId, '{$key}_max_items', 20)
            : ['enabled' => true, 'limit' => 20, 'is_unlimited' => false];
        \$quota = ! empty(\$quotaInfo['is_unlimited']) ? null : (int) (\$quotaInfo['limit'] ?? 20);
        \$subStatus = is_array(\$access['subscription'] ?? null)
            ? \$access['subscription']
            : ['status' => (string) (\$access['status'] ?? 'active'), 'days_left' => null];

        return view('plugin_{$key}::workspace', [
            'title' => '{$title}',
            'workspace' => \$ws,
            'quota' => \$quota,
            'subStatus' => \$subStatus,
            'access' => \$access,
        ]);
    }

    public function createSampleCheckout(
        Request \$request,
        CurrentContext \$ctx,
        SubscriptionAccessService \$subscriptionAccess,
        UnifiedCheckoutService \$checkout,
        PlatformSettingsContract \$settings
    ): RedirectResponse {
        \$ws = \$ctx->workspace();
        \$wsId = (int) (\$ws?->getKey() ?? 0);
        if (\$wsId > 0) {
            \$access = \$subscriptionAccess->pluginAccess(\$wsId, '{$key}');
            if (empty(\$access['can_write'])) {
                return redirect()->route('panels.subscribe.index')
                    ->with('error', 'اشتراک معتبر برای ثبت یا تغییر در {$title} فعال نیست.');
            }
            \$quotaCheck = \$subscriptionAccess->checkQuota(\$wsId, '{$key}_max_items', 0, 1, 20);
            if (empty(\$quotaCheck['allowed'])) {
                return back()->with('error', (string) (\$quotaCheck['reason'] ?? 'سهمیه پلن شما برای {$title} پر شده است.'));
            }
        }

        \$fee = max(1000, (int) \$settings->get('plugin_{$key}', 'featured_fee_minor', 50000));
        \$payable = new SamplePayableItem(
            id: 'sample-' . time(),
            workspaceId: \$ws?->getKey(),
            userId: \$request->user()?->getKey(),
            amountMinor: \$fee,
            title: 'تراکنش نمونه {$title}'
        );

        \$init = \$checkout->initiatePayment(\$payable, [
            'use_wallet' => \$request->boolean('use_wallet'),
            'promo_code' => (string) \$request->input('coupon_code', ''),
        ]);

        if (! empty(\$init['redirect_url'])) {
            return redirect()->to((string) \$init['redirect_url']);
        }

        return back()->with(! empty(\$init['ok']) ? 'success' : 'error', (string) (\$init['message'] ?? 'انجام شد.'));
    }
}
PHP;
    }

    private function routesStub(string $studly, string $slug, string $key): string
    {
        return <<<PHP
<?php

use App\Plugins\\{$studly}\Http\Controllers\\{$studly}Controller;
use Illuminate\Support\Facades\Route;
use Sazeh\Core\Http\Middleware\AuthorizePage;

Route::get('/p/{$slug}', [{$studly}Controller::class, 'home'])
    ->middleware(['web'])
    ->name('{$key}.home');

Route::prefix('{$slug}')
    ->name('{$key}.')
    ->middleware(['web', 'sazeh'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [{$studly}Controller::class, 'workspace'])
            ->middleware('sazeh.can:{$key}.view')
            ->name('workspace');
        Route::post('/sample-checkout', [{$studly}Controller::class, 'createSampleCheckout'])
            ->middleware(['sazeh.can:{$key}.manage', 'sazeh.subscribed'])
            ->name('checkout');
    });
PHP;
    }

    private function migrationStub(string $key, string $studly = ''): string
    {
        $schemaExpr = $studly !== ''
            ? "\\App\\Plugins\\{$studly}\\Support\\{$studly}Db::schema()"
            : "Schema::connection(\$this->getConnection())";

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        \$schema = \$this->getConnection()
            ? Schema::connection(\$this->getConnection())
            : {$schemaExpr};

        if (! \$schema->hasTable('{$key}_items')) {
            \$schema->create('{$key}_items', function (Blueprint \$table): void {
                \$table->id();
                \$table->unsignedBigInteger('workspace_id')->index();
                \$table->unsignedBigInteger('user_id')->nullable()->index();
                \$table->string('title', 190);
                \$table->string('status', 32)->default('active')->index();
                \$table->timestamps();
            });
        }
    }

    public function down(): void
    {
        \$schema = \$this->getConnection()
            ? Schema::connection(\$this->getConnection())
            : {$schemaExpr};

        \$schema->dropIfExists('{$key}_items');
    }
};
PHP;
    }

    private function homeViewStub(string $studly, string $key, string $title): string
    {
        return <<<BLADE
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \$title }}</title>
    @include('sazeh::partials.seo')
    <style>
        body{font-family:tahoma,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:32px}
        .box{max-width:760px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 10px 25px rgba(15,23,42,.05)}
        .btn{display:inline-block;padding:10px 18px;background:#3157c8;color:#fff;border-radius:10px;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
    <div class="box">
        <h1 style="margin-top:0;">{{ \$title }}</h1>
        <p>این صفحه اصلی عمومی افزونه <strong>{$studly}</strong> است که از طریق <code dir="ltr">HomeResolverService</code> به هسته متصل شده است.</p>
        <p>وضعیت نمایش از تنظیمات پلتفرم: <strong>{{ \$enabled ? 'فعال' : 'غیرفعال' }}</strong></p>
        <a href="{{ route('{$key}.workspace') }}" class="btn">ورود به پنل فضای کاری افزونه</a>
    </div>
</body>
</html>
BLADE;
    }

    private function workspaceViewStub(string $studly, string $slug, string $key, string $title): string
    {
        return <<<BLADE
@extends('plugin_{$key}::layouts.{$slug}')

@section('title', \$title)
@section('heading', \$title . ' — پنل فضای کاری')

@section('plugin_content')
<div style="display:grid;gap:14px;" dir="rtl">
    @if (empty(\$access['can_write'] ?? true))
        <div style="background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:12px;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <span>اشتراک فضای کاری برای عملیات ثبت، ویرایش و خروجی این افزونه فعال نیست (حالت مشاهده محدود).</span>
            <a href="{{ route('panels.subscribe.index') }}" style="padding:6px 14px;background:#b45309;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;">تمدید / انتخاب پلن</a>
        </div>
    @endif
    <div style="background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;">
        <h3 style="margin:0 0 8px;">وضعیت اشتراک و سهمیه افزونه {$studly}</h3>
        <p>وضعیت اشتراک فعلی: <strong>{{ \$subStatus['status'] ?? 'active' }}</strong></p>
        <p>سقف سهمیه مجاز در پلن فعلی: <strong>{{ \$quota === null ? 'نامحدود' : number_format((int) \$quota) }}</strong></p>
        @if (! empty(\$access['can_write'] ?? true))
            <form method="POST" action="{{ route('{$key}.checkout') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px;">
                @csrf
                <input type="text" name="coupon_code" placeholder="کد تخفیف (اختیاری)" style="padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;">
                <label style="display:flex;align-items:center;gap:4px;">
                    <input type="checkbox" name="use_wallet" value="1"> استفاده از کیف پول
                </label>
                <button type="submit" style="padding:8px 16px;background:var(--pri,#3157c8);color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;">
                    تست پرداخت یکپارچه (PayableContract)
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
BLADE;
    }

    private function moduleStub(string $studly, string $slug, string $key, string $title): string
    {
        return <<<PHP
<?php

namespace App\Plugins\\{$studly};

use Sazeh\Core\Modules\Module;

class {$studly}Module extends Module
{
    public function key(): string
    {
        return '{$key}';
    }

    public function title(): string
    {
        return '{$title}';
    }

    public function routes(): ?string
    {
        return null;
    }

    public function views(): ?string
    {
        return null;
    }

    public function permissions(): array
    {
        return [
            ['key' => '{$key}.view', 'label' => 'مشاهده {$title}', 'panel' => 'workspace', 'is_write' => false],
            ['key' => '{$key}.manage', 'label' => 'مدیریت و ثبت در {$title}', 'panel' => 'workspace', 'is_write' => true],
        ];
    }

    public function pages(): array
    {
        return [
            [
                'route' => '{$key}.workspace',
                'panel' => 'workspace',
                'title' => '{$title}',
                'permission' => '{$key}.view',
            ],
        ];
    }

    public function menu(): array
    {
        return [
            [
                'key' => 'w.{$key}',
                'parent' => 'w.plugins.group',
                'panel' => 'workspace',
                'title' => '{$title}',
                'icon' => 'layers',
                'type' => 'page',
                'route' => '{$key}.workspace',
                'permission' => '{$key}.view',
                'sort' => 40,
            ],
        ];
    }
}
PHP;
    }

    private function dbHelperStub(string $studly, string $key): string
    {
        return <<<PHP
<?php

namespace App\Plugins\\{$studly}\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Builder as SchemaBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Plugins\PluginDatabaseManager;

/**
 * کلاس کمکی اتصال پویا به دیتابیس اختصاصی plugin_{$key} (یا اتصال پیش‌فرض در حالت مشترک/تست).
 */
final class {$studly}Db
{
    public const PLUGIN_KEY = '{$key}';

    public static function connectionName(): ?string
    {
        try {
            if (! class_exists(PluginDatabaseManager::class) || ! app()->bound(PluginDatabaseManager::class)) {
                return null;
            }

            return app(PluginDatabaseManager::class)->activeConnectionName(self::PLUGIN_KEY);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function isDedicated(): bool
    {
        return self::connectionName() !== null;
    }

    public static function connection(): ConnectionInterface
    {
        \$name = self::connectionName();

        return \$name !== null ? DB::connection(\$name) : DB::connection();
    }

    public static function table(string \$table): Builder
    {
        return self::connection()->table(\$table);
    }

    public static function schema(): SchemaBuilder
    {
        \$name = self::connectionName();

        return \$name !== null ? Schema::connection(\$name) : Schema::getFacadeRoot();
    }

    public static function hasTable(string \$table): bool
    {
        return self::schema()->hasTable(\$table);
    }

    public static function transaction(callable \$callback, int \$attempts = 1): mixed
    {
        return self::connection()->transaction(\$callback, \$attempts);
    }
}
PHP;
    }

    private function layoutViewStub(string $studly, string $slug, string $key, string $title): string
    {
        return <<<BLADE
@extends('sazeh::layouts.dashboard')

@section('content')
    <div dir="rtl" style="display:grid;gap:14px;">
        <nav aria-label="منوی داخلی {$title}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 12px;background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:12px;">
            <a href="{{ route('{$key}.workspace') }}"
               style="padding:7px 12px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;{{ request()->routeIs('{$key}.workspace') ? 'background:var(--pri,#0f766e);color:#fff;' : 'color:var(--ink,#0f172a);background:#f8fafc;' }}">
                داشبورد {$title}
            </a>
        </nav>

        @yield('plugin_content')
    </div>
@endsection
BLADE;
    }
}
