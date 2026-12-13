<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\IndexBookRequest;
use App\Http\Requests\Web\StoreBookRequest;
use App\Http\Requests\Web\UpdateBookRequest;
use App\Models\Book;
use App\Services\BookService;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WebBookController extends Controller
{
    public function __construct(
        private readonly BookService $books,
        private readonly CategoryService $categories,
    ) {
    }

    public function index(IndexBookRequest $request): View
    {
        $books = $this->books->list($request->validated(), $request->user()->id);

        return view('dashboard.books.index', [
            'books' => $books->withQueryString(),
            'categories' => $this->categories->list(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.books.create', ['categories' => $this->categories->list()]);
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $this->books->create($request->validated(), $request->user()->id);

        return redirect()->route('dashboard.books.index')
            ->with('success', trans('dashboard.book_created'));
    }

    public function edit(Request $request, Book $book): View
    {
        return view('dashboard.books.edit', [
            'book' => $this->books->find($book, $request->user()->id),
            'categories' => $this->categories->list(),
        ]);
    }

    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->books->update($book, $request->validated(), $request->user()->id);

        return redirect()->route('dashboard.books.index')
            ->with('success', trans('dashboard.book_updated'));
    }

    public function destroy(Book $book): RedirectResponse
    {
        try {
            $this->books->delete($book);
        } catch (ValidationException) {
            // رسالة الـ Service إنكليزية ثابتة، فمنترجمها للوحة
            throw ValidationException::withMessages(['book' => __('web.book_has_orders')]);
        }

        return redirect()->back()->with('success', trans('dashboard.book_deleted'));
    }
}
