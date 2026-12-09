<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Favorite;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;

class FavoriteService
{
    private const DEFAULT_PER_PAGE = 15;
    private const MAX_PER_PAGE = 50;

    public function __construct(private readonly BookService $books)
    {
    }

    public function list(array $filters, int $userId): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        return Book::query()
            ->with('category')
            ->whereHas('favorites', fn ($q) => $q->where('user_id', $userId))
            ->withExists(['favorites as is_favorite' => fn ($q) => $q->where('user_id', $userId)])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function add(Book $book, int $userId): Book
    {
        try {
            Favorite::firstOrCreate(['user_id' => $userId, 'book_id' => $book->id]);
        } catch (UniqueConstraintViolationException) {
            // طلبين متزامنين: الكتاب أصلاً بالمفضلة، ما في خطأ للمستخدم
        }

        return $this->books->find($book, $userId);
    }

    public function remove(Book $book, int $userId): Book
    {
        Favorite::where('user_id', $userId)->where('book_id', $book->id)->delete();

        return $this->books->find($book, $userId);
    }
}