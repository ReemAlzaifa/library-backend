@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('dashboard.books_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 m-0">{{ trans('dashboard.books_title') }}</h1>
    <a href="{{ route('dashboard.books.create') }}" class="btn btn-primary">{{ trans('dashboard.add_book') }}</a>
</div>

{{-- الفلاتر GET: search و category_id، و $books->links() بيحافظ عليهم --}}
<form method="GET" action="{{ route('dashboard.books.index') }}" class="row g-2 align-items-end mb-4">
    <div class="col-sm-6 col-md-5">
        <label for="search" class="form-label">{{ trans('dashboard.search') }}</label>
        <input type="text" id="search" name="search" value="{{ request('search') }}" maxlength="100"
               class="form-control" placeholder="{{ trans('dashboard.search_placeholder') }}">
    </div>
    <div class="col-sm-4 col-md-3">
        <label for="category_id" class="form-label">{{ trans('dashboard.category') }}</label>
        <select id="category_id" name="category_id" class="form-select">
            <option value="">{{ trans('dashboard.all_categories') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ trans('dashboard.filter') }}</button>
        <a href="{{ route('dashboard.books.index') }}" class="btn btn-outline-secondary">{{ trans('dashboard.reset') }}</a>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ trans('dashboard.cover') }}</th>
                    <th>{{ trans('dashboard.title') }}</th>
                    <th>{{ trans('dashboard.author') }}</th>
                    <th>{{ trans('dashboard.category') }}</th>
                    <th>{{ trans('dashboard.price') }}</th>
                    <th>{{ trans('dashboard.quantity') }}</th>
                    <th class="text-end">{{ trans('dashboard.actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($books as $book)
                <tr>
                    <td>
                        @if ($book->cover_image)
                            <img src="{{ asset('storage/'.$book->cover_image) }}" alt="" width="40" height="56" class="rounded" style="object-fit: cover;">
                        @endif
                    </td>
                    <td>{{ $book->title }}</td>
                    <td>{{ $book->author }}</td>
                    <td>{{ $book->category?->name }}</td>
                    <td>{{ number_format((float) $book->price, 2) }}</td>
                    <td>
                        {{ $book->quantity }}
                        @if ($book->quantity === 0)
                            <span class="badge text-bg-danger">{{ trans('dashboard.out_of_stock') }}</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('dashboard.books.edit', $book) }}" class="btn btn-outline-primary btn-sm">{{ trans('dashboard.edit') }}</a>
                            <form method="POST" action="{{ route('dashboard.books.destroy', $book) }}" class="m-0"
                                  onsubmit="return confirm(@js(trans('dashboard.delete_confirm')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">{{ trans('dashboard.delete') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-body-secondary">{{ trans('dashboard.no_books') }}</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $books->links() }}
</div>
@endsection
