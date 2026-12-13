<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Book\UpdateBookRequest as ApiUpdateBookRequest;

class UpdateBookRequest extends ApiUpdateBookRequest
{
    use TranslatesWebValidation;
}
