<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\StoreOrderRequest;
use App\Models\Customer;
use App\Models\CustomerDebt;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Admin\CustomerDebtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        if ($request->filled('order_type')) {
            $query->where('order_type', (string) $request->input('order_type'));
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->input('payment_method'));
        }

        if ($request->user()?->isStaff()) {
            $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
        } else {
            if ($request->filled('start_date')) {
                $query->where('created_at', '>=', \Carbon\Carbon::parse((string) $request->input('start_date'))->startOfDay());
            }

            if ($request->filled('end_date')) {
                $query->where('created_at', '<=', \Carbon\Carbon::parse((string) $request->input('end_date'))->endOfDay());
            }
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $orders = $query->paginate($perPage);

        return $this->successResponse($orders, 'Lấy danh sách đơn hàng thành công.');
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if ($request->user()?->isStaff() && !$order->created_at?->isToday()) {
            return $this->errorResponse('Nhân viên chỉ được xem đơn hàng trong ngày hôm nay.', 403);
        }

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

                // Kiểm tra và trừ tồn kho theo đơn vị cơ bản
                $inventory = Inventory::where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();
                $deductQty = round($quantity * $conversionRate, 4);
                $availableQty = $inventory ? (float) $inventory->quantity : 0.0;

                if ($availableQty + 1e-6 < $deductQty) {
                    $baseUnitName = $product->baseUnit?->unit?->name ?? '';
                    $availableText = rtrim(rtrim(number_format($availableQty, 2, '.', ''), '0'), '.');
                    $unitSuffix = $baseUnitName !== '' ? " {$baseUnitName}" : '';
                    throw ValidationException::withMessages([
                        'items' => [
                            "Sản phẩm \"{$product->name}\" không đủ tồn kho (còn {$availableText}{$unitSuffix}).",
                        ],
                    ]);
                }

                $inventory->quantity = max(0, round($availableQty - $deductQty, 2));
                $inventory->save();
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

            $paymentMethod = $validated['payment_method'] ?? 'cash';
            $customerId = $validated['customer_id'] ?? null;
            $customerName = $validated['customer_name'] ?? '';
            $customerPhone = $validated['customer_phone'] ?? '';
            $customer = null;

            if ($customerId) {
                $customer = Customer::lockForUpdate()->find($customerId);
                if ($customer) {
                    if (empty($customerName)) {
                        $customerName = $customer->name;
                    }
                    if (empty($customerPhone)) {
                        $customerPhone = $customer->phone ?? '';
                    }
                    $customer->increment('total_orders');
                    $customer->total_spent = (float) $customer->total_spent + $totalAmount;

                    $amountPerPoint = Setting::getLoyaltyAmountPerPoint();
                    $earnedPoints = $amountPerPoint > 0 ? (int) floor($totalAmount / $amountPerPoint) : 0;
                    if ($earnedPoints > 0) {
                        $customer->points = (int) $customer->points + $earnedPoints;
                    }

                    $customer->save();
                } else {
                    $customerId = null;
                }
            }

            if ($paymentMethod === 'debt' && !$customer) {
                throw ValidationException::withMessages([
                    'customer_id' => ['Vui lòng chọn khách hàng để ghi nợ.'],
                ]);
            }

            $order = Order::create([
                'code' => $code,
                'order_type' => $validated['order_type'] ?? 'pos',
                'cashier_id' => $user?->id,
                'cashier_name' => $user?->name ?? '',
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'total_items' => $totalItems,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'vat_percent' => $vatPercent,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'note' => $validated['note'] ?? '',
            ]);

            $order->items()->createMany($preparedItems);

            if ($paymentMethod === 'debt' && $customer) {
                $debt = CustomerDebt::create([
                    'customer_id' => $customer->id,
                    'order_id' => $order->id,
                    'purchase_date' => $validated['purchase_date'] ?? now()->toDateString(),
                    'total_amount' => $totalAmount,
                    'paid_amount' => 0,
                    'remaining_amount' => $totalAmount,
                    'status' => $totalAmount > 0 ? 'unpaid' : 'paid',
                    'note' => $validated['note'] ?? "Ghi nợ từ đơn hàng {$order->code}",
                    'created_by' => $user?->id,
                ]);

                $debtItems = array_map(fn (array $item) => [
                    'product_id' => $item['product_id'],
                    'unit_id' => $item['unit_id'],
                    'product_code' => $item['product_code'],
                    'product_name' => $item['product_name'],
                    'unit_name' => $item['unit_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ], $preparedItems);

                $debt->items()->createMany($debtItems);
                app(CustomerDebtService::class)->syncCustomerDebt($customer);
            }

            return $order->load('items');
        });

        return $this->successResponse($order, 'Thanh toán và lưu đơn hàng thành công.', 201);
    }
}
