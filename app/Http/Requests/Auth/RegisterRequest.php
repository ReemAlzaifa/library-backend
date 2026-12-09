<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // الرقم محجوز فقط لحساب مؤكَّد أو قديم بدون إيميل، والحساب المعلّق بيتبدّل
            'phone' => [
                'required',
                'regex:/^[0-9]{9,15}$/',
                Rule::unique('users', 'phone')->where(
                    fn ($q) => $q->where(fn ($q) => $q->whereNull('email')->orWhereNotNull('email_verified_at'))
                ),
            ],
            // الإيميل محجوز فقط لحساب مؤكَّد
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->where(fn ($q) => $q->whereNotNull('email_verified_at')),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }
}