<?php

namespace App\Http\Controllers;

use App\Http\Requests\Web\IndexBookRequest;
use App\Http\Requests\Web\StoreBookRequest;
use App\Services\BookService;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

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

    public function edit(): never
    {
        abort(501);
    }

    public function update(): never
    {
        abort(501);
    }

    public function destroy(): never
    {
        abort(501);
    }
}
