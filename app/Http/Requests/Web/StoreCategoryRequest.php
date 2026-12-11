<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Category\StoreCategoryRequest as ApiStoreCategoryRequest;

class StoreCategoryRequest extends ApiStoreCategoryRequest
{
    use TranslatesWebValidation;
}
