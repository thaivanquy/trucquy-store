<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InventoryTest extends TestCase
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

    public function test_can_list_inventories_with_filters_and_stats(): void
    {
        $category = Category::create([
            'name' => 'Đồ uống test',
            'code' => 'CAT-INV-TEST',
            'slug' => 'do-uong-test-inv',
        ]);

        $unit = Unit::create([
            'name' => 'Lon',
            'code' => 'LON-INV-TEST',
        ]);

        $pInStock = Product::create([
            'category_id' => $category->id,
            'code' => 'SP-INV-01',
            'name' => 'Coca Cola',
            'slug' => 'coca-cola-inv-01',
            'is_active' => true,
        ]);
        ProductUnit::create([
            'product_id' => $pInStock->id,
            'unit_id' => $unit->id,
            'barcode' => '893000000001',
            'conversion_rate' => 1,
            'is_base_unit' => true,
            'cost_price' => 8000,
            'selling_price' => 10000,
        ]);
        Inventory::create([
            'product_id' => $pInStock->id,
            'quantity' => 50,
            'min_stock' => 10,
            'max_stock' => 100,
            'cost_price' => 8000,
        ]);

        $pLowStock = Product::create([
            'category_id' => $category->id,
            'code' => 'SP-INV-02',
            'name' => 'Pepsi',
            'slug' => 'pepsi-inv-02',
            'is_active' => true,
        ]);
        Inventory::create([
            'product_id' => $pLowStock->id,
            'quantity' => 3,
            'min_stock' => 5,
            'max_stock' => 50,
            'cost_price' => 7500,
        ]);

        $pOutOfStock = Product::create([
            'category_id' => $category->id,
            'code' => 'SP-INV-03',
            'name' => 'Sting',
            'slug' => 'sting-inv-03',
            'is_active' => false,
        ]);
        Inventory::create([
            'product_id' => $pOutOfStock->id,
            'quantity' => 0,
            'min_stock' => 5,
            'cost_price' => 9000,
        ]);

        $pOverStock = Product::create([
            'category_id' => $category->id,
            'code' => 'SP-INV-04',
            'name' => '7Up',
            'slug' => '7up-inv-04',
            'is_active' => true,
        ]);
        Inventory::create([
            'product_id' => $pOverStock->id,
            'quantity' => 120,
            'min_stock' => 10,
            'max_stock' => 100,
            'cost_price' => 7000,
        ]);

        $listResponse = $this->withHeaders($this->authHeaders())
            ->getJson('/api/admin/inventories?category_id=' . $category->id . '&stock_status=low_stock');

        $listResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.product.code', 'SP-INV-02');

        $searchByBarcode = $this->withHeaders($this->authHeaders())
            ->getJson('/api/admin/inventories?search=893000000001');

        $searchByBarcode->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.product.code', 'SP-INV-01');

        $statsResponse = $this->withHeaders($this->authHeaders())
            ->getJson('/api/admin/inventories/stats');

        $statsResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'total_skus',
                    'total_quantity',
                    'total_stock_value',
                    'low_stock_count',
                    'out_of_stock_count',
                    'over_stock_count',
                ],
            ]);
    }

    public function test_can_update_inventory_thresholds(): void
    {
        $product = Product::create([
            'code' => 'SP-INV-UPD',
            'name' => 'Sản phẩm test ngưỡng',
            'slug' => 'san-pham-test-nguong-inv',
            'is_active' => true,
        ]);

        $inventory = Inventory::create([
            'product_id' => $product->id,
            'quantity' => 20,
            'min_stock' => 5,
            'max_stock' => 50,
            'cost_price' => 10000,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->patchJson("/api/admin/inventories/{$inventory->id}", [
                'min_stock' => 10,
                'max_stock' => 80,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.min_stock', 10)
            ->assertJsonPath('data.max_stock', 80);

        $invalidResponse = $this->withHeaders($this->authHeaders())
            ->patchJson("/api/admin/inventories/{$inventory->id}", [
                'min_stock' => 50,
                'max_stock' => 20,
            ]);

        $invalidResponse->assertStatus(422);
    }
}
