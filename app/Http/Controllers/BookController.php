<?php

namespace App\Http\Controllers;

use App\Http\Requests\Book\IndexBookRequest;
use App\Http\Requests\Book\StoreBookRequest;
use App\Http\Requests\Book\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books)
    {
    }

    public function index(IndexBookRequest $request): JsonResponse
    {
        $paginator = $this->books->list($request->validated(), $request->user()->id);

        return $this->success([
            'items' => BookResource::collection($paginator->getCollection())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 'OK');
    }

    public function show(Request $request, Book $book): JsonResponse
    {
        $book = $this->books->find($book, $request->user()->id);

        return $this->success((new BookResource($book))->resolve(), 'OK');
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->books->create($request->validated(), $request->user()->id);

        return $this->success((new BookResource($book))->resolve(), 'Created', 201);
    }

    public function update(UpdateBookRequest $request, Book $book): JsonResponse
    {
        $book = $this->books->update($book, $request->validated(), $request->user()->id);

        return $this->success((new BookResource($book))->resolve(), 'Updated');
    }

    public function destroy(Book $book): JsonResponse
    {
        $this->books->delete($book);

        return $this->success(null, 'Deleted');
    }
}