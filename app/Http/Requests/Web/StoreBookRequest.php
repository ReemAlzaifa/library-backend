<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Book\StoreBookRequest as ApiStoreBookRequest;

class StoreBookRequest extends ApiStoreBookRequest
{
    use TranslatesWebValidation;

    // رفع الغلاف من اللوحة بس، والـ API ما بيقبل cover (SVG ممنوع)
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}