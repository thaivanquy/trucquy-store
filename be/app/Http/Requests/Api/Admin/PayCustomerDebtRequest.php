<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PayCustomerDebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'in:cash,transfer,card,qr'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Vui lòng nhập số tiền thanh toán.',
            'amount.min' => 'Số tiền thanh toán phải lớn hơn 0.',
        ];
    }
}
