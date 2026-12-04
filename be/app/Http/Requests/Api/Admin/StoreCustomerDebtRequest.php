<?php

namespace App\Http\Requests\Api\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerDebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'purchase_date' => ['required', 'date'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,transfer,card,qr'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.product_code' => ['nullable', 'string', 'max:50'],
            'items.*.product_name' => ['required', 'string', 'max:200'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Vui lòng chọn khách hàng.',
            'customer_id.exists' => 'Khách hàng không tồn tại.',
            'purchase_date.required' => 'Vui lòng chọn ngày mua.',
            'purchase_date.date' => 'Ngày mua không hợp lệ.',
            'items.required' => 'Vui lòng thêm ít nhất 1 sản phẩm ghi nợ.',
            'items.min' => 'Vui lòng thêm ít nhất 1 sản phẩm ghi nợ.',
            'items.*.product_name.required' => 'Tên sản phẩm không được để trống.',
            'items.*.quantity.min' => 'Số lượng phải lớn hơn 0.',
            'items.*.unit_price.min' => 'Đơn giá không được nhỏ hơn 0.',
        ];
    }
}
