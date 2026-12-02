@extends('sazeh::layouts.dashboard')

@section('title', 'صندوق اعلان‌ها')
@section('heading', 'اعلان‌ها و پیام‌های حساب کاربری')

@php
    $fmtJalali = static function ($dt): string {
        if (empty($dt)) {
            return '—';
        }
        try {
            if (class_exists(\App\Modules\Panels\Models\PanelRules::class)) {
                return \App\Modules\Panels\Models\PanelRules::toJalali($dt, true, true);
            }
            if (class_exists(\Sazeh\Core\Support\Jalali::class)) {
                return \Sazeh\Core\Support\Jalali::format($dt, false, true);
            }
            return \Illuminate\Support\Carbon::parse($dt)->format('Y-m-d H:i');
        } catch (\Throwable) {
            return (string) $dt;
        }
    };
@endphp
@section('content')
<div style="display:grid;gap:14px;" dir="rtl">
    <div style="display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:14px 18px;">
        <div>
            <strong>اعلان‌های خوانده‌نشده:</strong>
            <span style="color:var(--pri,#3157c8);font-weight:800;">{{ number_format((int) $unreadCount) }} مورد</span>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('sazeh.notifications.read_all') }}">
                @csrf
                <button type="submit" style="padding:7px 14px;border-radius:9px;border:1px solid var(--pri);background:var(--pri);color:#fff;font-weight:700;cursor:pointer;">
                    علامت‌گذاری همه به‌عنوان خوانده‌شده
                </button>
            </form>
        @endif
    </div>

    @forelse($items as $item)
        <div style="background:{{ $item->status === 'unread' ? '#f8fafc' : '#fff' }};border:1px solid {{ $item->status === 'unread' ? 'var(--pri, #3157c8)' : 'var(--line, #e2e8f0)' }};border-radius:14px;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;gap:12px;">
            <div>
                <div style="font-weight:800;font-size:15px;">{{ $item->title }}</div>
                @if($item->body)
                    <div style="color:var(--muted,#64748b);font-size:13.5px;margin-top:4px;">{{ $item->body }}</div>
                @endif
                <div style="font-size:12px;color:#94a3b8;margin-top:6px;">{{ $fmtJalali($item->created_at) }}</div>
            </div>
            @if($item->status === 'unread')
                <form method="POST" action="{{ route('sazeh.notifications.read', $item->id) }}">
                    @csrf
                    <button type="submit" style="padding:6px 12px;border-radius:8px;border:1px solid var(--line);background:#fff;font-weight:700;cursor:pointer;">
                        خواندم
                    </button>
                </form>
            @endif
        </div>
    @empty
        <div style="background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:14px;padding:28px;text-align:center;color:var(--muted,#64748b);">
            صندوق اعلان‌های شما خالی است.
        </div>
    @endforelse
</div>
@endsection
