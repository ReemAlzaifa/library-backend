<?php

namespace App\Http\Requests\Web;

use App\Http\Requests\Order\UpdateOrderPaymentRequest as ApiUpdateOrderPaymentRequest;

class UpdateOrderPaymentRequest extends ApiUpdateOrderPaymentRequest
{
    use TranslatesWebValidation;
}
