@extends('public-customer::layouts.portal')
@section('title', 'پروفایل و نشانی')
@section('heading', 'پروفایل و نشانی ارسال')

@section('content')
<div class="card" style="max-width:780px;">
    <h2>اطلاعات فردی و تماس مشتری</h2>
    <form action="{{ route('customer.profile.update') }}" method="POST">
        @csrf
        <div class="grid g2">
            <div class="fg">
                <label for="pf_first">نام *</label>
                <input id="pf_first" type="text" name="first_name" value="{{ old('first_name', $user->first_name ?? '') }}" required class="inp">
            </div>
            <div class="fg">
                <label for="pf_last">نام خانوادگی *</label>
                <input id="pf_last" type="text" name="last_name" value="{{ old('last_name', $user->last_name ?? '') }}" required class="inp">
            </div>
            <div class="fg">
                <label for="pf_mobile">شماره موبایل (ثبت‌شده)</label>
                <input id="pf_mobile" type="text" value="{{ $user->mobile ?? '—' }}" dir="ltr" disabled class="inp" style="background:#f8fafc;">
            </div>
            <div class="fg">
                <label for="pf_email">ایمیل</label>
                <input id="pf_email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" dir="ltr" placeholder="name@example.com" class="inp">
            </div>
            <div class="fg">
                <label for="pf_ncode">کد ملی (۱۰ رقم)</label>
                <input id="pf_ncode" type="text" name="national_code" value="{{ old('national_code', $user->national_code ?? '') }}" dir="ltr" maxlength="10" class="inp">
            </div>
            <div class="fg">
                <label for="pf_phone">تلفن ثابت</label>
                <input id="pf_phone" type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" dir="ltr" maxlength="15" class="inp">
            </div>
            <div class="fg">
                <label for="pf_prov">استان</label>
                <input id="pf_prov" type="text" name="province" value="{{ old('province', $user->province ?? '') }}" class="inp">
            </div>
            <div class="fg">
                <label for="pf_city">شهر</label>
                <input id="pf_city" type="text" name="city" value="{{ old('city', $user->city ?? '') }}" class="inp">
            </div>
            <div class="fg">
                <label for="pf_postal">کد پستی (۱۰ رقم)</label>
                <input id="pf_postal" type="text" name="postal_code" value="{{ old('postal_code', $user->postal_code ?? '') }}" dir="ltr" maxlength="10" class="inp">
            </div>
        </div>
        <div class="fg">
            <label for="pf_addr">نشانی کامل</label>
            <textarea id="pf_addr" name="address" rows="3" class="inp">{{ old('address', $user->address ?? '') }}</textarea>
        </div>
        <button type="submit" class="btn btn-pri">ذخیره تغییرات پروفایل</button>
    </form>
</div>
@endsection
