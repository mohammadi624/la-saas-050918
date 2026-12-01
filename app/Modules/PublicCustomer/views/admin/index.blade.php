@extends('sazeh::layouts.dashboard')
@section('title', 'مشتریان عمومی')
@section('heading', 'مدیریت مشتریان و خریداران عمومی')

@section('content')
<div class="grid g4" style="margin-bottom:14px;">
    <div class="stat">
        <b>{{ number_format($stats['total_customers']) }}</b>
        <span>کل مشتریان عمومی</span>
    </div>
    <div class="stat">
        <b>{{ number_format($stats['pure_customers']) }}</b>
        <span>مشتریان خالص (بدون پنل SaaS)</span>
    </div>
    <div class="stat">
        <b>{{ number_format($stats['otp_verified']) }}</b>
        <span>تاییدشده با پیامک</span>
    </div>
    <div class="stat">
        <b>{{ number_format($stats['wallet_sum']) }} <small>تومان</small></b>
        <span>مجموع موجودی کیف پول مشتریان</span>
    </div>
</div>

<div class="card" style="margin-bottom:14px;">
    <form method="GET" action="{{ route('admin.public-customers.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <input type="text" name="q" value="{{ $search }}" placeholder="جستجو با نام، موبایل، ایمیل یا کد معرف..." style="flex:1;min-width:220px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:10px;">
        <select name="status" style="padding:8px 12px;border:1px solid #cbd5e1;border-radius:10px;">
            <option value="">همه وضعیت‌ها</option>
            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>فعال</option>
            <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>تعلیق‌شده</option>
        </select>
        <button type="submit" class="btn">جستجو</button>
        @if($search !== '' || $statusFilter !== '')
            <a href="{{ route('admin.public-customers.index') }}" class="btn out">حذف فیلتر</a>
        @endif
    </form>
</div>

<div class="card">
    @if($rows->isEmpty())
        <p class="desc">هنوز هیچ مشتری عمومی مطابق این جستجو ثبت نشده است.</p>
    @else
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>نام و موبایل</th>
                        <th>نوع حساب</th>
                        <th>تایید پیامکی</th>
                        <th>کد معرف</th>
                        <th>موجودی کیف پول</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $r)
                        @php($isActive = strtolower((string) ($r->user_status ?? 'active')) === 'active')
                        <tr>
                            <td>{{ $r->account_id }}</td>
                            <td>
                                <b>{{ $r->full_name }}</b>
                                <div class="small" dir="ltr" style="text-align:right;">{{ $r->mobile }} @if($r->email)· {{ $r->email }}@endif</div>
                            </td>
                            <td>
                                @if(!empty($r->platform_role_id) || ($r->workspace_count ?? 0) > 0)
                                    <span class="tag" style="background:#dbeafe;color:#1e40af;">مشتری + دارای پنل SaaS</span>
                                @else
                                    <span class="tag" style="background:#f3e8ff;color:#6b21a8;">مشتری عمومی خالص</span>
                                @endif
                            </td>
                            <td>
                                @if(!empty($r->otp_verified))
                                    <span class="tag ok">تاییدشده</span>
                                @else
                                    <span class="tag warn">عادی</span>
                                @endif
                            </td>
                            <td dir="ltr">{{ $r->referral_code }}</td>
                            <td><b>{{ number_format((int) $r->available_minor) }}</b> تومان</td>
                            <td>
                                <span class="tag {{ $isActive ? 'ok' : 'no' }}">{{ $isActive ? 'فعال' : 'تعلیق' }}</span>
                            </td>
                            <td>
                                @if(!empty($r->user_id) && empty($r->platform_role_id))
                                    <form method="POST" action="{{ route('admin.public-customers.toggle-status', $r->user_id) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="btn sm {{ $isActive ? 'out' : '' }}">
                                            {{ $isActive ? 'تعلیق حساب' : 'فعال‌سازی' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="small">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">
            {{ $rows->links() }}
        </div>
    @endif
</div>
@endsection
