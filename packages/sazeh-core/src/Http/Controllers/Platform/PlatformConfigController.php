<?php

namespace Sazeh\Core\Http\Controllers\Platform;

use Illuminate\Routing\Controller;
use Sazeh\Core\Models\AuditLog;
use Sazeh\Core\Models\RegistrationField;
use Sazeh\Core\Models\Setting;

class PlatformConfigController extends Controller
{
    public function index()
    {
        // گروه‌ها از کانفیگ خوانده می‌شوند
        $groups = config('sazeh.setting_groups', []);

        // مقادیر ذخیره‌شده به صورت [group][key] => value
        $values = [];
        foreach (Setting::query()->get() as $row) {
            $values[$row->group][$row->key] = $row->value;
        }

        $registrationFields = RegistrationField::query()
            ->orderBy('sort_order')
            ->get();

        $auditLogs = AuditLog::query()
            ->latest()
            ->limit(100)
            ->get();

        // 👇 اصلاح اصلی اینجاست: config به index تغییر کرد
        return view('sazeh::platform.index', compact(
            'groups',
            'values',
            'registrationFields',
            'auditLogs',
        ));
    }
}