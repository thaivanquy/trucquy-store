<?php

namespace App\Http\Requests\Admin\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone') && trim((string) $this->input('phone')) === '') {
            $this->merge(['phone' => null]);
        }
        if ($this->has('email') && trim((string) $this->input('email')) === '') {
            $this->merge(['email' => null]);
        }
        if ($this->has('code') && trim((string) $this->input('code')) === '') {
            $this->merge(['code' => null]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('customer') ?? $this->route('id');

        return [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('customers', 'code')->ignore($id)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'phone')->ignore($id)->whereNull('deleted_at')],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'province_id' => ['nullable', 'integer'],
            'ward_id' => ['nullable', 'integer'],
            'customer_group' => ['nullable', 'in:retail,wholesale,vip'],
            'points' => ['nullable', 'integer', 'min:0'],
            'debt' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên khách hàng.',
            'name.max' => 'Tên khách hàng không được vượt quá 200 ký tự.',
            'code.max' => 'Mã khách hàng không được vượt quá 50 ký tự.',
            'code.unique' => 'Mã khách hàng này đã tồn tại.',
            'phone.max' => 'Số điện thoại không được vượt quá 20 ký tự.',
            'phone.unique' => 'Số điện thoại này đã tồn tại trong hệ thống.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
            'email.max' => 'Địa chỉ email không được vượt quá 150 ký tự.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
            'customer_group.in' => 'Nhóm khách hàng không hợp lệ.',
            'points.integer' => 'Điểm tích lũy phải là số nguyên.',
            'points.min' => 'Điểm tích lũy không được nhỏ hơn 0.',
            'debt.numeric' => 'Công nợ phải là một số.',
            'debt.min' => 'Công nợ không được nhỏ hơn 0.',
        ];
    }
}
