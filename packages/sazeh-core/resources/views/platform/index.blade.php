@extends('sazeh::layouts.dashboard')

@section('heading', 'پیکربندی پلتفرم')

@section('content')
    <div class="card">
        <h2>تست موفقیت‌آمیز!</h2>
        <p>اگر این متن را همراه با سایدبار (منوی سمت راست) می‌بینید، یعنی ساختار قالب درست شده است.</p>
        <hr>
        <p>گروه‌های تنظیمات: {{ count($groups) }} عدد</p>
        <p>فیلدهای ثبت‌نام: {{ count($registrationFields) }} عدد</p>
        <p>لاگ‌های ممیزی: {{ count($auditLogs) }} عدد</p>
    </div>
@endsection