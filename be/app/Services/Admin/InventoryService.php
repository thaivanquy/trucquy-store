<?php

namespace App\Services\Admin;

use App\Models\Inventory;
use App\Models\OrderItem;
use App\Models\PurchaseItem;
use App\Support\Common\FormatHelper;
use Illuminate\Pagination\LengthAwarePaginator;

class InventoryService
{
    public function list(array $filters = []): LengthAwarePaginator
    {
        $query = Inventory::query()
            ->whereHas('product')
            ->with([
                'product:id,category_id,code,name,image,is_active',
                'product.category:id,name,code',
                'product.baseUnit:id,product_id,unit_id,barcode,conversion_rate,is_base_unit,cost_price,selling_price',
                'product.baseUnit.unit:id,name,code',
                'product.productUnits:id,product_id,unit_id,barcode,conversion_rate,is_base_unit,cost_price,selling_price',
                'product.productUnits.unit:id,name,code',
            ]);

        if (isset($filters['product_id']) && $filters['product_id'] !== '' && $filters['product_id'] !== null) {
            $query->where('product_id', (int) $filters['product_id']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->whereHas('product', function ($qp) use ($search) {
                $qp->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('productUnits', function ($qu) use ($search) {
                        $qu->where('barcode', 'like', "%{$search}%");
                    });
            });
        }

        if (isset($filters['category_id']) && $filters['category_id'] !== '' && $filters['category_id'] !== null) {
            $categoryId = (int) $filters['category_id'];
            $query->whereHas('product', function ($qp) use ($categoryId) {
                $qp->where('category_id', $categoryId);
            });
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $isActive = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('product', function ($qp) use ($isActive) {
                $qp->where('is_active', $isActive);
            });
        }

        if (!empty($filters['stock_status'])) {
            switch ($filters['stock_status']) {
                case 'out_of_stock':
                    $query->where('quantity', '<=', 0);
                    break;
                case 'low_stock':
                    $query->where('quantity', '>', 0)
                        ->whereColumn('quantity', '<=', 'min_stock');
                    break;
                case 'over_stock':
                    $query->whereNotNull('max_stock')
                        ->whereColumn('quantity', '>', 'max_stock');
                    break;
                case 'in_stock':
                    $query->whereColumn('quantity', '>', 'min_stock')
                        ->where(function ($q) {
                            $q->whereNull('max_stock')
                                ->orWhereColumn('quantity', '<=', 'max_stock');
                        });
                    break;
            }
        }

        $sortBy = $filters['sort_by'] ?? 'quantity';
        $sortDirection = strtolower($filters['sort_direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        if (in_array($sortBy, ['quantity', 'min_stock', 'max_stock', 'cost_price', 'updated_at', 'id'])) {
            $query->orderBy($sortBy, $sortDirection);
        } elseif ($sortBy === 'stock_value') {
            $query->orderByRaw('(GREATEST(quantity, 0) * cost_price) ' . $sortDirection);
        } elseif ($sortBy === 'product_name') {
            $query->join('products', 'inventories.product_id', '=', 'products.id')
                ->select('inventories.*')
                ->orderBy('products.name', $sortDirection);
        } else {
            $query->orderBy('quantity', 'asc');
        }

        $perPage = (int) ($filters['per_page'] ?? 20);
        $perPage = max(1, min($perPage, 100));
        $page = isset($filters['page']) ? (int) $filters['page'] : null;

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $paginator->getCollection()->transform(fn (Inventory $inv) => $this->appendFormattedAttributes($inv));

        return $paginator;
    }

    public function getStats(): array
    {
        $baseQuery = Inventory::query()->whereHas('product');

        $totalSkus = (clone $baseQuery)->count();
        $totalQuantity = (float) ((clone $baseQuery)->where('quantity', '>', 0)->sum('quantity') ?? 0);
        $totalStockValue = (float) ((clone $baseQuery)
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity > 0 THEN quantity * cost_price ELSE 0 END), 0) as total_value')
            ->value('total_value') ?? 0);

        $lowStockCount = (clone $baseQuery)
            ->where('quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'min_stock')
            ->count();

        $outOfStockCount = (clone $baseQuery)
            ->where('quantity', '<=', 0)
            ->count();

        $overStockCount = (clone $baseQuery)
            ->whereNotNull('max_stock')
            ->whereColumn('quantity', '>', 'max_stock')
            ->count();

        $totalQuantityRounded = round($totalQuantity, 2);
        $totalValueRounded = round($totalStockValue, 2);

        return [
            'total_skus' => $totalSkus,
            'total_skus_formatted' => FormatHelper::formatNumber($totalSkus),
            'total_quantity' => $totalQuantityRounded,
            'total_quantity_formatted' => FormatHelper::formatNumber($totalQuantityRounded),
            'total_stock_value' => $totalValueRounded,
            'total_stock_value_formatted' => FormatHelper::formatPrice($totalValueRounded),
            'low_stock_count' => $lowStockCount,
            'low_stock_count_formatted' => FormatHelper::formatNumber($lowStockCount),
            'out_of_stock_count' => $outOfStockCount,
            'out_of_stock_count_formatted' => FormatHelper::formatNumber($outOfStockCount),
            'over_stock_count' => $overStockCount,
            'over_stock_count_formatted' => FormatHelper::formatNumber($overStockCount),
        ];
    }

    public function find(int $id): Inventory
    {
        $inventory = Inventory::whereHas('product')
            ->with([
                'product:id,category_id,code,name,image,is_active',
                'product.category:id,name,code',
                'product.baseUnit:id,product_id,unit_id,barcode,conversion_rate,is_base_unit,cost_price,selling_price',
                'product.baseUnit.unit:id,name,code',
                'product.productUnits:id,product_id,unit_id,barcode,conversion_rate,is_base_unit,cost_price,selling_price',
                'product.productUnits.unit:id,name,code',
                'product.productSuppliers:id,product_id,supplier_id,supplier_product_code,purchase_price,is_default',
                'product.productSuppliers.supplier:id,code,name,phone,contact_person,contact_phone,email',
            ])
            ->findOrFail($id);

        return $this->appendFormattedAttributes($inventory);
    }

    public function getDetail(int $id): array
    {
        $inventory = $this->find($id);
        $productId = $inventory->product_id;

        $lastPurchaseRow = PurchaseItem::query()
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchase_items.product_id', $productId)
            ->where('purchases.status', 'completed')
            ->whereNull('purchases.deleted_at')
            ->orderByRaw('COALESCE(purchases.purchased_at, purchases.created_at) DESC, purchases.id DESC')
            ->select([
                'purchases.id as purchase_id',
                'purchases.code as purchase_code',
                'purchases.supplier_name',
                'purchases.purchased_at',
                'purchases.created_at as purchase_created_at',
                'purchase_items.quantity',
                'purchase_items.unit_name',
                'purchase_items.conversion_rate',
                'purchase_items.unit_price',
            ])
            ->first();

        $lastPurchase = null;
        if ($lastPurchaseRow) {
            $rate = (float) ($lastPurchaseRow->conversion_rate ?: 1);
            $unitPrice = (float) $lastPurchaseRow->unit_price;
            $baseUnitCost = $rate > 0 ? round($unitPrice / $rate, 2) : $unitPrice;
            $purchasedAt = $lastPurchaseRow->purchased_at ?? $lastPurchaseRow->purchase_created_at;
            $lastPurchase = [
                'purchase_id' => (int) $lastPurchaseRow->purchase_id,
                'purchase_code' => $lastPurchaseRow->purchase_code,
                'supplier_name' => $lastPurchaseRow->supplier_name,
                'purchased_at' => $purchasedAt,
                'purchased_at_formatted' => FormatHelper::formatDateTime($purchasedAt),
                'quantity' => (float) $lastPurchaseRow->quantity,
                'quantity_formatted' => FormatHelper::formatNumber($lastPurchaseRow->quantity),
                'unit_name' => $lastPurchaseRow->unit_name,
                'conversion_rate' => $rate,
                'unit_price' => $unitPrice,
                'unit_price_formatted' => FormatHelper::formatPrice($unitPrice),
                'base_unit_cost' => $baseUnitCost,
                'base_unit_cost_formatted' => FormatHelper::formatPrice($baseUnitCost),
            ];
        }

        $lastSaleRow = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.product_id', $productId)
            ->whereNull('orders.deleted_at')
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->select([
                'orders.id as order_id',
                'orders.code as order_code',
                'orders.created_at as sold_at',
                'order_items.quantity',
                'order_items.unit_name',
                'order_items.conversion_rate',
                'order_items.unit_price',
            ])
            ->first();

        $lastSale = null;
        if ($lastSaleRow) {
            $lastSale = [
                'order_id' => (int) $lastSaleRow->order_id,
                'order_code' => $lastSaleRow->order_code,
                'sold_at' => $lastSaleRow->sold_at,
                'sold_at_formatted' => FormatHelper::formatDateTime($lastSaleRow->sold_at),
                'quantity' => (float) $lastSaleRow->quantity,
                'quantity_formatted' => FormatHelper::formatNumber($lastSaleRow->quantity),
                'unit_name' => $lastSaleRow->unit_name,
                'conversion_rate' => (float) ($lastSaleRow->conversion_rate ?: 1),
                'unit_price' => (float) $lastSaleRow->unit_price,
                'unit_price_formatted' => FormatHelper::formatPrice($lastSaleRow->unit_price),
            ];
        }

        $sold7Days = (float) (OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.product_id', $productId)
            ->whereNull('orders.deleted_at')
            ->where('orders.created_at', '>=', now()->subDays(7))
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.conversion_rate), 0) as total_qty')
            ->value('total_qty') ?? 0);

