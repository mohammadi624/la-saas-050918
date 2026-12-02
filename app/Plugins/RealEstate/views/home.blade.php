<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body{font-family:tahoma,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:32px}
        .box{max-width:760px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;box-shadow:0 10px 25px rgba(15,23,42,.05)}
        .btn{display:inline-block;padding:10px 18px;background:#3157c8;color:#fff;border-radius:10px;text-decoration:none;font-weight:700}
    </style>
</head>
<body>
    <div class="box">
        <h1 style="margin-top:0;">{{ $title }}</h1>
        <p>این صفحه اصلی عمومی افزونه <strong>RealEstate</strong> است که از طریق <code dir="ltr">HomeResolverService</code> به هسته متصل شده است.</p>
        <p>وضعیت نمایش از تنظیمات پلتفرم: <strong>{{ $enabled ? 'فعال' : 'غیرفعال' }}</strong></p>
        <a href="{{ route('real_estate.workspace') }}" class="btn">ورود به پنل فضای کاری افزونه</a>
    </div>
</body>
</html>