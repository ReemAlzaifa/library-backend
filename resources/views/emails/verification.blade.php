<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $lang === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif;">
    <p>{{ __('mail.verification.greeting', [], $lang) }}</p>
    <p>{{ __('mail.verification.body', ['minutes' => $minutes], $lang) }}</p>
    <p style="font-size: 28px; letter-spacing: 6px; font-weight: bold;">{{ $code }}</p>
    <p>{{ __('mail.verification.ignore', [], $lang) }}</p>
</body>
</html>