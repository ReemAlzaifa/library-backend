<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Book\StoreBookRequest as ApiStoreBookRequest;

class StoreBookRequest extends ApiStoreBookRequest
{
    use TranslatesWebValidation;
}
