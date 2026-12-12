@php($rtl = app()->getLocale() === 'ar')
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', trans('web.app_name'))</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/{{ $rtl ? 'bootstrap.rtl.min.css' : 'bootstrap.min.css' }}">
    @stack('styles')
</head>
<body class="bg-body-tertiary">
<nav class="navbar bg-body border-bottom mb-4">
    <div class="container">
        <span class="navbar-brand">{{ trans('web.app_name') }}</span>
        @auth
            @if (auth()->user()->role === 'owner')
                <div class="nav">
                    <a class="nav-link" href="{{ route('dashboard.books.index') }}">{{ trans('dashboard.nav_books') }}</a>
                    <a class="nav-link" href="{{ route('dashboard.orders.index') }}">{{ trans('dashboard.nav_orders') }}</a>
                    <a class="nav-link" href="{{ route('dashboard.report') }}">{{ trans('dashboard.nav_report') }}</a>
                </div>
            @endif
        @endauth
        <div class="d-flex gap-2 align-items-center">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('locale.switch', $rtl ? 'en' : 'ar') }}">{{ trans('web.switch_language') }}</a>
            @auth
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">{{ trans('web.logout') }}</button>
                </form>
            @endauth
        </div>
    </div>
</nav>
<main class="container pb-5">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @foreach (['book', 'status'] as $key)
        @foreach ($errors->get($key) as $message)
            <div class="alert alert-danger">{{ $message }}</div>
        @endforeach
    @endforeach
    @yield('content')
</main>
@stack('scripts')
</body>
</html>