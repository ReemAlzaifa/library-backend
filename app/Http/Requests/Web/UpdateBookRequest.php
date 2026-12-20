<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Book\UpdateBookRequest as ApiUpdateBookRequest;

class UpdateBookRequest extends ApiUpdateBookRequest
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