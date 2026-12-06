<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'status' => ['nullable', 'in:draft,completed'],
            'discount_type' => ['nullable', 'in:amount,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'other_fee' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,transfer,card,debt'],
            'purchased_at' => ['required', 'date'],
            'update_cost_price' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.conversion_rate' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Mã phiếu nhập không được để trống.',
            'purchased_at.required' => 'Ngày giờ nhập không được để trống.',
            'supplier_id.exists' => 'Nhà cung cấp không tồn tại trong hệ thống.',
            'items.required' => 'Phiếu nhập phải có ít nhất 1 sản phẩm.',
            'items.min' => 'Phiếu nhập phải có ít nhất 1 sản phẩm.',
            'items.*.product_id.exists' => 'Sản phẩm không tồn tại trong hệ thống.',
            'items.*.quantity.min' => 'Số lượng nhập phải lớn hơn 0.',
            'items.*.unit_price.min' => 'Đơn giá nhập không được âm.',
        ];
    }
}
