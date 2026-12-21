<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookService
{
    private const DEFAULT_PER_PAGE = 15;
    private const MAX_PER_PAGE = 50;

    // الأغلفة على disk public (storage/app/public/covers) عكس إثبات الدفع
    private const COVER_DISK = 'public';
    private const COVER_DIR = 'covers';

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
        $cover = $this->pullCover($data);
        $newPath = $cover ? $this->storeCover($cover) : null;
        if ($newPath) {
            $data['cover_image'] = $newPath;
        }

        try {
            $book = Book::create($data);
        } catch (\Throwable $e) {
            // فشل الحفظ: منمسح الصورة الجديدة حتى ما تضل يتيمة
            $this->deleteCover($newPath);
            throw $e;
        }

        return $this->find($book, $userId);
    }

    public function update(Book $book, array $data, int $userId): Book
    {
        $cover = $this->pullCover($data);
        $oldPath = $book->cover_image;
        $newPath = $cover ? $this->storeCover($cover) : null;
        if ($newPath) {
            $data['cover_image'] = $newPath;
        }

        try {
            $book->update($data);
        } catch (\Throwable $e) {
            $this->deleteCover($newPath);
            throw $e;
        }

        // الصورة القديمة بتنمسح بعد نجاح التحديث
        if ($newPath) {
            $this->deleteCover($oldPath);
        }

        return $this->find($book, $userId);
    }

    public function delete(Book $book): void
    {
        if ($book->orderItems()->exists()) {
            throw ValidationException::withMessages([
                'book' => ['This book is linked to existing orders and cannot be deleted.'],
            ]);
        }

        $path = $book->cover_image;
        $book->delete();

        $this->deleteCover($path);
    }

    // cover مو بـ $fillable: منشيله من $data ومنرجّع الملف لحاله
    private function pullCover(array &$data): ?UploadedFile
    {
        $cover = $data['cover'] ?? null;
        unset($data['cover']);

        return $cover instanceof UploadedFile ? $cover : null;
    }

    private function storeCover(UploadedFile $file): string
    {
        // اسم عشوائي وامتداد من السيرفر (حسب نوع الملف الحقيقي)، مو من اسم الملف المرفوع
        $name = Str::random(40) . '.' . $file->extension();
        $path = Storage::disk(self::COVER_DISK)->putFileAs(self::COVER_DIR, $file, $name);

        if ($path === false) {
            throw new \RuntimeException('Could not store the book cover.');
        }

        return $path;
    }

    // ما منمسح إلا مسارات داخل covers/
    private function deleteCover(?string $path): void
    {
        if ($path && str_starts_with($path, self::COVER_DIR . '/')) {
            Storage::disk(self::COVER_DISK)->delete($path);
        }
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}