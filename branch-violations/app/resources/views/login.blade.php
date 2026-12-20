<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ t('تسجيل الدخول', 'Sign in') }}</title>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="lg"><div class="l">
  <div class="logo" style="border:0"><i>{{ icon('shield', 20) }}</i><div><b>{{ t('الضبط الإداري والمراقبة', 'Admin Control & Monitoring') }}</b><small>{{ t('منصة مخالفات الفروع', 'Branch Violations Platform') }}</small></div></div>
  <div style="position:relative"><h2>{!! t('من الرصد إلى الإغلاق،<br>كل خطوة موثّقة.', 'From observation to closure,<br>every step on record.') !!}</h2></div>
  <div></div>
</div>
<div class="r"><form method="post" action="{{ url('/login') }}">@csrf
  <h1 style="margin:0 0 6px;font-size:26px">{{ t('مرحبًا بعودتك', 'Welcome back') }}</h1>
  <p class="mu" style="margin:0 0 26px">{{ t('سجّل الدخول بحساب فريق العمل', 'Sign in with your staff account') }}</p>
  <div style="margin-bottom:14px"><label>{{ t('البريد الإلكتروني', 'Email') }}</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
  <div style="margin-bottom:14px"><label>{{ t('كلمة المرور', 'Password') }}</label><input type="password" name="password" required></div>
  <label style="display:flex;gap:8px;align-items:center;font-weight:500;margin-bottom:20px"><input type="checkbox" name="remember" value="1" style="width:16px;height:16px"> {{ t('تذكرني', 'Remember me') }}</label>
  <button class="btn blk" style="height:44px">{{ t('تسجيل الدخول', 'Sign in') }}</button>
  <p style="text-align:center;margin-top:18px"><a class="mu" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</a></p>
</form></div></div>
</body></html>
