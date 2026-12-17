<?php

namespace App\Modules\Contact\Http\Controllers;

use App\Modules\Contact\Models\ContactItem;
use App\Modules\Contact\Models\ContactPage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sazeh\Core\Tenancy\CurrentContext;

class ContactPageController extends Controller
{
    private function platformCatalog(): array
    {
        return [
            'bale' => 'پیام‌رسان بله (Bale)',
            'eitaa' => 'پیام‌رسان ایتا (Eitaa)',
            'rubika' => 'پیام‌رسان روبیکا (Rubika)',
            'soroush' => 'پیام‌رسان سروش+',
            'igap' => 'پیام‌رسان آی‌گپ (iGap)',
            'whatsapp' => 'واتساپ (WhatsApp)',
            'telegram' => 'تلگرام (Telegram)',
            'instagram' => 'اینستاگرام (Instagram)',
            'email' => 'ایمیل مستقیم',
            'custom' => 'لگو و لینک دلخواه',
        ];
    }

    private function resolveWorkspaceId(Request $request): int
    {
        if (class_exists(CurrentContext::class) && app()->bound(CurrentContext::class)) {
            $ctx = app(CurrentContext::class);
            if (!empty($ctx->workspace?->id)) {
                return (int) $ctx->workspace->id;
            }
            if (!empty($ctx->workspaceId)) {
                return (int) $ctx->workspaceId;
            }
        }
        return max(1, (int) ($request->attributes->get('workspace_id') ?? session('current_workspace_id', 1)));
    }

    private function getOrCreatePage(string $scope, ?int $workspaceId = null): ContactPage
    {
        $query = ContactPage::query()->where('scope', $scope);
        if ($scope === 'workspace') {
            $query->where('workspace_id', $workspaceId);
        } else {
            $query->whereNull('workspace_id');
        }

        $page = $query->first();
        if ($page) {
            return $page;
        }

        return ContactPage::create([
            'scope' => $scope,
            'workspace_id' => $scope === 'workspace' ? $workspaceId : null,
            'title' => $scope === 'platform' ? 'ارتباط با مالک و پشتیبانی پلتفرم' : 'ارتباط با مجموعه ما',
            'subtitle' => 'راه‌های تماس مستقیم، شماره داخلی و پیام‌رسان‌های پاسخگو',
            'is_enabled' => true,
        ]);
    }

    public function platformManage()
    {
        $page = $this->getOrCreatePage('platform');
        return view('contact::manage', [
            'page' => $page->load('items'),
            'scope' => 'platform',
            'catalog' => $this->platformCatalog(),
            'publicUrl' => route('contact.public.platform'),
        ]);
    }

    public function workspaceManage(Request $request)
    {
        $wsId = $this->resolveWorkspaceId($request);
        $page = $this->getOrCreatePage('workspace', $wsId);
        $slug = Schema::hasTable('core_workspaces')
            ? (string) (DB::table('core_workspaces')->where('id', $wsId)->value('slug') ?? 'main')
            : 'main';

        return view('contact::manage', [
            'page' => $page->load('items'),
            'scope' => 'workspace',
            'catalog' => $this->platformCatalog(),
            'publicUrl' => route('contact.public.workspace', ['slug' => $slug]),
        ]);
    }

    public function updatePlatformPage(Request $request)
    {
        $page = $this->getOrCreatePage('platform');
        $this->savePageAttributes($request, $page);
        return redirect()->route('contact.platform.manage')->with('status', 'مشخصات صفحه ارتباط مالک ذخیره شد.');
    }

    public function updateWorkspacePage(Request $request)
    {
        $page = $this->getOrCreatePage('workspace', $this->resolveWorkspaceId($request));
        $this->savePageAttributes($request, $page);
        return redirect()->route('contact.workspace.manage')->with('status', 'مشخصات صفحه ارتباط پنل شما ذخیره شد.');
    }

