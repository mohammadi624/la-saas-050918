<?php

namespace App\Modules\Plugins\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakePluginCommand extends Command
{
    protected $signature = 'sazeh:make-plugin
                            {name : نام لاتین افزونه مثل RealEstate یا Shop}
                            {--title= : عنوان فارسی افزونه برای نمایش در تنظیمات}
                            {--force : بازنویسی در صورت وجود پوشه}';

    protected $description = 'ساخت اسکلت استاندارد افزونه دامنه (DomainPluginContract + PayableContract + Entitlement Guard)';

    public function handle(): int
    {
        $rawName = trim((string) $this->argument('name'));
        $studly = Str::studly($rawName);
        if ($studly === '' || ! preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $studly)) {
            $this->error('نام افزونه باید فقط شامل حروف و اعداد انگلیسی بوده و با حرف شروع شود (مثال: RealEstate).');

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

        File::ensureDirectoryExists($baseDir . '/Http/Controllers');
        File::ensureDirectoryExists($baseDir . '/Models');
        File::ensureDirectoryExists($baseDir . '/views');
        File::ensureDirectoryExists($baseDir . '/database/migrations');

        File::put($baseDir . "/{$studly}Plugin.php", $this->pluginStub($studly, $slug, $key, $title));
        File::put($baseDir . "/{$studly}ServiceProvider.php", $this->providerStub($studly, $slug, $key));
        File::put($baseDir . '/Models/SamplePayableItem.php', $this->payableStub($studly, $key));
        File::put($baseDir . "/Http/Controllers/{$studly}Controller.php", $this->controllerStub($studly, $slug, $key, $title));
        File::put($baseDir . '/routes.php', $this->routesStub($studly, $slug, $key));
        File::put($baseDir . '/views/home.blade.php', $this->homeViewStub($studly, $key, $title));
        File::put($baseDir . '/views/workspace.blade.php', $this->workspaceViewStub($studly, $key, $title));
        File::put($baseDir . '/database/migrations/0001_01_01_000001_create_' . $key . '_items_table.php', $this->migrationStub($key));

        $this->info("افزونه دامنه «{$studly}» با موفقیت در app/Plugins/{$studly} ساخته شد.");
        $this->line("مسیر عمومی (Home): /p/{$slug}  |  مسیر پنل فضای کاری: /{$slug}");
        $this->line('برای ثبت تغییرات مسیرها و کش: php artisan optimize:clear');

        return self::SUCCESS;
    }

    private function pluginStub(string $studly, string $slug, string $key, string $title): string
    {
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
            'tables' => ['{$key}_items'],
            'migrations' => ['database/migrations'],
            'permissions' => ['{$key}.manage'],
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

        if (is_dir(__DIR__ . '/database/migrations')) {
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
use Sazeh\Core\Billing\EntitlementService;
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

    public function workspace(CurrentContext \$ctx, EntitlementService \$entitlements, \Sazeh\Core\Plugins\PluginManifestService \$manifests): View
    {
        if (! \$manifests->isActive('{$key}')) {
            abort(404, 'این افزونه توسط مدیر کل غیرفعال شده است.');
        }
        \$ws = \$ctx->workspace();
        \$quota = \$ws ? \$entitlements->quota(\$ws, '{$key}_max_items', 20) : 20;
        \$subStatus = \$ws ? \$entitlements->subscriptionStatus(\$ws) : ['status' => 'active', 'days_left' => null];

        return view('plugin_{$key}::workspace', [
            'title' => '{$title}',
            'workspace' => \$ws,
            'quota' => \$quota,
            'subStatus' => \$subStatus,
        ]);
    }

    public function createSampleCheckout(
        Request \$request,
        CurrentContext \$ctx,
        EntitlementService \$entitlements,
        UnifiedCheckoutService \$checkout,
        PlatformSettingsContract \$settings
    ): RedirectResponse {
        \$ws = \$ctx->workspace();
        if (\$ws && ! \$entitlements->withinQuota(\$ws, '{$key}_max_items', 0, 1)) {
            return back()->with('error', 'سهمیه پلن شما برای {$title} پر شده است.');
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
            'coupon_code' => (string) \$request->input('coupon_code', ''),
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
    ->middleware(['web', 'sazeh', 'sazeh.subscribed'])
    ->withoutMiddleware([AuthorizePage::class])
    ->group(function () {
        Route::get('/', [{$studly}Controller::class, 'workspace'])->name('workspace');
        Route::post('/sample-checkout', [{$studly}Controller::class, 'createSampleCheckout'])->name('checkout');
    });
PHP;
    }

    private function migrationStub(string $key): string
    {
        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('{$key}_items')) {
            Schema::create('{$key}_items', function (Blueprint \$table): void {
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
        Schema::dropIfExists('{$key}_items');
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

    private function workspaceViewStub(string $studly, string $key, string $title): string
    {
        return <<<BLADE
@extends('sazeh::layouts.dashboard')

@section('title', \$title)
@section('heading', \$title . ' — پنل فضای کاری')

@section('content')
<div style="display:grid;gap:14px;" dir="rtl">
    <div style="background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:18px;">
        <h3 style="margin:0 0 8px;">وضعیت اشتراک و سهمیه افزونه {$studly}</h3>
        <p>وضعیت اشتراک فعلی: <strong>{{ \$subStatus['status'] ?? 'active' }}</strong></p>
        <p>سقف سهمیه مجاز در پلن فعلی: <strong>{{ \$quota === null ? 'نامحدود' : number_format((int) \$quota) }}</strong></p>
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
    </div>
</div>
@endsection
BLADE;
    }
}
