<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerDebt;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerDebtTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->token = auth('api')->login($this->admin);
    }

    protected function authHeaders(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    public function test_customer_can_record_multiple_debts_with_products_and_purchase_date(): void
    {
        $customer = Customer::create([
            'name' => 'Nguyễn Văn A',
            'phone' => '0901234567',
            'customer_group' => 'retail',
        ]);

        $product1 = Product::create([
            'code' => 'SP-TEST-01',
            'name' => 'Gạo ST25',
            'selling_price' => 35000,
            'cost_price' => 28000,
        ]);

        $product2 = Product::create([
            'code' => 'SP-TEST-02',
            'name' => 'Nước mắm Nam Ngư',
            'selling_price' => 45000,
            'cost_price' => 38000,
        ]);

        // Lần nợ 1
        $res1 = $this->withHeaders($this->authHeaders())
            ->postJson('/api/admin/customer-debts', [
                'customer_id' => $customer->id,
                'purchase_date' => '2026-12-01',
                'note' => 'Nợ lần 1',
                'items' => [
                    [
                        'product_id' => $product1->id,
                        'product_code' => $product1->code,
                        'product_name' => $product1->name,
                        'unit_name' => 'Kg',
                        'quantity' => 5,
                        'unit_price' => 35000,
                    ],
                ],
            ]);

        $res1->assertStatus(201);
        $debt1Id = $res1->json('data.id');
        $this->assertEquals(175000, $res1->json('data.total_amount'));
        $this->assertEquals('2026-12-01', $res1->json('data.purchase_date'));
        $this->assertEquals('unpaid', $res1->json('data.status'));

        // Lần nợ 2
        $res2 = $this->withHeaders($this->authHeaders())
            ->postJson('/api/admin/customer-debts', [
                'customer_id' => $customer->id,
                'purchase_date' => '2026-12-04',
                'note' => 'Nợ lần 2',
                'items' => [
                    [
                        'product_id' => $product2->id,
                        'product_code' => $product2->code,
                        'product_name' => $product2->name,
                        'unit_name' => 'Chai',
                        'quantity' => 2,
                        'unit_price' => 45000,
                    ],
                ],
            ]);

        $res2->assertStatus(201);
        $this->assertEquals(90000, $res2->json('data.total_amount'));

        $customer->refresh();
        $this->assertEquals(265000, (float) $customer->debt);
        $this->assertEquals(2, CustomerDebt::where('customer_id', $customer->id)->count());

        // Thanh toán 1 phần cho lần nợ 1
        $payRes = $this->withHeaders($this->authHeaders())
            ->postJson("/api/admin/customer-debts/{$debt1Id}/pay", [
                'amount' => 75000,
                'payment_date' => '2026-12-04',
                'payment_method' => 'cash',
                'note' => 'Trả trước 75k',
            ]);

        $payRes->assertStatus(200);
        $this->assertEquals(75000, $payRes->json('data.paid_amount'));
        $this->assertEquals(100000, $payRes->json('data.remaining_amount'));
        $this->assertEquals('partial', $payRes->json('data.status'));

        $customer->refresh();
        $this->assertEquals(190000, (float) $customer->debt);

        // Vượt quá số nợ còn lại phải báo lỗi
        $overPayRes = $this->withHeaders($this->authHeaders())
            ->postJson("/api/admin/customer-debts/{$debt1Id}/pay", [
                'amount' => 150000,
            ]);
        $overPayRes->assertStatus(422);

        // Phiếu đã trả 1 phần không thể hủy
        $cancelPartialRes = $this->withHeaders($this->authHeaders())
            ->postJson("/api/admin/customer-debts/{$debt1Id}/cancel");
        $cancelPartialRes->assertStatus(422);

        // Phiếu chưa trả (lần nợ 2) có thể hủy và cập nhật lại công nợ khách hàng
        $debt2Id = $res2->json('data.id');
        $cancelRes = $this->withHeaders($this->authHeaders())
            ->postJson("/api/admin/customer-debts/{$debt2Id}/cancel");
        $cancelRes->assertStatus(200);
        $this->assertEquals('cancelled', $cancelRes->json('data.status'));
        $this->assertEquals(0, $cancelRes->json('data.remaining_amount'));

        $customer->refresh();
        $this->assertEquals(100000, (float) $customer->debt);
    }

    public function test_pos_order_with_debt_payment_method_creates_customer_debt(): void
    {
        $customer = Customer::create([
            'name' => 'Trần Thị B',
            'phone' => '0987654321',
            'customer_group' => 'retail',
        ]);

        $product = Product::create([
            'code' => 'SP-POS-01',
            'name' => 'Đường trắng',
            'selling_price' => 25000,
            'cost_price' => 20000,
        ]);

        // Không có khách hàng -> lỗi 422
        $noCustomerRes = $this->withHeaders($this->authHeaders())
            ->postJson('/api/admin/orders', [
                'payment_method' => 'debt',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'price' => 25000,
                    ],
                ],
            ]);
        $noCustomerRes->assertStatus(422);

        // Có khách hàng -> tạo đơn hàng + tạo phiếu ghi nợ
        $res = $this->withHeaders($this->authHeaders())
            ->postJson('/api/admin/orders', [
                'customer_id' => $customer->id,
                'payment_method' => 'debt',
                'purchase_date' => '2026-12-04',
                'items' => [
                    [
                        'product_id' => $product->id,
                        'unit_name' => 'Kg',
                        'quantity' => 3,
                        'price' => 25000,
                    ],
                ],
            ]);

        $res->assertStatus(201);
        $customer->refresh();
        $this->assertEquals(75000, (float) $customer->debt);

        $debt = CustomerDebt::where('customer_id', $customer->id)->first();
        $this->assertNotNull($debt);
        $this->assertEquals(75000, (float) $debt->total_amount);
        $this->assertEquals('2026-12-04', $debt->purchase_date->format('Y-m-d'));
        $this->assertCount(1, $debt->items);
    }
}
