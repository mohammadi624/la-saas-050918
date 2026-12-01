<?php

namespace App\Modules\Contact;

use Sazeh\Core\Modules\Module;

/**
 * ماژول صفحات ارتباط با ما — جداگانه برای مالک سایت (Platform) و هر خریدار پنل (Workspace).
 */
class ContactModule extends Module
{
    public function key(): string
    {
        return 'contact';
    }

    public function title(): string
    {
        return 'صفحه ارتباط با ما (مالک و خریداران پنل)';
    }

    public function permissions(): array
    {
        return [
            ['key' => 'contact.platform.manage', 'panel' => 'platform', 'label' => 'مدیریت صفحه ارتباط مالک سایت', 'is_write' => true],
            ['key' => 'contact.workspace.manage', 'panel' => 'workspace', 'label' => 'مدیریت صفحه ارتباط پنل من', 'is_write' => true],
        ];
    }

    public function pages(): array
    {
        return [
            ['route' => 'contact.platform.manage', 'panel' => 'platform', 'title' => 'صفحه ارتباط مالک', 'permission' => null],
            ['route' => 'contact.workspace.manage', 'panel' => 'workspace', 'title' => 'صفحه ارتباط ما', 'permission' => null],
        ];
    }

    public function menu(): array
    {
        return [
            ['key' => 'p.contact', 'panel' => 'platform', 'title' => 'صفحه ارتباط مالک', 'icon' => 'phone', 'route' => 'contact.platform.manage', 'sort' => 65],
            ['key' => 'w.contact', 'panel' => 'workspace', 'title' => 'صفحه ارتباط ما', 'icon' => 'phone', 'route' => 'contact.workspace.manage', 'sort' => 70],
        ];
    }

    public function views(): ?string
    {
        return __DIR__ . '/views';
    }

    public function routes(): ?string
    {
        return __DIR__ . '/routes.php';
    }
}
