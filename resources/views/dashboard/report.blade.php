@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('web.report_title'))

@section('content')
<h1 class="h4 mb-3">{{ trans('web.report_title') }}</h1>

<form method="GET" action="{{ route('dashboard.report') }}" class="row g-2 align-items-end mb-4">
    <div class="col-sm-4 col-md-3">
        <label for="from" class="form-label">{{ trans('web.from') }}</label>
        <input type="date" id="from" name="from" value="{{ $summary['from'] }}" class="form-control @error('from') is-invalid @enderror">
        @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-sm-4 col-md-3">
        <label for="to" class="form-label">{{ trans('web.to') }}</label>
        <input type="date" id="to" name="to" value="{{ $summary['to'] }}" class="form-control @error('to') is-invalid @enderror">
        @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-primary">{{ trans('web.show') }}</button>
    </div>
</form>

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-body-secondary">{{ trans('web.total_orders') }}</div>
                <div class="display-6" id="total-orders">{{ $summary['total_orders'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-body-secondary">{{ trans('web.total_books') }}</div>
                <div class="display-6" id="total-books">{{ $summary['total_borrowed_books'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">{{ trans('web.by_status') }}</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <tbody>
            @foreach ($summary['orders_by_status'] as $status => $count)
                <tr>
                    <td>{{ trans('web.status.' . $status) }}</td>
                    <td class="text-end">{{ $count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">{{ trans('web.daily') }}</div>
    <div class="table-responsive">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>{{ trans('web.date') }}</th>
                    <th>{{ trans('web.orders') }}</th>
                    <th>{{ trans('web.books') }}</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($summary['daily'] as $row)
                <tr>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['orders'] }}</td>
                    <td>{{ $row['books'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">{{ trans('web.top_books') }}</div>
    <div class="table-responsive">
        <table class="table table-striped mb-0" id="top-books">
            <thead>
                <tr>
                    <th>{{ trans('web.book') }}</th>
                    <th>{{ trans('web.author') }}</th>
                    <th>{{ trans('web.quantity') }}</th>
                    <th>{{ trans('web.orders_count') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($topBooks['items'] as $row)
                <tr>
                    <td>{{ $row['title'] }}</td>
                    <td>{{ $row['author'] }}</td>
                    <td>{{ $row['total_quantity'] }}</td>
                    <td>{{ $row['orders_count'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-body-secondary">{{ trans('web.no_data') }}</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection