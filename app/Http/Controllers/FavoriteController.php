<?php

namespace App\Http\Controllers;

use App\Http\Requests\Favorite\IndexFavoriteRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites)
    {
    }

    public function index(IndexFavoriteRequest $request): JsonResponse
    {
        $paginator = $this->favorites->list($request->validated(), $request->user()->id);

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

    public function store(Request $request, Book $book): JsonResponse
    {
        $book = $this->favorites->add($book, $request->user()->id);

        return $this->success((new BookResource($book))->resolve(), 'Added to favorites');
    }

    public function destroy(Request $request, Book $book): JsonResponse
    {
        $book = $this->favorites->remove($book, $request->user()->id);

        return $this->success((new BookResource($book))->resolve(), 'Removed from favorites');
    }
}