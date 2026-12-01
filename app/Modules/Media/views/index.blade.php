@extends('sazeh::layouts.dashboard')
@section('title', 'مدیریت فایل و رسانه')
@section('heading', 'سرویس مرکزی مدیریت فایل و تصویر')

@push('head')
<style>
.md-quota-card{display:grid;gap:12px}
.md-bar-track{height:11px;border-radius:999px;background:#e2e8f0;overflow:hidden}
.md-bar-fill{height:100%;border-radius:999px;background:linear-gradient(90deg,var(--pri),#10b981);transition:width .25s ease}
.md-bar-fill.is-warn{background:linear-gradient(90deg,#f59e0b,#d97706)}
.md-bar-fill.is-danger{background:linear-gradient(90deg,#ef4444,#dc2626)}
.md-drop{
    border:2px dashed #cbd5e1;border-radius:14px;padding:18px;background:#f8fafc;
    display:grid;gap:12px;transition:border-color .15s,background .15s;
}
.md-drop.dragover{border-color:var(--pri);background:var(--pri2)}
.md-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(215px,1fr));gap:14px}
.md-item{
    background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;
    display:flex;flex-direction:column;transition:box-shadow .15s,border-color .15s;
}
.md-item:hover{box-shadow:var(--shadow-md);border-color:#cbd5e1}
.md-thumb{
    height:150px;background:#f1f5f9;display:grid;place-items:center;overflow:hidden;position:relative;
    border-bottom:1px solid #f1f5f9;
}
.md-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.md-ext-badge{
    padding:8px 14px;border-radius:11px;background:#fff;border:1px solid var(--line);
    font-family:Consolas,monospace;font-weight:800;font-size:14px;color:var(--pri);text-transform:uppercase;
}
.md-status{
    position:absolute;top:8px;left:8px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;
    background:rgba(15,23,42,.75);color:#fff;
}
.md-status.is-ready{background:#059669}
.md-status.is-pending{background:#d97706}
.md-body{padding:11px 12px;display:grid;gap:6px;flex:1}
.md-name{font-size:13px;font-weight:700;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.md-meta{font-size:11.5px;color:var(--muted);display:flex;justify-content:space-between;gap:6px}
.md-acts{padding:9px 12px;border-top:1px solid #f1f5f9;display:flex;gap:6px;flex-wrap:wrap;background:#fcfdff}
.md-acts .btn{padding:4px 9px;font-size:11.5px;border-radius:8px}
</style>
@endpush

@section('content')
<div class="grid g4" style="margin-bottom:16px">
    <div class="stat">
        <b>{{ $quota['human_used'] }}</b>
        <span>فضای مصرف‌شده</span>
    </div>
    <div class="stat">
        <b>{{ $quota['human_quota'] }}</b>
        <span>سهمیه کل این فضا</span>
    </div>
    <div class="stat">
        <b>{{ $quota['human_remaining'] }}</b>
        <span>فضای باقی‌مانده</span>
    </div>
    <div class="stat">
        <b>{{ $quota['files_count'] }} فایل ({{ $quota['images_count'] }} تصویر)</b>
        <span>تعداد کل فایل‌ها</span>
    </div>
</div>

<div class="card md-quota-card">
    <div class="row" style="justify-content:space-between">
        <div>
            <h2 style="margin:0">وضعیت سهمیه ذخیره‌سازی</h2>
            <p class="desc" style="margin:4px 0 0">
                @if($workspace)
                    فضای کاری: <strong>{{ $workspace->name }}</strong>
                @else
                    مخزن فایل‌های مرکزی مدیریت پلتفرم
                @endif
                · حداکثر حجم هر فایل: <strong>{{ $cfg['media_max_file_size_mb'] }} مگابایت</strong>
                · وضعیت صف پردازش تصویر: <strong>{{ !empty($cfg['queue_enabled_for_media']) ? 'فعال' : 'آنی (Sync)' }}</strong>
            </p>
        </div>
        @if($isPlatformAdmin && Route::has('admin.media.index'))
            <a href="{{ route('admin.media.index') }}" class="btn pri">مدیریت سهمیه‌ها و صف (Queue)</a>
        @endif
    </div>
    @if(!$quota['unlimited'])
        @php
            $pct = (int) $quota['percent'];
            $barClass = $pct >= 90 ? 'is-danger' : ($pct >= 75 ? 'is-warn' : '');
        @endphp
        <div>
            <div class="row" style="justify-content:space-between;margin-bottom:6px;font-size:12.5px">
                <span>مصرف فعلی: {{ $pct }}٪</span>
                <span class="muted">{{ $quota['human_used'] }} / {{ $quota['human_quota'] }}</span>
            </div>
            <div class="md-bar-track">
                <div class="md-bar-fill {{ $barClass }}" style="width:{{ $pct }}%"></div>
            </div>
        </div>
    @endif
</div>

<div class="card">
    <h2>آپلود فایل یا تصویر جدید</h2>
    <form method="post" action="{{ route('sazeh.media.upload') }}" enctype="multipart/form-data" class="md-drop" id="mdDropZone">
        @csrf
        <div class="grid g2">
            <label class="f" style="margin:0">
                <span>انتخاب فایل‌ها (امکان انتخاب چند فایل هم‌زمان)</span>
                <input type="file" name="files[]" id="mdFilesInput" multiple required>
            </label>
            <label class="f" style="margin:0">
                <span>دسته‌بندی / کالکشن</span>
                <select name="collection">
                    <option value="general">عمومی (general)</option>
                    <option value="images">تصاویر سایت / فروشگاه</option>
                    <option value="logos">لوگو و برندینگ</option>
                    <option value="documents">مدارک و مستندات</option>
                    <option value="plugins">داده افزونه‌ها</option>
                </select>
            </label>
        </div>
        <div class="row" style="justify-content:space-between">
            <span class="small muted">پسوندهای مجاز: {{ $cfg['media_allowed_extensions'] }}</span>
            <button type="submit" class="btn pri">آپلود و ثبت در مخزن مرکزی</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="row" style="justify-content:space-between;margin-bottom:14px">
        <h2 style="margin:0">کتابخانه فایل‌ها ({{ count($files) }})</h2>
        <form method="get" action="{{ route('sazeh.media.index') }}" class="row" style="margin:0">
            <input type="text" name="q" value="{{ $filters['search'] ?? '' }}" placeholder="جستجوی نام فایل..." style="width:190px">
            <select name="type">
                <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>همه فایل‌ها</option>
                <option value="image" @selected(($filters['type'] ?? '') === 'image')>فقط تصاویر</option>
                <option value="doc" @selected(($filters['type'] ?? '') === 'doc')>اسناد و آرشیو</option>
            </select>
            <button type="submit" class="btn">فیلتر</button>
        </form>
    </div>

    @if(empty($files))
        <p class="muted">هنوز فایلی در این مخزن آپلود نشده است.</p>
    @else
        <div class="md-grid">
            @foreach($files as $f)
                @php
                    $isImg = str_starts_with((string) $f->mime_type, 'image/');
                    $previewUrl = route('sazeh.media.preview', $f->id);
                    $thumbUrl = route('sazeh.media.preview', ['id' => $f->id, 'thumb' => 1]);
                    $downloadUrl = route('sazeh.media.download', $f->id);
                    $humanSz = $f->size_bytes >= 1048576
                        ? round($f->size_bytes / 1048576, 2) . ' MB'
                        : round($f->size_bytes / 1024, 1) . ' KB';
                @endphp
                <div class="md-item">
                    <div class="md-thumb">
                        @if($isImg)
                            <img src="{{ $thumbUrl }}" alt="{{ $f->original_name }}" loading="lazy">
                        @else
                            <span class="md-ext-badge">{{ $f->extension ?: 'FILE' }}</span>
                        @endif
                        <span class="md-status {{ $f->processing_status === 'ready' ? 'is-ready' : 'is-pending' }}">
                            {{ $f->processing_status === 'ready' ? 'آماده' : 'در صف' }}
                        </span>
                    </div>
                    <div class="md-body">
                        <div class="md-name" title="{{ $f->original_name }}">{{ $f->original_name }}</div>
                        <div class="md-meta">
                            <span>{{ $humanSz }} @if($f->width && $f->height)· {{ $f->width }}×{{ $f->height }}@endif</span>
                            <span>{{ $f->collection }}</span>
                        </div>
                    </div>
                    <div class="md-acts">
                        <button type="button" class="btn" onclick="navigator.clipboard?.writeText('{{ $previewUrl }}'); if(window.sazehToast){window.sazehToast('لینک فایل کپی شد.', 'ok');}">کپی لینک</button>
                        <a href="{{ $downloadUrl }}" class="btn" download>دانلود</a>
                        <form method="post" action="{{ route('sazeh.media.destroy', $f->id) }}" style="margin:0;margin-right:auto" data-confirm="آیا از حذف دائمی فایل «{{ $f->original_name }}» مطمئن هستید؟">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn danger">حذف</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function(){
    var dz = document.getElementById('mdDropZone');
    var inp = document.getElementById('mdFilesInput');
    if(!dz || !inp) return;
    ['dragenter','dragover'].forEach(function(ev){
        dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.add('dragover'); });
    });
    ['dragleave','drop'].forEach(function(ev){
        dz.addEventListener(ev, function(e){ e.preventDefault(); dz.classList.remove('dragover'); });
    });
    dz.addEventListener('drop', function(e){
        if(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length){
            inp.files = e.dataTransfer.files;
            if(window.sazehToast) window.sazehToast(e.dataTransfer.files.length + ' فایل آماده آپلود شد.', 'info');
        }
    });
})();
</script>
@endpush
