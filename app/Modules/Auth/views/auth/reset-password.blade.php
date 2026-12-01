<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تنظیم رمز عبور جدید — {{ $siteName }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: Vazirmatn, IRANSans, Tahoma, system-ui, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 32px;
        }
        h1 { margin: 0 0 8px; font-size: 21px; font-weight: 800; }
        .lead { margin: 0 0 20px; font-size: 13px; color: #475569; line-height: 1.75; }
        .field { margin-bottom: 15px; }
        .lbl { display: block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .input-wrap { position: relative; }
        .inp {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: inherit;
            font-size: 14px;
        }
        .inp.has-eye { padding-left: 44px; }
        .eye-btn {
            position: absolute;
            left: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border: 0;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-primary {
            width: 100%;
            height: 44px;
            border: 0;
            border-radius: 10px;
            background: #0f172a;
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        .alert-err { padding: 11px 14px; border-radius: 10px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 13px; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>تنظیم رمز عبور جدید</h1>
        <p class="lead">رمز عبور جدید حساب کاربری خود را در {{ $siteName }} وارد و تایید کنید.</p>

        @if($errors->any())
            <div class="alert-err">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('auth.password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field">
                <label for="r_email" class="lbl">ایمیل</label>
                <input id="r_email" type="email" name="email" value="{{ old('email', $email) }}" required dir="ltr" class="inp">
            </div>
            <div class="field">
                <label for="r_pass" class="lbl">رمز عبور جدید * (حداقل {{ $passwordMin }} کاراکتر)</label>
                <div class="input-wrap">
                    <input id="r_pass" type="password" name="password" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                    <button type="button" class="eye-btn js-eye-toggle" data-target="r_pass" aria-label="نمایش رمز عبور">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            <div class="field">
                <label for="r_pass_conf" class="lbl">تکرار رمز عبور جدید *</label>
                <div class="input-wrap">
                    <input id="r_pass_conf" type="password" name="password_confirmation" required minlength="{{ $passwordMin }}" dir="ltr" class="inp has-eye">
                    <button type="button" class="eye-btn js-eye-toggle" data-target="r_pass_conf" aria-label="نمایش تکرار رمز عبور">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-primary">ثبت رمز عبور جدید</button>
        </form>
    </div>

    <script>
        document.querySelectorAll('.js-eye-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-target'));
                if (!target) return;
                target.type = target.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>
