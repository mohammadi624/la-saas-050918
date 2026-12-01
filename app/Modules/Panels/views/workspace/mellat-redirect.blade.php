<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>در حال انتقال به درگاه به‌پرداخت ملت...</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            color: #0f172a;
            font-family: Tahoma, Arial, sans-serif;
            padding: 16px;
        }
        .card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .btn {
            margin-top: 14px;
            padding: 10px 20px;
            border-radius: 9px;
            border: none;
            background: #0f766e;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
    </style>
</head>
<body>
    <div class="card">
        <h3 style="margin:0 0 8px;font-size:17px;">در حال انتقال امن به درگاه پرداخت به‌پرداخت ملت</h3>
        <p style="margin:0;font-size:13.5px;color:#475569;line-height:1.7;">
            لطفاً چند لحظه صبر کنید. در صورت عدم انتقال خودکار، دکمه زیر را بزنید.
        </p>
        <form id="mellatPostForm" method="POST" action="https://bpm.shaparak.ir/pgwchannel/startpay.mellat">
            <input type="hidden" name="RefId" value="{{ $refId }}">
            <button type="submit" class="btn">ورود به صفحه پرداخت ملت</button>
        </form>
    </div>
    <script>
        setTimeout(function () {
            document.getElementById('mellatPostForm').submit();
        }, 120);
    </script>
</body>
</html>
