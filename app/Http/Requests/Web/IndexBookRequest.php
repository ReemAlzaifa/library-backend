<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Book\IndexBookRequest as ApiIndexBookRequest;

class IndexBookRequest extends ApiIndexBookRequest
{
    use TranslatesWebValidation;
}
