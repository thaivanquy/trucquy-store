<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\StoreOrderRequest;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::query()->with('items')->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate((int) $request->input('per_page', 20));

        return $this->successResponse($orders, 'Lấy danh sách đơn hàng thành công.');
    }

    public function show(Order $order): JsonResponse
    {
        $order->load('items');

        return $this->successResponse($order, 'Lấy chi tiết đơn hàng thành công.');
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $order = DB::transaction(function () use ($validated, $user) {
            $code = $validated['order_code'] ?? null;
            if (!$code || Order::where('code', $code)->exists()) {
                $code = 'TQ-ORD-' . now()->format('ymdHis') . '-' . random_int(100, 999);
            }

            $subtotal = 0;
            $totalItems = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::with('productUnits')->findOrFail($itemData['product_id']);
                $quantity = (float) $itemData['quantity'];
                $unitPrice = (float) $itemData['price'];
                $itemDiscount = (float) ($itemData['discount'] ?? 0);
                $conversionRate = (float) ($itemData['conversion_rate'] ?? 1);
                $unitId = $itemData['unit_id'] ?? null;

                $matchedUnit = $product->productUnits->firstWhere('unit_id', $unitId)
                    ?? $product->productUnits->firstWhere('is_base_unit', true)
                    ?? $product->productUnits->first();
                $costPrice = $matchedUnit ? (float) $matchedUnit->cost_price : 0;

                $lineTotal = max(0, $unitPrice * $quantity - $itemDiscount);
                $subtotal += $lineTotal;
                $totalItems += (int) ceil($quantity);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'unit_id' => $unitId,
                    'product_code' => $product->code ?? '',
                    'product_name' => $product->name ?? '',
                    'unit_name' => $itemData['unit_name'] ?? '',
                    'conversion_rate' => $conversionRate,
                    'quantity' => $quantity,
                    'cost_price' => $costPrice,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $itemDiscount,
                    'total_price' => $lineTotal,
                ];

                // Trừ tồn kho theo đơn vị cơ bản
                $inventory = Inventory::where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();
                if ($inventory) {
                    $deductQty = $quantity * $conversionRate;
                    $inventory->quantity = max(0, (float) $inventory->quantity - $deductQty);
                    $inventory->save();
                }
            }

            $discountType = $validated['discount_type'] ?? 'amount';
            $discountValue = (float) ($validated['discount_value'] ?? 0);
            $discountAmount = $discountType === 'percent'
                ? round($subtotal * $discountValue / 100)
                : min($subtotal, $discountValue);

            $afterDiscount = max(0, $subtotal - $discountAmount);
            $vatPercent = (float) ($validated['vat_percent'] ?? 0);
            $vatAmount = $vatPercent > 0 ? round($afterDiscount * $vatPercent / 100) : 0;
            $totalAmount = $afterDiscount + $vatAmount;

            $order = Order::create([
                'code' => $code,
                'order_type' => $validated['order_type'] ?? 'pos',
                'cashier_id' => $user?->id,
                'cashier_name' => $user?->name ?? '',
                'customer_id' => $validated['customer_id'] ?? null,
                'customer_name' => $validated['customer_name'] ?? '',
                'customer_phone' => $validated['customer_phone'] ?? '',
                'total_items' => $totalItems,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'vat_percent' => $vatPercent,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'note' => $validated['note'] ?? '',
            ]);

            $order->items()->createMany($preparedItems);

            return $order->load('items');
        });

        return $this->successResponse($order, 'Thanh toán và lưu đơn hàng thành công.', 201);
    }
}
