<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class IndexNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // الـ query string بتوصل نص، فنحوّل true/false/1/0 لـ bool قبل التحقق
    protected function prepareForValidation(): void
    {
        $raw = $this->input('is_read');

        if (is_string($raw) && $raw !== '') {
            $value = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($value !== null) {
                $this->merge(['is_read' => $value]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'is_read' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}