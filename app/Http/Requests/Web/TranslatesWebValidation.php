<?php

namespace App\Http\Requests\Web;

trait TranslatesWebValidation
{
    public function messages(): array
    {
        return [
            'required' => __('web.validation.required'),
            'string' => __('web.validation.string'),
            'max' => __('web.validation.max'),
            'date_format' => __('web.validation.date_format'),
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => __('web.phone'),
            'password' => __('web.password'),
            'from' => __('web.from'),
            'to' => __('web.to'),
        ];
    }
}