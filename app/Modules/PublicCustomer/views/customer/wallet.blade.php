@extends('public-customer::layouts.portal')
@section('title', 'کیف پول و معرف')
@section('heading', 'کیف پول، کد معرف و درخواست تسویه')

@section('content')
<div class="grid g4" style="margin-bottom:16px;">
    <div class="stat">
        <b>{{ number_format($availableBalance) }} تومان</b>
        <span>موجودی قابل برداشت</span>
    </div>
    <div class="stat">
        <b>{{ number_format($pendingBalance) }} تومان</b>
        <span>موجودی معلق (در انتظار مهلت)</span>
    </div>
    <div class="stat">
        <b>{{ number_format($totalEarned) }} تومان</b>
        <span>کل درآمد تاییدشده</span>
    </div>
    <div class="stat">
        <b>{{ number_format($totalPaidOut) }} تومان</b>
        <span>کل تسویه‌شده</span>
    </div>
</div>

<div class="grid g2" style="margin-bottom:16px;">
    <div class="card">
        <h2>اطلاعات بانکی و شبا</h2>
        <form action="{{ route('customer.wallet.bank') }}" method="POST">
            @csrf
            <div class="fg">
                <label for="wb_sheba">شماره شبا (IR + ۲۴ رقم) *</label>
                <input id="wb_sheba" type="text" name="sheba_number" value="{{ old('sheba_number', $user->sheba_number ?? '') }}" dir="ltr" placeholder="IR000000000000000000000000" required class="inp">
            </div>
            <div class="grid g2">
                <div class="fg">
                    <label for="wb_bank">نام بانک</label>
                    <input id="wb_bank" type="text" name="bank_name" value="{{ old('bank_name', $user->bank_name ?? '') }}" class="inp">
                </div>
                <div class="fg">
                    <label for="wb_holder">نام صاحب حساب</label>
                    <input id="wb_holder" type="text" name="account_holder" value="{{ old('account_holder', $user->account_holder ?? ($user->name ?? '')) }}" class="inp">
                </div>
            </div>
            <button type="submit" class="btn btn-out">ذخیره حساب بانکی</button>
        </form>
    </div>

    <div class="card">
        <h2>درخواست تسویه حساب</h2>
        <p class="small" style="margin-top:0;">حداقل مبلغ قابل برداشت: <b>{{ number_format($cfg['min_payout_amount']) }} تومان</b></p>
        <form action="{{ route('customer.wallet.payout') }}" method="POST">
            @csrf
            <div class="fg">
                <label for="wp_amt">مبلغ تسویه (تومان) *</label>
                <input id="wp_amt" type="number" name="amount_minor" value="{{ old('amount_minor', $availableBalance) }}" min="1" required dir="ltr" class="inp">
            </div>
            <div class="fg">
                <label for="wp_iban">شماره شبا مقصد *</label>
                <input id="wp_iban" type="text" name="iban" value="{{ old('iban', $user->sheba_number ?? '') }}" dir="ltr" required placeholder="IR..." class="inp">
            </div>
            <button type="submit" class="btn btn-pri">ثبت درخواست تسویه</button>
        </form>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <h2>تاریخچه درخواست‌های تسویه</h2>
    @if($payoutRequests->isEmpty())
        <p class="small">تاکنون درخواست تسویه‌ای ثبت نشده است.</p>
    @else
        <div class="tbl-wrap">
            <table>
                <thead><tr><th>کد</th><th>مبلغ</th><th>شبا</th><th>وضعیت</th><th>پیگیری بانکی</th></tr></thead>
                <tbody>
                    @foreach($payoutRequests as $p)
                        <tr>
                            <td dir="ltr">PAY-{{ $p->id }}</td>
                            <td><b>{{ number_format((int) $p->amount_minor) }}</b> تومان</td>
                            <td dir="ltr">{{ $p->iban }}</td>
                            <td>
                                @if($p->status === 'paid')<span class="pill pill-ok">پرداخت‌شده</span>
                                @elseif($p->status === 'rejected')<span class="pill pill-no">ردشده</span>
                                @else<span class="pill pill-warn">در انتظار</span>@endif
                            </td>
                            <td dir="ltr">{{ $p->tracking_code ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <h2>دفتر کل تراکنش‌های کیف پول</h2>
    @if($transactions->isEmpty())
        <p class="small">تراکنشی ثبت نشده است.</p>
    @else
        <div class="tbl-wrap">
            <table>
                <thead><tr><th>کد مرجع</th><th>شرح</th><th>نوع</th><th>مبلغ</th><th>وضعیت</th></tr></thead>
                <tbody>
                    @foreach($transactions as $tx)
                        <tr>
                            <td dir="ltr">{{ $tx->reference_code ?? '—' }}</td>
                            <td>{{ $tx->description ?? $tx->kind }}</td>
                            <td>{{ $tx->direction === 'credit' ? 'واریز' : 'برداشت' }}</td>
                            <td><b>{{ number_format((int) $tx->amount_minor) }}</b> تومان</td>
                            <td><span class="pill {{ $tx->status === 'released' ? 'pill-ok' : 'pill-warn' }}">{{ $tx->status === 'released' ? 'آزادشده' : 'معلق' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
