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
            'integer' => __('web.validation.integer'),
            'numeric' => __('web.validation.numeric'),
            'min' => __('web.validation.min'),
            'exists' => __('web.validation.exists'),
            'unique' => __('web.validation.unique'),
            'in' => __('web.validation.in'),
            'image' => __('web.validation.image'),
            'mimes' => __('web.validation.mimes'),
            'uploaded' => __('web.validation.uploaded'),
            // حجم الملف بالكيلوبايت مو بعدد الأحرف
            'cover.max' => __('web.validation.max_file'),
            // الحقول الرقمية ما بتنقاس بعدد الأحرف
            'price.max' => __('web.validation.max_numeric'),
            'quantity.max' => __('web.validation.max_numeric'),
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => __('web.phone'),
            'password' => __('web.password'),
            'from' => __('web.from'),
            'to' => __('web.to'),
            'title' => __('web.title'),
            'author' => __('web.author'),
            'description' => __('web.description'),
            'price' => __('web.price'),
            'quantity' => __('web.quantity'),
            'category_id' => __('web.category'),
            'name' => __('web.category_name'),
            'search' => __('web.search'),
            'status' => __('web.status_label'),
            'payment_status' => __('web.payment_status'),
            'cover' => __('web.cover'),
        ];
    }
}
