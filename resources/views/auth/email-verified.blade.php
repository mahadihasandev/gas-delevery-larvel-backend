<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Email Verified — {{ config('gasdelivery.business_name') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #F8FAFC; color: #0F172A; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 24px; }
        .card { background: #fff; border: 1px solid #E2E8F0; border-radius: 20px; padding: 36px 28px; max-width: 420px; width: 100%; text-align: center; box-shadow: 0 12px 30px rgba(15,41,66,.08); }
        .badge { width: 64px; height: 64px; border-radius: 999px; background: #DCFCE7; color: #16A34A; display: inline-flex; align-items: center; justify-content: center; font-size: 32px; margin-bottom: 16px; }
        h1 { margin: 0 0 8px; font-size: 22px; color: #0F2942; }
        p { margin: 0 0 20px; color: #475569; line-height: 1.5; font-size: 15px; }
        .pill { display: inline-block; padding: 10px 18px; border-radius: 12px; background: #E65100; color: #fff; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">&#10003;</div>
        <h1>{{ $alreadyVerified ? 'Email Already Verified' : 'Email Verified!' }}</h1>
        <p>Hi {{ $user->name }}, your email <strong>{{ $user->email }}</strong> is verified. You can return to the {{ config('gasdelivery.business_name') }} app and place your LPG cylinder order.</p>
        <span class="pill">Ready to Order in App</span>
    </div>
</body>
</html>