    private function savePageAttributes(Request $request, ContactPage $page): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'subtitle' => ['nullable', 'string', 'max:400'],
            'address' => ['nullable', 'string', 'max:400'],
            'working_hours' => ['nullable', 'string', 'max:200'],
            'is_enabled' => ['nullable'],
        ]);

        $page->update([
            'title' => trim($data['title']),
            'subtitle' => trim((string) ($data['subtitle'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'working_hours' => trim((string) ($data['working_hours'] ?? '')),
            'is_enabled' => filter_var($request->input('is_enabled', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function storePlatformItem(Request $request)
    {
        $page = $this->getOrCreatePage('platform');
        $this->createItem($request, $page);
        return redirect()->route('contact.platform.manage')->with('status', 'راه ارتباطی جدید اضافه شد.');
    }

    public function storeWorkspaceItem(Request $request)
    {
        $page = $this->getOrCreatePage('workspace', $this->resolveWorkspaceId($request));
        $this->createItem($request, $page);
        return redirect()->route('contact.workspace.manage')->with('status', 'راه ارتباطی جدید به پنل شما اضافه شد.');
    }

    private function createItem(Request $request, ContactPage $page): void
    {
        $kind = $request->input('kind') === 'phone' ? 'phone' : 'messenger';
        $rules = [
            'label' => ['required', 'string', 'max:140'],
            'is_active' => ['nullable'],
        ];
        if ($kind === 'phone') {
            $rules['phone'] = ['required', 'string', 'max:40'];
            $rules['extension'] = ['nullable', 'string', 'max:24'];
        } else {
            $safeUrlRule = static function (string $attribute, mixed $value, \Closure $fail): void {
                $val = trim((string) $value);
                if ($val === '') {
                    return;
                }
                $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
                if (! in_array($scheme, ['http', 'https', 'mailto'], true)) {
                    $fail('نشانی واردشده باید با http://، https:// یا mailto: شروع شود.');
                }
            };
            $rules['platform_key'] = ['required', 'string', 'max:32'];
            $rules['url'] = ['required', 'string', 'max:500', $safeUrlRule];
            $rules['logo_url'] = ['nullable', 'string', 'max:500', $safeUrlRule];
        }

        $data = $request->validate($rules);

        ContactItem::create([
            'contact_page_id' => $page->id,
            'kind' => $kind,
            'platform_key' => $kind === 'phone' ? 'phone' : (string) $data['platform_key'],
            'label' => trim($data['label']),
            'phone' => $kind === 'phone' ? trim($data['phone']) : null,
            'extension' => $kind === 'phone' ? trim((string) ($data['extension'] ?? '')) : null,
            'url' => $kind === 'messenger' ? trim($data['url']) : null,
            'logo_url' => $kind === 'messenger' ? trim((string) ($data['logo_url'] ?? '')) : null,
            'is_active' => filter_var($request->input('is_active', true), FILTER_VALIDATE_BOOLEAN),
            'sort_order' => ((int) $page->items()->max('sort_order')) + 1,
        ]);
    }

    public function updatePlatformItem(Request $request, ContactItem $item)
    {
        $page = $this->getOrCreatePage('platform');
        abort_if($item->contact_page_id !== $page->id, 403);
        $this->saveItemUpdate($request, $item);
        return redirect()->route('contact.platform.manage')->with('status', 'مقادیر راه ارتباطی به‌روزرسانی شد.');
    }

    public function updateWorkspaceItem(Request $request, ContactItem $item)
    {
        $page = $this->getOrCreatePage('workspace', $this->resolveWorkspaceId($request));
        abort_if($item->contact_page_id !== $page->id, 403);
        $this->saveItemUpdate($request, $item);
        return redirect()->route('contact.workspace.manage')->with('status', 'مقادیر راه ارتباطی پنل به‌روزرسانی شد.');
    }

    private function saveItemUpdate(Request $request, ContactItem $item): void
    {
        $rules = [
            'label' => ['required', 'string', 'max:140'],
            'is_active' => ['nullable'],
        ];
        if ($item->kind === 'phone') {
            $rules['phone'] = ['required', 'string', 'max:40'];
            $rules['extension'] = ['nullable', 'string', 'max:24'];
        } else {
            $safeUrlRule = static function (string $attribute, mixed $value, \Closure $fail): void {
                $val = trim((string) $value);
                if ($val === '') {
                    return;
                }
                $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
                if (! in_array($scheme, ['http', 'https', 'mailto'], true)) {
                    $fail('نشانی واردشده باید با http://، https:// یا mailto: شروع شود.');
                }
            };
            $rules['platform_key'] = ['required', 'string', 'max:32'];
            $rules['url'] = ['required', 'string', 'max:500', $safeUrlRule];
            $rules['logo_url'] = ['nullable', 'string', 'max:500', $safeUrlRule];
        }

        $data = $request->validate($rules);

        $item->update([
            'platform_key' => $item->kind === 'phone' ? 'phone' : (string) $data['platform_key'],
            'label' => trim($data['label']),
            'phone' => $item->kind === 'phone' ? trim($data['phone']) : null,
            'extension' => $item->kind === 'phone' ? trim((string) ($data['extension'] ?? '')) : null,
            'url' => $item->kind === 'messenger' ? trim($data['url']) : null,
            'logo_url' => $item->kind === 'messenger' ? trim((string) ($data['logo_url'] ?? '')) : null,
            'is_active' => filter_var($request->input('is_active', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function togglePlatformItem(ContactItem $item)
    {
        $page = $this->getOrCreatePage('platform');
        abort_if($item->contact_page_id !== $page->id, 403);
        $item->update(['is_active' => !$item->is_active]);
        return redirect()->route('contact.platform.manage')->with('status', 'وضعیت نمایش تغییر کرد.');
    }

    public function toggleWorkspaceItem(Request $request, ContactItem $item)
    {
        $page = $this->getOrCreatePage('workspace', $this->resolveWorkspaceId($request));
        abort_if($item->contact_page_id !== $page->id, 403);
        $item->update(['is_active' => !$item->is_active]);
        return redirect()->route('contact.workspace.manage')->with('status', 'وضعیت نمایش تغییر کرد.');
    }

    public function destroyPlatformItem(ContactItem $item)
    {
        $page = $this->getOrCreatePage('platform');
        abort_if($item->contact_page_id !== $page->id, 403);
        $item->delete();
        return redirect()->route('contact.platform.manage')->with('status', 'ردیف ارتباطی حذف شد.');
    }

    public function destroyWorkspaceItem(Request $request, ContactItem $item)
    {
        $page = $this->getOrCreatePage('workspace', $this->resolveWorkspaceId($request));
        abort_if($item->contact_page_id !== $page->id, 403);
        $item->delete();
        return redirect()->route('contact.workspace.manage')->with('status', 'ردیف ارتباطی حذف شد.');
    }

    public function publicPlatform()
    {
        $page = $this->getOrCreatePage('platform')->load('activeItems');
        return view('contact::public', [
            'page' => $page,
            'ownerLabel' => config('app.name', 'پلتفرم سازه'),
        ]);
    }

    public function publicWorkspace(string $slug)
    {
        $ws = Schema::hasTable('core_workspaces')
            ? DB::table('core_workspaces')->where('slug', $slug)->first()
            : null;
        abort_if(!$ws, 404);

        $page = $this->getOrCreatePage('workspace', (int) $ws->id)->load('activeItems');
        return view('contact::public', [
            'page' => $page,
            'ownerLabel' => (string) $ws->name,
        ]);
    }
}
