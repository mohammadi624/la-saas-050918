<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">⚙️ مدیریت تنظیمات پلتفرم</h5>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form action="{{ route('admin.platform-config.settings.update', ['group' => $group ?? 'general']) }}" method="POST">
            @csrf
            @method('PUT')
            
            <!-- فیلدها و تنظیمات فرم -->
            <div class="mb-3">
                <button type="submit" class="btn btn-success">ذخیره تغییرات</button>
            </div>
        </form>
    </div>
</div>
