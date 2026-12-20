@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('dashboard.order_number', ['id' => $order->id]))

@section('content')
@php
    // الانتقال للأمام فقط: preparing -> sent -> received
    $next = ['preparing' => 'sent', 'sent' => 'received', 'received' => 'returned'][$order->status] ?? null;
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 m-0">{{ trans('dashboard.order_number', ['id' => $order->id]) }}</h1>
    <a href="{{ route('dashboard.orders.index') }}" class="btn btn-outline-secondary btn-sm">{{ trans('dashboard.back_to_orders') }}</a>
</div>

{{-- رسائل النجاح وأخطاء book و status بيعرضها الـ layout، بس أخطاء payment_status بتنعرض هون --}}
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">{{ trans('dashboard.order_info') }}</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ trans('dashboard.borrower') }}</dt>
                    <dd class="col-sm-8">
                        {{ $order->borrower?->name }}
                        <span class="text-body-secondary" dir="ltr">{{ $order->borrower?->phone }}</span>
                    </dd>

                    <dt class="col-sm-4">{{ trans('dashboard.order_date') }}</dt>
                    <dd class="col-sm-8">{{ $order->created_at->format('Y-m-d H:i') }}</dd>

                    <dt class="col-sm-4">{{ trans('dashboard.order_status') }}</dt>
                    <dd class="col-sm-8">
                        <span class="badge {{ match ($order->status) { 'sent' => 'text-bg-primary', 'received' => 'text-bg-success', 'returned' => 'text-bg-dark', default => 'text-bg-secondary' } }}">
                            {{ trans('web.status.'.$order->status) }}
                        </span>
                    </dd>

                    <dt class="col-sm-4">{{ trans('dashboard.payment_method') }}</dt>
                    <dd class="col-sm-8">{{ trans('dashboard.method_'.$order->payment_method) }}</dd>

                    <dt class="col-sm-4">{{ trans('dashboard.payment_status') }}</dt>
                    <dd class="col-sm-8">
                        <span class="badge {{ $order->payment_status === 'paid' ? 'text-bg-success' : 'text-bg-warning' }}">
                            {{ trans('dashboard.payment_'.$order->payment_status) }}
                        </span>
                    </dd>

                    <dt class="col-sm-4">{{ trans('dashboard.delivery_address') }}</dt>
                    <dd class="col-sm-8">{{ $order->address }}</dd>

                    <dt class="col-sm-4">{{ trans('dashboard.order_total') }}</dt>
                    <dd class="col-sm-8 fw-semibold">{{ number_format((float) $order->total_price, 2) }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h6 mb-3">{{ trans('dashboard.order_books') }}</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ trans('dashboard.title') }}</th>
                                <th>{{ trans('dashboard.quantity') }}</th>
                                <th>{{ trans('dashboard.unit_price') }}</th>
                                <th>{{ trans('dashboard.return_date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($order->items as $item)
                            @php
                                $days = (int) now()->startOfDay()->diffInDays($item->return_date->copy()->startOfDay(), false);
                            @endphp
                            <tr>
                                <td>{{ $item->book?->title ?? '—' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td>
                                    {{ $item->return_date->format('Y-m-d') }}
                                    <div class="small {{ $days < 0 ? 'text-danger' : 'text-body-secondary' }}">
                                        {{ $days < 0 ? trans('dashboard.days_overdue', ['count' => abs($days)]) : trans('dashboard.days_remaining', ['count' => $days]) }}
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">{{ trans('dashboard.order_status') }}</h2>
                @if ($next)
                    <form method="POST" action="{{ route('dashboard.orders.status', $order) }}" class="m-0"
                          @if (in_array($next, ['sent', 'returned'], true)) onsubmit="return confirm(@js(trans('dashboard.confirm_'.$next)))" @endif>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $next }}">
                        <button type="submit" class="btn btn-primary">
                            {{ trans('dashboard.mark_'.$next) }}
                        </button>
                    </form>
                @else
                    <span class="badge text-bg-dark">{{ trans('web.status.returned') }}</span>
                @endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">{{ trans('dashboard.payment_status') }}</h2>
                <form method="POST" action="{{ route('dashboard.orders.payment', $order) }}" class="d-flex gap-2 align-items-start m-0">
                    @csrf
                    @method('PATCH')
                    <div class="flex-grow-1">
                        <select name="payment_status" class="form-select @error('payment_status') is-invalid @enderror">
                            @foreach (['unpaid', 'paid'] as $key)
                                <option value="{{ $key }}" @selected(old('payment_status', $order->payment_status) === $key)>{{ trans('dashboard.payment_'.$key) }}</option>
                            @endforeach
                        </select>
                        @error('payment_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-outline-primary">{{ trans('dashboard.update_payment') }}</button>
                </form>
            </div>
        </div>

        @if ($order->payment_method === 'transfer')
            <div class="card">
                <div class="card-body">
                    <h2 class="h6 mb-3">{{ trans('dashboard.payment_proof') }}</h2>
                    @if ($order->paymentProof)
                        <a href="{{ route('dashboard.orders.proof', $order) }}" class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener">
                            {{ trans('dashboard.download_proof') }}
                        </a>
                    @else
                        <p class="text-body-secondary small m-0">{{ trans('dashboard.no_proof') }}</p>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
