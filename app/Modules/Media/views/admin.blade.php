@extends('sazeh::layouts.dashboard')
@section('title', 'مدیریت فایل‌ها، سهمیه و صف (Queue)')
@section('heading', 'مرکز کنترل رسانه، سهمیه فضاهای کاری و صف پردازش')

@section('content')
<div class="grid g4" style="margin-bottom:16px">
    <div class="stat">
        <b>{{ $totalFiles }}</b>
        <span>کل فایل‌های ثبت‌شده</span>
    </div>
    <div class="stat">
        <b>{{ $totalHumanBytes }}</b>
        <span>حجم کل مصرفی پلتفرم</span>
    </div>
    <div class="stat">
        <b>{{ $queue['pending'] }}</b>
        <span>کارهای در صف (Queue: {{ $queue['connection'] }})</span>
    </div>
    <div class="stat">
        <b>{{ $queue['failed'] }}</b>
        <span>Jobهای ناموفق</span>
    </div>
</div>

<div class="card">
    <div class="row" style="justify-content:space-between;margin-bottom:10px">
        <div>
            <h2 style="margin:0">وضعیت صف پردازش پس‌زمینه (Laravel Queue)</h2>
            <p class="desc" style="margin:4px 0 0">
                درایور فعال: <code dir="ltr">{{ $queue['connection'] }}</code>
                · کتابخانه پردازش تصویر GD: <strong>{{ $queue['gd_available'] ? 'فعال (ساخت خودکار Thumbnail)' : 'غیرفعال' }}</strong>
                · فایل‌های در انتظار پردازش: <strong>{{ $pendingMedia }}</strong>
            </p>
        </div>
        <div class="row">
            <form method="post" action="{{ route('admin.media.queue.run') }}" style="margin:0">
                @csrf
                <button type="submit" class="btn pri">اجرای دستی صف همین الان</button>
            </form>
            @if($queue['failed'] > 0)
                <form method="post" action="{{ route('admin.media.queue.retry') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn">تلاش مجدد ناموفق‌ها</button>
                </form>
                <form method="post" action="{{ route('admin.media.queue.flush') }}" style="margin:0" data-confirm="تمام رکوردهای failed_jobs پاکسازی شوند؟">
                    @csrf
                    <button type="submit" class="btn danger">پاکسازی خطاهای صف</button>
                </form>
            @endif
        </div>
    </div>
    <div style="background:#0f172a;color:#a7f3d0;padding:11px 14px;border-radius:10px;font-family:Consolas,monospace;font-size:12.5px" dir="ltr">
        php artisan queue:work --tries=3 &nbsp;&nbsp;|&nbsp;&nbsp; php artisan sazeh:verify &nbsp;&nbsp;|&nbsp;&nbsp; php artisan test
    </div>
</div>

<div class="card">
    <h2>سهمیه فضای ذخیره‌سازی هر فضای کاری (Workspace Quotas)</h2>
    <p class="desc">مقدار <strong>0</strong> به معنای سهمیه نامحدود است. پیش‌فرض پلتفرم: {{ $cfg['media_default_quota_mb'] }} مگابایت (قابل تغییر در بخش ۱۵ تنظیمات پلتفرم).</p>
    @if(empty($workspaceQuotas))
        <p class="muted">هنوز فضای کاری فعالی ثبت نشده است.</p>
    @else
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>فضای کاری</th>
                        <th>فایل‌ها</th>
                        <th>مصرف فعلی</th>
                        <th>سهمیه فعلی</th>
                        <th>درصد مصرف</th>
                        <th>تنظیم سهمیه (MB)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($workspaceQuotas as $wq)
                        <tr>
                            <td>{{ $wq['workspace_id'] }}</td>
                            <td>
                                <strong>{{ $wq['workspace_name'] }}</strong>
                                @if(!empty($wq['workspace_slug']))
                                    <div class="small muted" dir="ltr">{{ $wq['workspace_slug'] }}</div>
                                @endif
                            </td>
                            <td>{{ $wq['files_count'] }}</td>
                            <td>{{ $wq['human_used'] }}</td>
                            <td>{{ $wq['human_quota'] }}</td>
                            <td>{{ $wq['unlimited'] ? 'نامحدود' : ($wq['percent'] . '%') }}</td>
                            <td>
                                <form method="post" action="{{ route('admin.media.workspace-quota', $wq['workspace_id']) }}" class="row" style="margin:0">
                                    @csrf
                                    <input type="number" name="quota_mb" min="0" value="{{ $wq['quota_mb'] }}" style="width:95px" dir="ltr">
                                    <button type="submit" class="btn">ذخیره</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="row" style="justify-content:space-between;margin-bottom:12px">
        <h2 style="margin:0">فایل‌های اخیر کل سیستم ({{ count($files) }})</h2>
        <a href="{{ route('sazeh.media.index') }}" class="btn">باز کردن مخزن فایل من</a>
    </div>
    @if(empty($files))
        <p class="muted">هیچ فایلی یافت نشد.</p>
    @else
        <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>نام فایل</th>
                        <th>فضای کاری</th>
                        <th>نوع / حجم</th>
                        <th>وضعیت صف</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($files as $f)
                        <tr>
                            <td>#{{ $f->id }}</td>
                            <td>
                                <strong>{{ $f->original_name }}</strong>
                                <div class="small muted">{{ $f->collection }}</div>
                            </td>
                            <td>{{ $f->workspace_id ? ('فضا #' . $f->workspace_id) : 'پلتفرم مرکزی' }}</td>
                            <td>{{ $f->extension }} · {{ $mediaService->formatBytes((int) $f->size_bytes) }}</td>
                            <td>{{ $f->processing_status }}</td>
                            <td>
                                <div class="row">
                                    <a href="{{ route('sazeh.media.download', $f->id) }}" class="btn" download>دانلود</a>
                                    <form method="post" action="{{ route('admin.media.destroy', $f->id) }}" style="margin:0" data-confirm="فایل #{{ $f->id }} حذف شود؟">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn danger">حذف</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
