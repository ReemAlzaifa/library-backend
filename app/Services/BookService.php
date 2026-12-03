<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class BookService
{
    private const DEFAULT_PER_PAGE = 15;
    private const MAX_PER_PAGE = 50;

    public function list(array $filters, int $userId): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE), 1), self::MAX_PER_PAGE);

        $query = Book::query()
            ->with('category')
            ->withExists(['favorites as is_favorite' => fn ($q) => $q->where('user_id', $userId)]);

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $term = '%' . $this->escapeLike($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('author', 'like', $term);
            });
        }

        return $query->orderByDesc('id')->paginate($perPage);
    }

    public function find(Book $book, int $userId): Book
    {
        return $book->load('category')->loadExists([
            'favorites as is_favorite' => fn ($q) => $q->where('user_id', $userId),
        ]);
    }

    public function create(array $data, int $userId): Book
    {
        return $this->find(Book::create($data), $userId);
    }

    public function update(Book $book, array $data, int $userId): Book
    {
        $book->update($data);

        return $this->find($book, $userId);
    }

    public function delete(Book $book): void
    {
        if ($book->orderItems()->exists()) {
            throw ValidationException::withMessages([
                'book' => ['This book is linked to existing orders and cannot be deleted.'],
            ]);
        }

        $book->delete();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}