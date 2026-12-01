@extends('public-customer::layouts.portal')
@section('title', 'ایجاد پنل کسب‌وکار')
@section('heading', 'ارتقا به خریدار پنل / فروشنده (SaaS)')

@section('content')
<div class="card" style="max-width:640px;">
    <h2>ساخت فضای کاری اختصاصی</h2>
    <p class="small" style="margin-top:0;">
        با تکمیل فرم زیر، بدون تغییر در کیف پول و سوابق قبلی‌تان، یک فضای کاری اختصاصی برایتان ساخته می‌شود و می‌توانید پلن اشتراک مناسب کسب‌وکار خود را انتخاب و فعال کنید.
    </p>
    <form action="{{ route('customer.upgrade.store') }}" method="POST">
        @csrf
        <div class="fg">
            <label for="up_ws">نام فروشگاه، دفتر یا کسب‌وکار شما *</label>
            <input id="up_ws" type="text" name="workspace_name" value="{{ old('workspace_name') }}" required placeholder="مثلاً فروشگاه آنلاین آسمان" class="inp">
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-pri">ایجاد پنل و مشاهده پلن‌ها</button>
            <a href="{{ route('customer.dashboard') }}" class="btn btn-out">بازگشت به حساب مشتری</a>
        </div>
    </form>
</div>
@endsection
