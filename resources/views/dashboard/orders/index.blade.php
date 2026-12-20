@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('dashboard.orders_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 m-0">{{ trans('dashboard.orders_title') }}</h1>
</div>

{{-- الفلتر GET: status، و withQueryString() بيحافظ عليه بالـ pagination --}}
<form method="GET" action="{{ route('dashboard.orders.index') }}" class="row g-2 align-items-end mb-4">
    <div class="col-sm-6 col-md-4">
        <label for="status" class="form-label">{{ trans('dashboard.order_status') }}</label>
        <select id="status" name="status" class="form-select">
            <option value="">{{ trans('dashboard.all_statuses') }}</option>
            @foreach (['preparing', 'sent', 'received', 'returned'] as $key)
                <option value="{{ $key }}" @selected((string) $status === $key)>{{ trans('web.status.'.$key) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ trans('dashboard.filter') }}</button>
        <a href="{{ route('dashboard.orders.index') }}" class="btn btn-outline-secondary">{{ trans('dashboard.reset') }}</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ trans('dashboard.borrower') }}</th>
                    <th>{{ trans('dashboard.order_date') }}</th>
                    <th>{{ trans('dashboard.order_total') }}</th>
                    <th>{{ trans('dashboard.order_status') }}</th>
                    <th>{{ trans('dashboard.payment_status') }}</th>
                    <th class="text-end">{{ trans('dashboard.actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->id }}</td>
                    <td>
                        {{ $order->borrower?->name }}
                        <div class="text-body-secondary small" dir="ltr">{{ $order->borrower?->phone }}</div>
                    </td>
                    <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ number_format((float) $order->total_price, 2) }}</td>
                    <td>
                        <span class="badge {{ match ($order->status) { 'sent' => 'text-bg-primary', 'received' => 'text-bg-success', 'returned' => 'text-bg-dark', default => 'text-bg-secondary' } }}">
                            {{ trans('web.status.'.$order->status) }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $order->payment_status === 'paid' ? 'text-bg-success' : 'text-bg-warning' }}">
                            {{ trans('dashboard.payment_'.$order->payment_status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="{{ route('dashboard.orders.show', $order) }}" class="btn btn-outline-primary btn-sm">{{ trans('dashboard.view') }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary">{{ trans('dashboard.no_orders') }}</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $orders->withQueryString()->links() }}
</div>
@endsection
