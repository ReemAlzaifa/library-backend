@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('web.login_title'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h1 class="h4 mb-3">{{ trans('web.login_title') }}</h1>
                <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="phone" class="form-label">{{ trans('web.phone') }}</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" inputmode="numeric" autocomplete="username" dir="ltr" class="form-control @error('phone') is-invalid @enderror" required autofocus>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">{{ trans('web.password') }}</label>
                        <input type="password" id="password" name="password" autocomplete="current-password" dir="ltr" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ trans('web.login_button') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection