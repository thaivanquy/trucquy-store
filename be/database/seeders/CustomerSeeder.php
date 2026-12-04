<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'code' => 'KH-0001',
                'name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
                'email' => 'an.nguyen@gmail.com',
                'gender' => 'male',
                'address' => '123 Cầu Giấy, Hà Nội',
                'customer_group' => 'vip',
                'points' => 150,
                'debt' => 0,
                'total_spent' => 4500000,
                'total_orders' => 12,
                'note' => 'Khách hàng thân thiết mua đồ gia dụng thường xuyên',
                'is_active' => true,
            ],
            [
                'code' => 'KH-0002',
                'name' => 'Trần Thị Mai',
                'phone' => '0988776655',
                'email' => 'mai.tran@yahoo.com',
                'gender' => 'female',
                'address' => 'Chung cư Hateco Apollo, Nam Từ Liêm, Hà Nội',
                'customer_group' => 'vip',
                'points' => 340,
                'debt' => 0,
                'total_spent' => 8200000,
                'total_orders' => 19,
                'note' => 'Ưu tiên giao hàng buổi chiều',
                'is_active' => true,
            ],
            [
                'code' => 'KH-0003',
                'name' => 'Lê Hoàng Nam',
                'phone' => '0912334455',
                'email' => 'nam.le@gmail.com',
                'gender' => 'male',
                'address' => '88 Trúc Quy, Gia Lâm, Hà Nội',
                'customer_group' => 'wholesale',
                'points' => 80,
                'debt' => 50000,
                'total_spent' => 12500000,
                'total_orders' => 8,
                'note' => 'Khách lấy sỉ hàng tuần',
                'is_active' => true,
            ],
            [
                'code' => 'KH-0004',
                'name' => 'Phạm Thu Hương',
                'phone' => '0977889900',
                'email' => 'huong.pham@outlook.com',
                'gender' => 'female',
                'address' => 'Phố Nối, Hưng Yên',
                'customer_group' => 'retail',
                'points' => 520,
                'debt' => 0,
                'total_spent' => 3150000,
                'total_orders' => 7,
                'note' => null,
                'is_active' => true,
            ],
            [
                'code' => 'KH-0005',
                'name' => 'Hoàng Minh Tuấn',
                'phone' => '0934567890',
                'email' => 'tuan.hoang@gmail.com',
                'gender' => 'male',
                'address' => '45 Nguyễn Trãi, Thanh Xuân, Hà Nội',
                'customer_group' => 'retail',
                'points' => 45,
                'debt' => 0,
                'total_spent' => 980000,
                'total_orders' => 3,
                'note' => null,
                'is_active' => true,
            ],
        ];

        foreach ($customers as $data) {
            Customer::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }
    }
}
