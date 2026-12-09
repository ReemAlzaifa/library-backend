<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // PDF بس، والنوع الحقيقي من محتوى الملف (fileinfo) مو من اسمه
            'proof' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:' . config('payment.proof_max_kb')],
        ];
    }
}