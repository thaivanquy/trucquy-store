<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\StorePurchaseRequest;
use App\Http\Resources\PosProductResource;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierDebtPayment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::query()
            ->with([
                'items',
                'supplier:id,code,name,phone',
                'payments' => fn ($q) => $q->latest('payment_date')->latest('id'),
            ])
            ->latest('purchased_at')
            ->latest('id');

        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $childCatIds = Category::where('parent_id', $catId)->pluck('id')->toArray();
            $categoryIds = array_merge([$catId], $childCatIds);
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%")
                    ->orWhere('supplier_phone', 'like', "%{$search}%")
                    ->orWhere('staff_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', (int) $request->input('supplier_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->input('payment_method'));
        }

        if ($request->filled('start_date')) {
            $query->where('purchased_at', '>=', Carbon::parse((string) $request->input('start_date'))->startOfDay());
        }

        if ($request->filled('end_date')) {
            $query->where('purchased_at', '<=', Carbon::parse((string) $request->input('end_date'))->endOfDay());
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $purchases = $query->paginate($perPage);

        return $this->successResponse($purchases, 'Lấy danh sách phiếu nhập kho thành công.');
    }

    public function stats(Request $request): JsonResponse
    {
        $query = Purchase::query();

        if ($request->filled('start_date')) {
            $query->where('purchased_at', '>=', Carbon::parse((string) $request->input('start_date'))->startOfDay());
        }

        if ($request->filled('end_date')) {
            $query->where('purchased_at', '<=', Carbon::parse((string) $request->input('end_date'))->endOfDay());
        }

        $totalCount = (clone $query)->count();
        $completedCount = (clone $query)->where('status', 'completed')->count();
        $draftCount = (clone $query)->where('status', 'draft')->count();
        $totalAmount = (float) (clone $query)->where('status', 'completed')->sum('total_amount');
        $totalDebt = (float) (clone $query)->where('status', 'completed')->sum('debt_amount');

        return $this->successResponse([
            'total_count' => $totalCount,
            'completed_count' => $completedCount,
            'draft_count' => $draftCount,
            'total_amount' => $totalAmount,
            'total_debt' => $totalDebt,
        ], 'Lấy thống kê nhập kho thành công.');
    }

    public function show(Purchase $purchase): JsonResponse
    {
        $purchase->load([
            'items',
            'supplier:id,code,name,phone,address',
            'payments' => fn ($q) => $q->latest('payment_date')->latest('id'),
        ]);

        return $this->successResponse($purchase, 'Lấy chi tiết phiếu nhập kho thành công.');
    }

    public function products(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with([
                'category:id,name,code',
                'productUnits.unit:id,name,code',
                'baseUnit.unit:id,name,code',
                'inventory',
            ]);

        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $childCatIds = Category::where('parent_id', $catId)->pluck('id')->toArray();
            $categoryIds = array_merge([$catId], $childCatIds);
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('productUnits', function ($uq) use ($search) {
                        $uq->where('barcode', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->boolean('only_active', true)) {
            $query->where('is_active', true);
        }

        $limit = min(200, max(1, (int) $request->input('limit', 100)));
        $products = $query->orderBy('name', 'asc')->limit($limit)->get();

        return $this->successResponse(
            PosProductResource::collection($products),
            'Lấy danh sách sản phẩm nhập kho thành công.'
        );
    }

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children:id,parent_id'])
            ->orderBy('sort_order', 'asc')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'code', 'image', 'parent_id']);

        $categoryData = $categories->map(function ($cat) {
            $childIds = $cat->children->pluck('id')->toArray();
            $allIds = array_merge([$cat->id], $childIds);
            $productsCount = Product::where('is_active', true)
                ->whereIn('category_id', $allIds)
                ->count();

            return [
                'id' => $cat->id,
                'name' => $cat->name ?? '',
                'code' => $cat->code ?? '',
                'image' => $cat->image ?? '',
                'products_count' => $productsCount,
            ];
        });

        return $this->successResponse($categoryData, 'Lấy danh mục nhập kho thành công.');
    }

    public function suppliers(Request $request): JsonResponse
    {
        $query = Supplier::query()->active();

        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $childCatIds = Category::where('parent_id', $catId)->pluck('id')->toArray();
            $categoryIds = array_merge([$catId], $childCatIds);
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }

        $suppliers = $query
            ->orderBy('name', 'asc')
            ->limit(100)
            ->get(['id', 'code', 'name', 'phone', 'address', 'contact_person']);

        return $this->successResponse($suppliers, 'Lấy danh sách nhà cung cấp thành công.');
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $status = $validated['status'] ?? 'completed';
        $updateCostPrice = array_key_exists('update_cost_price', $validated)
            ? (bool) $validated['update_cost_price']
            : true;

        $purchase = DB::transaction(function () use ($validated, $user, $status, $updateCostPrice) {
            $purchasedAt = !empty($validated['purchased_at'])
                ? Carbon::parse($validated['purchased_at'])
                : now();

            $code = isset($validated['code']) ? trim((string) $validated['code']) : '';
            if ($code !== '') {
                if (Purchase::withTrashed()->where('code', $code)->exists()) {
                    throw ValidationException::withMessages([
                        'code' => ['Mã phiếu nhập đã tồn tại trong hệ thống.'],
                    ]);
                }
            } else {
                $code = Purchase::generateCode($purchasedAt);
            }

            $supplier = null;
            if (!empty($validated['supplier_id'])) {
                $supplier = Supplier::find($validated['supplier_id']);
            }

            $subtotal = 0;
            $totalItems = 0;
            $preparedItems = [];

            foreach ($validated['items'] as $itemData) {
                $product = Product::with(['productUnits.unit', 'baseUnit'])->findOrFail($itemData['product_id']);
                $quantity = (float) $itemData['quantity'];
                $unitPrice = (float) $itemData['unit_price'];
                $itemDiscount = (float) ($itemData['discount_amount'] ?? 0);

                $matchedUnit = null;
                if (!empty($itemData['unit_id'])) {
                    $matchedUnit = $product->productUnits->firstWhere('unit_id', (int) $itemData['unit_id']);
                }
                if (!$matchedUnit) {
                    $matchedUnit = $product->baseUnit ?? $product->productUnits->first();
                }

                $conversionRate = (float) ($itemData['conversion_rate'] ?? $matchedUnit?->conversion_rate ?? 1);
                if ($conversionRate <= 0) {
                    $conversionRate = 1;
                }

                $baseQuantity = round($quantity * $conversionRate, 2);
                $lineTotal = max(0, round($unitPrice * $quantity - $itemDiscount, 2));
                $subtotal += $lineTotal;
                $totalItems += (int) ceil($quantity);

                $unitId = $itemData['unit_id'] ?? $matchedUnit?->unit_id;
                $unitName = $itemData['unit_name'] ?? $matchedUnit?->unit?->name ?? '';

                $preparedItems[] = [
                    'product' => $product,
                    'matched_unit' => $matchedUnit,
                    'base_quantity' => $baseQuantity,
                    'data' => [
                        'product_id' => $product->id,
                        'unit_id' => $unitId,
                        'product_code' => $product->code ?? '',
                        'product_name' => $product->name ?? '',
                        'unit_name' => $unitName,
                        'conversion_rate' => $conversionRate,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $itemDiscount,
                        'total_price' => $lineTotal,
                    ],
                ];
            }

            $discountType = $validated['discount_type'] ?? 'amount';
            $discountValue = (float) ($validated['discount_value'] ?? 0);
            $discountAmount = $discountType === 'percent'
                ? round($subtotal * min(100, max(0, $discountValue)) / 100, 2)
                : min($subtotal, max(0, $discountValue));

            $otherFee = max(0, (float) ($validated['other_fee'] ?? 0));
            $totalAmount = max(0, round($subtotal - $discountAmount + $otherFee, 2));

            $paymentMethod = $validated['payment_method'] ?? 'cash';
            $paidAmount = array_key_exists('paid_amount', $validated) && $validated['paid_amount'] !== null
                ? min($totalAmount, max(0, (float) $validated['paid_amount']))
                : ($paymentMethod === 'debt' ? 0 : $totalAmount);
            $debtAmount = max(0, round($totalAmount - $paidAmount, 2));

            if (($paymentMethod === 'debt' || $debtAmount > 0) && !$supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => ['Vui lòng chọn nhà cung cấp khi ghi nợ.'],
                ]);
            }

            $paymentStatus = $debtAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

            $purchase = Purchase::create([
                'code' => $code,
                'supplier_id' => $supplier?->id,
                'supplier_name' => $supplier?->name,
                'supplier_phone' => $supplier?->phone,
                'staff_id' => $user?->id,
                'staff_name' => $user?->name ?? '',
                'status' => $status,
                'total_items' => $totalItems,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'vat_percent' => 0,
                'vat_amount' => 0,
                'other_fee' => $otherFee,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'debt_amount' => $debtAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'purchased_at' => $purchasedAt,
                'note' => $validated['note'] ?? null,
            ]);

            foreach ($preparedItems as $entry) {
                $itemRow = $purchase->items()->create($entry['data']);

                if ($status === 'completed') {
                    $this->applyStockIn(
                        $entry['product'],
                        $entry['matched_unit'],
                        (float) $entry['base_quantity'],
                        (float) $itemRow->unit_price,
                        (float) $itemRow->total_price,
                        (float) $itemRow->conversion_rate,
                        $updateCostPrice
                    );
                }
            }

            return $purchase->load(['items', 'supplier:id,code,name,phone']);
        });

        $message = $status === 'draft'
            ? 'Đã lưu nháp phiếu nhập kho thành công.'
            : 'Nhập kho thành công! Tồn kho đã được cập nhật.';

        return $this->successResponse($purchase, $message, 201);
    }

    public function complete(Purchase $purchase): JsonResponse
    {
        if ($purchase->status === 'completed') {
            return $this->errorResponse('Phiếu nhập này đã hoàn thành trước đó.', 422);
        }

        if ($purchase->status === 'cancelled') {
            return $this->errorResponse('Không thể hoàn thành phiếu nhập đã hủy.', 422);
        }

        $updated = DB::transaction(function () use ($purchase) {
            $purchase->load('items.product.productUnits', 'items.product.baseUnit');

            foreach ($purchase->items as $item) {
                if (!$item->product) {
                    continue;
                }
                $matchedUnit = $item->unit_id
                    ? $item->product->productUnits->firstWhere('unit_id', $item->unit_id)
                    : ($item->product->baseUnit ?? $item->product->productUnits->first());

                $conversionRate = max(1, (float) ($item->conversion_rate ?? 1));
                $baseQty = round((float) $item->quantity * $conversionRate, 2);

                $this->applyStockIn(
                    $item->product,
                    $matchedUnit,
                    $baseQty,
                    (float) $item->unit_price,
                    (float) $item->total_price,
                    $conversionRate,
                    true
                );
            }

            $purchase->status = 'completed';
            $purchase->save();

            return $purchase->fresh(['items', 'supplier:id,code,name,phone']);
        });

        return $this->successResponse($updated, 'Đã hoàn thành phiếu nhập và cập nhật tồn kho.');
    }

    public function cancel(Purchase $purchase): JsonResponse
    {
        if ($purchase->status === 'cancelled') {
            return $this->errorResponse('Phiếu nhập này đã được hủy trước đó.', 422);
        }

        if ($purchase->status === 'completed') {
            return $this->errorResponse('Không thể hủy phiếu đã hoàn thành nhập kho.', 422);
        }

        $purchase->status = 'cancelled';
        $purchase->save();

        return $this->successResponse(
            $purchase->fresh(['items', 'supplier:id,code,name,phone']),
            'Đã hủy phiếu nhập kho thành công.'
        );
    }

    public function pay(Request $request, Purchase $purchase): JsonResponse
    {
        if ($purchase->status === 'cancelled') {
            return $this->errorResponse('Không thể thanh toán cho phiếu nhập đã hủy.', 422);
        }

        if ((float) $purchase->debt_amount <= 0) {
            return $this->errorResponse('Phiếu nhập này đã thanh toán đủ.', 422);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['nullable', 'in:cash,transfer,card'],
            'payment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Vui lòng nhập số tiền thanh toán.',
            'amount.min' => 'Số tiền thanh toán phải lớn hơn 0.',
        ]);

        $updated = DB::transaction(function () use ($purchase, $validated, $request) {
            $locked = Purchase::where('id', $purchase->id)->lockForUpdate()->firstOrFail();
            $payAmount = min((float) $locked->debt_amount, (float) $validated['amount']);

            $locked->paid_amount = round((float) $locked->paid_amount + $payAmount, 2);
            $locked->debt_amount = max(0, round((float) $locked->total_amount - (float) $locked->paid_amount, 2));
            $locked->payment_status = $locked->debt_amount <= 0 ? 'paid' : 'partial';

            if (!empty($validated['payment_method']) && ($locked->payment_method === 'debt' || $locked->debt_amount <= 0)) {
                $locked->payment_method = $validated['payment_method'];
            }

            $locked->save();

            if ($locked->supplier_id) {
                $user = $request->user();
                $paymentDate = !empty($validated['payment_date'])
                    ? Carbon::parse($validated['payment_date'])
                    : now();

                SupplierDebtPayment::create([
                    'supplier_id' => $locked->supplier_id,
                    'purchase_id' => $locked->id,
                    'staff_id' => $user?->id,
                    'staff_name' => $user?->name ?? '',
                    'amount' => $payAmount,
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'payment_date' => $paymentDate,
                    'note' => $validated['note'] ?? null,
                ]);
            }

            return $locked->fresh([
                'items',
                'supplier:id,code,name,phone,address',
                'payments' => fn ($q) => $q->latest('payment_date')->latest('id'),
            ]);
        });

        return $this->successResponse($updated, 'Thanh toán công nợ nhà cung cấp thành công.');
    }

    protected function applyStockIn(
        Product $product,
        $matchedUnit,
        float $baseQuantity,
        float $unitPrice,
        float $lineTotal,
        float $conversionRate,
        bool $updateCostPrice
    ): void {
        $inventory = Inventory::where('product_id', $product->id)
            ->lockForUpdate()
            ->first();

        if (!$inventory) {
            $inventory = Inventory::create([
                'product_id' => $product->id,
                'quantity' => 0,
                'min_stock' => 5,
                'cost_price' => 0,
            ]);
        }

        $inventory->quantity = round((float) $inventory->quantity + $baseQuantity, 2);

        if ($updateCostPrice && $unitPrice > 0 && $baseQuantity > 0) {
            $baseUnitCost = round($lineTotal / $baseQuantity, 2);
            $inventory->cost_price = $baseUnitCost;

            if ($product->baseUnit) {
                $product->baseUnit->update(['cost_price' => $baseUnitCost]);
            }

            if ($matchedUnit && !$matchedUnit->is_base_unit && $conversionRate > 0) {
                $matchedUnit->update(['cost_price' => round($baseUnitCost * $conversionRate, 2)]);
            }
        }

        $inventory->save();
    }
}
