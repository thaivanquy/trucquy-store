<?php

namespace App\Services\Admin;

use App\Models\Customer;
use App\Models\CustomerDebt;
use App\Models\CustomerDebtPayment;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerDebtService
{
    public function list(array $filters = []): LengthAwarePaginator|Collection
    {
        $query = CustomerDebt::query()
            ->with(['customer:id,code,name,phone,debt', 'items', 'payments'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id');

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('purchase_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('purchase_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items', function ($iq) use ($search) {
                        $iq->where('product_name', 'like', "%{$search}%")
                            ->orWhere('product_code', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['all']) && filter_var($filters['all'], FILTER_VALIDATE_BOOLEAN)) {
            return $query->get();
        }

        $perPage = (int) ($filters['per_page'] ?? 20);
        $perPage = max(1, min($perPage, 100));

        return $query->paginate($perPage);
    }

    public function stats(array $filters = []): array
    {
        $query = CustomerDebt::query();

        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        $base = (clone $query)->where('status', '!=', 'cancelled');

        return [
            'total_debts' => (clone $base)->count(),
            'unpaid_count' => (clone $base)->where('status', 'unpaid')->count(),
            'partial_count' => (clone $base)->where('status', 'partial')->count(),
            'paid_count' => (clone $base)->where('status', 'paid')->count(),
            'cancelled_count' => (clone $query)->where('status', 'cancelled')->count(),
            'total_amount' => (float) (clone $base)->sum('total_amount'),
            'total_paid' => (float) (clone $base)->sum('paid_amount'),
            'total_remaining' => (float) (clone $base)->sum('remaining_amount'),
        ];
    }

    public function find(int $id): CustomerDebt
    {
        return CustomerDebt::with(['customer:id,code,name,phone,debt', 'items', 'payments', 'order'])
            ->findOrFail($id);
    }

    public function create(array $data, ?int $userId = null): CustomerDebt
    {
        return DB::transaction(function () use ($data, $userId) {
            $customer = Customer::lockForUpdate()->findOrFail($data['customer_id']);

            $preparedItems = [];
            $totalAmount = 0;

            foreach ($data['items'] as $itemData) {
                $product = !empty($itemData['product_id'])
                    ? Product::find($itemData['product_id'])
                    : null;

                $quantity = (float) ($itemData['quantity'] ?? 1);
                $unitPrice = (float) ($itemData['unit_price'] ?? 0);
                $lineTotal = round($quantity * $unitPrice, 2);
                $totalAmount += $lineTotal;

                $preparedItems[] = [
                    'product_id' => $product?->id ?? ($itemData['product_id'] ?? null),
                    'unit_id' => $itemData['unit_id'] ?? null,
                    'product_code' => $itemData['product_code'] ?? $product?->code ?? '',
                    'product_name' => $itemData['product_name'] ?? $product?->name ?? 'Sản phẩm',
                    'unit_name' => $itemData['unit_name'] ?? '',
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $paidAmount = min($totalAmount, max(0, (float) ($data['paid_amount'] ?? 0)));
            $remainingAmount = max(0, $totalAmount - $paidAmount);

            $status = 'unpaid';
            if ($remainingAmount <= 0 && $totalAmount > 0) {
                $status = 'paid';
            } elseif ($paidAmount > 0) {
                $status = 'partial';
            }

            $debt = CustomerDebt::create([
                'customer_id' => $customer->id,
                'order_id' => $data['order_id'] ?? null,
                'purchase_date' => $data['purchase_date'] ?? now()->toDateString(),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'status' => $status,
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            $debt->items()->createMany($preparedItems);

            if ($paidAmount > 0) {
                CustomerDebtPayment::create([
                    'customer_debt_id' => $debt->id,
                    'customer_id' => $customer->id,
                    'amount' => $paidAmount,
                    'payment_date' => $data['purchase_date'] ?? now()->toDateString(),
                    'payment_method' => $data['payment_method'] ?? 'cash',
                    'note' => 'Thanh toán trước khi ghi nợ',
                    'created_by' => $userId,
                ]);
            }

            $this->syncCustomerDebt($customer);

            return $debt->load(['customer:id,code,name,phone,debt', 'items', 'payments']);
        });
    }

    public function recordPayment(CustomerDebt $debt, array $data, ?int $userId = null): CustomerDebt
    {
        return DB::transaction(function () use ($debt, $data, $userId) {
            $lockedDebt = CustomerDebt::lockForUpdate()->findOrFail($debt->id);
            $customer = Customer::lockForUpdate()->findOrFail($lockedDebt->customer_id);

            if ($lockedDebt->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => ['Không thể thanh toán phiếu nợ đã hủy.'],
                ]);
            }

            $amount = (float) $data['amount'];
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Số tiền thanh toán phải lớn hơn 0.'],
                ]);
            }

            if ($amount > (float) $lockedDebt->remaining_amount) {
                throw ValidationException::withMessages([
                    'amount' => ['Số tiền thanh toán không được vượt quá số nợ còn lại.'],
                ]);
            }

            CustomerDebtPayment::create([
                'customer_debt_id' => $lockedDebt->id,
                'customer_id' => $customer->id,
                'amount' => $amount,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'note' => $data['note'] ?? null,
                'created_by' => $userId,
            ]);

            $newPaid = (float) $lockedDebt->paid_amount + $amount;
            $newRemaining = max(0, (float) $lockedDebt->total_amount - $newPaid);

            $lockedDebt->paid_amount = $newPaid;
            $lockedDebt->remaining_amount = $newRemaining;
            $lockedDebt->status = $newRemaining <= 0 ? 'paid' : 'partial';
            $lockedDebt->save();

            $this->syncCustomerDebt($customer);

            return $lockedDebt->fresh(['customer:id,code,name,phone,debt', 'items', 'payments']);
        });
    }

    public function cancel(CustomerDebt $debt): CustomerDebt
    {
        return DB::transaction(function () use ($debt) {
            $lockedDebt = CustomerDebt::lockForUpdate()->findOrFail($debt->id);
            $customer = Customer::lockForUpdate()->findOrFail($lockedDebt->customer_id);

            if ($lockedDebt->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => ['Phiếu nợ này đã được hủy trước đó.'],
                ]);
            }

            if ((float) $lockedDebt->paid_amount > 0) {
                throw ValidationException::withMessages([
                    'status' => ['Không thể hủy phiếu nợ đã có thanh toán.'],
                ]);
            }

            $lockedDebt->status = 'cancelled';
            $lockedDebt->remaining_amount = 0;
            $lockedDebt->save();

            $this->syncCustomerDebt($customer);

            return $lockedDebt->fresh(['customer:id,code,name,phone,debt', 'items', 'payments']);
        });
    }

    public function syncCustomerDebt(Customer $customer): void
    {
        $totalRemaining = (float) CustomerDebt::where('customer_id', $customer->id)
            ->where('status', '!=', 'cancelled')
            ->sum('remaining_amount');

        $customer->debt = $totalRemaining;
        $customer->save();
    }
}
