@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('title', trans('dashboard.edit_book'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 m-0">{{ trans('dashboard.edit_book') }}</h1>
    <a href="{{ route('dashboard.books.index') }}" class="btn btn-outline-secondary btn-sm">{{ trans('dashboard.back_to_books') }}</a>
</div>

{{-- رسائل النجاح وأخطاء book و status بيعرضها الـ layout، فما منكررها هون --}}
<form method="POST" action="{{ route('dashboard.books.update', $book) }}" enctype="multipart/form-data" class="card card-body col-lg-8">
    @csrf
    @method('PUT')

    {{-- زر الحفظ الافتراضي: أول submit بالـ DOM، فكبسة Enter تحفظ الكتاب وما تضيف تصنيف --}}
    <button type="submit" class="visually-hidden" tabindex="-1" aria-hidden="true">{{ trans('dashboard.save') }}</button>

    <div class="mb-3">
        <label for="title" class="form-label">{{ trans('dashboard.title') }}</label>
        <input type="text" id="title" name="title" value="{{ old('title', $book->title) }}" maxlength="255"
               class="form-control @error('title') is-invalid @enderror" required>
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label for="category_id" class="form-label">{{ trans('dashboard.category') }}</label>
        <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
            <option value="">{{ trans('dashboard.choose_category') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror

        {{-- تصنيف جديد ضمن نفس الـ form حتى ما يضيع اللي انكتب --}}
        <div class="input-group mt-2">
            <input type="text" id="new_category" name="name" value="{{ old('name') }}" maxlength="100"
                   class="form-control @error('name') is-invalid @enderror"
                   placeholder="{{ trans('dashboard.new_category_placeholder') }}">
            <button type="submit" class="btn btn-outline-secondary"
                    formaction="{{ route('dashboard.categories.store') }}" formnovalidate
                    name="_method" value="POST">
                {{ trans('dashboard.add_category') }}
            </button>
        </div>
        @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label for="author" class="form-label">{{ trans('dashboard.author') }}</label>
        <input type="text" id="author" name="author" value="{{ old('author', $book->author) }}" maxlength="255"
               class="form-control @error('author') is-invalid @enderror" required>
        @error('author')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="row">
        <div class="col-sm-6 mb-3">
            <label for="quantity" class="form-label">{{ trans('dashboard.quantity') }}</label>
            <input type="number" id="quantity" name="quantity" value="{{ old('quantity', $book->quantity) }}" min="0" step="1"
                   class="form-control @error('quantity') is-invalid @enderror" required>
            @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-6 mb-3">
            <label for="price" class="form-label">{{ trans('dashboard.price') }}</label>
            <input type="number" id="price" name="price" value="{{ old('price', $book->price) }}" min="0" step="0.01"
                   class="form-control @error('price') is-invalid @enderror" required>
            @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-4">
        <label for="description" class="form-label">
            {{ trans('dashboard.description') }}
            <span class="text-body-secondary small">({{ trans('dashboard.optional') }})</span>
        </label>
        <textarea id="description" name="description" rows="4"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="mb-4">
        <label for="cover" class="form-label">
            {{ trans('dashboard.cover') }}
            <span class="text-body-secondary small">({{ trans('dashboard.optional') }})</span>
        </label>
        @if ($book->cover_image)
            <div class="mb-2">
                <img src="{{ asset('storage/'.$book->cover_image) }}" alt="{{ trans('dashboard.cover') }}"
                     class="img-thumbnail" style="max-height: 160px;">
            </div>
        @endif
        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp"
               class="form-control @error('cover') is-invalid @enderror">
        @error('cover')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ trans('dashboard.save') }}</button>
        <a href="{{ route('dashboard.books.index') }}" class="btn btn-outline-secondary">{{ trans('dashboard.cancel') }}</a>
    </div>
</form>
@endsection
