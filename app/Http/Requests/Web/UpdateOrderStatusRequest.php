<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Order\UpdateOrderStatusRequest as ApiUpdateOrderStatusRequest;

class UpdateOrderStatusRequest extends ApiUpdateOrderStatusRequest
{
    use TranslatesWebValidation;
}