        $sold30Days = (float) (OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.product_id', $productId)
            ->whereNull('orders.deleted_at')
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.conversion_rate), 0) as total_qty')
            ->value('total_qty') ?? 0);

        $sold7Rounded = round($sold7Days, 2);
        $sold30Rounded = round($sold30Days, 2);

        return [
            'inventory' => $inventory,
            'last_purchase' => $lastPurchase,
            'sales_summary' => [
                'last_sale' => $lastSale,
                'sold_7_days' => $sold7Rounded,
                'sold_7_days_formatted' => FormatHelper::formatNumber($sold7Rounded),
                'sold_30_days' => $sold30Rounded,
                'sold_30_days_formatted' => FormatHelper::formatNumber($sold30Rounded),
            ],
        ];
    }

    public function updateThresholds(Inventory $inventory, array $data): Inventory
    {
        if (array_key_exists('min_stock', $data)) {
            $inventory->min_stock = (float) $data['min_stock'];
        }

        if (array_key_exists('max_stock', $data)) {
            $inventory->max_stock = $data['max_stock'] !== null && $data['max_stock'] !== ''
                ? (float) $data['max_stock']
                : null;
        }

        $inventory->save();

        return $this->find($inventory->id);
    }

    protected function appendFormattedAttributes(Inventory $inv): Inventory
    {
        $qty = (float) ($inv->quantity ?? 0);
        $min = (float) ($inv->min_stock ?? 0);
        $max = $inv->max_stock !== null ? (float) $inv->max_stock : null;
        $cost = (float) ($inv->cost_price ?? 0);
        $sellingPrice = (float) ($inv->product?->baseUnit?->selling_price ?? 0);
        $stockValue = max(0, $qty) * $cost;
        $baseUnitName = $inv->product?->baseUnit?->unit?->name ?? '';

        $inv->setAttribute('quantity_formatted', FormatHelper::formatNumber($qty));
        $inv->setAttribute('min_stock_formatted', FormatHelper::formatNumber($min));
        $inv->setAttribute('max_stock_formatted', $max !== null ? FormatHelper::formatNumber($max) : '∞');
        $inv->setAttribute('cost_price_formatted', FormatHelper::formatPrice($cost));
        $inv->setAttribute('selling_price', $sellingPrice);
        $inv->setAttribute('selling_price_formatted', FormatHelper::formatPrice($sellingPrice));
        $inv->setAttribute('stock_value', round($stockValue, 2));
        $inv->setAttribute('stock_value_formatted', FormatHelper::formatPrice($stockValue));
        $inv->setAttribute('secondary_unit_hint', $this->buildSecondaryUnitHint($inv, $qty, $baseUnitName));

        if ($inv->product && $inv->product->relationLoaded('productUnits')) {
            foreach ($inv->product->productUnits as $pu) {
                $rate = (float) ($pu->conversion_rate ?: 1);
                $puName = $pu->unit?->name ?? '';
                $pu->setAttribute('cost_price_formatted', FormatHelper::formatPrice($pu->cost_price));
                $pu->setAttribute('selling_price_formatted', FormatHelper::formatPrice($pu->selling_price));
                $pu->setAttribute('conversion_rate_formatted', FormatHelper::formatNumber($rate));
                $pu->setAttribute('converted_stock_text', $this->buildConvertedUnitText($qty, $rate, $puName, $baseUnitName));
            }
        }

        if ($inv->product && $inv->product->relationLoaded('productSuppliers')) {
            foreach ($inv->product->productSuppliers as $ps) {
                $ps->setAttribute('purchase_price_formatted', FormatHelper::formatPrice($ps->purchase_price));
            }
        }

        return $inv;
    }

    protected function buildSecondaryUnitHint(Inventory $inv, float $qty, string $baseUnitName): ?string
    {
        if ($qty <= 0 || !$inv->product || !$inv->product->relationLoaded('productUnits')) {
            return null;
        }

        $secondaryUnits = $inv->product->productUnits
            ->filter(fn ($u) => !$u->is_base_unit && (float) $u->conversion_rate > 1)
            ->sortByDesc(fn ($u) => (float) $u->conversion_rate);

        if ($secondaryUnits->isEmpty()) {
            return null;
        }

        $remaining = $qty;
        $parts = [];
        $hasSecondary = false;

        foreach ($secondaryUnits as $u) {
            $rate = (float) $u->conversion_rate;
            $count = floor($remaining / $rate);
            if ($count > 0) {
                $hasSecondary = true;
                $parts[] = trim(FormatHelper::formatNumber($count) . ' ' . ($u->unit?->name ?? ''));
                $remaining = round($remaining - $count * $rate, 2);
            }
        }

        if (!$hasSecondary) {
            return null;
        }

        if ($remaining > 0) {
            $parts[] = trim(FormatHelper::formatNumber($remaining) . ' ' . $baseUnitName);
        }

        return implode(', ', $parts);
    }

    protected function buildConvertedUnitText(float $qty, float $rate, string $unitName, string $baseUnitName): string
    {
        if ($qty <= 0 || $rate <= 0) {
            return '0';
        }
        if ($rate <= 1) {
            return trim(FormatHelper::formatNumber($qty) . ' ' . $baseUnitName);
        }

        $whole = floor($qty / $rate);
        $remainder = round($qty - $whole * $rate, 2);

        if ($whole <= 0) {
            return trim('0 ' . $unitName);
        }
        if ($remainder > 0) {
            return trim(
                FormatHelper::formatNumber($whole) . ' ' . $unitName . ' + ' . FormatHelper::formatNumber($remainder) . ' ' . $baseUnitName
            );
        }

        return trim(FormatHelper::formatNumber($whole) . ' ' . $unitName);
    }
}
