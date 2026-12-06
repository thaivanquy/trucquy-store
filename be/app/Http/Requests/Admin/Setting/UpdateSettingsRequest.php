<?php

namespace App\Http\Requests\Admin\Setting;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'loyalty_amount_per_point' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'store_name' => ['required', 'string', 'max:150'],
            'store_logo' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'loyalty_amount_per_point.required' => 'Vui lòng nhập số tiền quy đổi 1 điểm.',
            'loyalty_amount_per_point.integer' => 'Số tiền quy đổi 1 điểm phải là số nguyên.',
            'loyalty_amount_per_point.min' => 'Số tiền quy đổi 1 điểm phải lớn hơn 0.',
            'loyalty_amount_per_point.max' => 'Số tiền quy đổi 1 điểm không hợp lệ.',
            'store_name.required' => 'Vui lòng nhập tên cửa hàng.',
            'store_name.max' => 'Tên cửa hàng không được vượt quá 150 ký tự.',
        ];
    }
}
