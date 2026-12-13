<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Order\IndexOrderRequest as ApiIndexOrderRequest;

class IndexOrderRequest extends ApiIndexOrderRequest
{
    use TranslatesWebValidation;
}
