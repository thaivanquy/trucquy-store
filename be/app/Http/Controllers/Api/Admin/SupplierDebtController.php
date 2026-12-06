<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierDebtPayment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierDebtController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query()
            ->withSum(['purchases as total_debt' => function ($q) {
                $q->where('status', 'completed')->where('debt_amount', '>', 0);
            }], 'debt_amount')
            ->withSum(['purchases as total_purchased' => function ($q) {
                $q->where('status', 'completed');
            }], 'total_amount')
            ->withCount(['purchases as unpaid_count' => function ($q) {
                $q->where('status', 'completed')->where('debt_amount', '>', 0);
            }])
            ->withMax(['purchases as last_purchased_at' => function ($q) {
                $q->where('status', 'completed');
            }], 'purchased_at');

        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }

        if ($request->boolean('only_debt', true)) {
            $query->whereHas('purchases', function ($q) {
                $q->where('status', 'completed')->where('debt_amount', '>', 0);
            });
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $suppliers = $query->orderByDesc('total_debt')->orderBy('name')->paginate($perPage);

        return $this->successResponse($suppliers, 'Lấy danh sách công nợ nhà cung cấp thành công.');
    }

    public function stats(): JsonResponse
    {
        $totalDebt = (float) Purchase::where('status', 'completed')
            ->where('debt_amount', '>', 0)
            ->sum('debt_amount');

        $unpaidReceiptsCount = Purchase::where('status', 'completed')
            ->where('debt_amount', '>', 0)
            ->count();

        $suppliersWithDebtCount = Purchase::where('status', 'completed')
            ->where('debt_amount', '>', 0)
            ->whereNotNull('supplier_id')
            ->distinct('supplier_id')
            ->count('supplier_id');

        $totalPaidThisMonth = (float) SupplierDebtPayment::whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        return $this->successResponse([
            'total_debt' => $totalDebt,
            'unpaid_receipts_count' => $unpaidReceiptsCount,
            'suppliers_with_debt_count' => $suppliersWithDebtCount,
            'total_paid_this_month' => $totalPaidThisMonth,
        ], 'Lấy thống kê công nợ nhà cung cấp thành công.');
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $purchases = Purchase::query()
            ->where('supplier_id', $supplier->id)
            ->where('status', 'completed')
            ->where('debt_amount', '>', 0)
            ->with('items')
            ->orderBy('purchased_at')
            ->orderBy('id')
            ->get();

        $payments = SupplierDebtPayment::query()
            ->where('supplier_id', $supplier->id)
            ->with('purchase:id,code')
            ->latest('payment_date')
            ->latest('id')
            ->limit(50)
            ->get();

        $totalDebt = (float) $purchases->sum('debt_amount');

        return $this->successResponse([
            'supplier' => [
                'id' => $supplier->id,
                'code' => $supplier->code,
                'name' => $supplier->name,
                'phone' => $supplier->phone,
                'address' => $supplier->address,
                'total_debt' => $totalDebt,
            ],
            'purchases' => $purchases,
            'payments' => $payments,
        ], 'Lấy chi tiết công nợ nhà cung cấp thành công.');
    }

    public function pay(Request $request, Supplier $supplier): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'purchase_id' => ['nullable', 'integer', 'exists:purchases,id'],
            'payment_method' => ['nullable', 'in:cash,transfer,card'],
            'payment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Vui lòng nhập số tiền thanh toán.',
            'amount.min' => 'Số tiền thanh toán phải lớn hơn 0.',
        ]);

        $user = $request->user();
        $paymentMethod = $validated['payment_method'] ?? 'cash';
        $paymentDate = !empty($validated['payment_date'])
            ? Carbon::parse($validated['payment_date'])->toDateString()
            : now()->toDateString();
        $note = $validated['note'] ?? null;

        $result = DB::transaction(function () use ($supplier, $validated, $user, $paymentMethod, $paymentDate, $note) {
            $remainingToPay = (float) $validated['amount'];

            $query = Purchase::query()
                ->where('supplier_id', $supplier->id)
                ->where('status', 'completed')
                ->where('debt_amount', '>', 0)
                ->lockForUpdate();

            if (!empty($validated['purchase_id'])) {
                $query->where('id', (int) $validated['purchase_id']);
            } else {
                $query->orderBy('purchased_at')->orderBy('id');
            }

            $targetPurchases = $query->get();

            if ($targetPurchases->isEmpty()) {
                return null;
            }

            $totalApplied = 0;

            foreach ($targetPurchases as $purchase) {
                if ($remainingToPay <= 0) {
                    break;
                }

                $debt = (float) $purchase->debt_amount;
                $applyAmount = min($debt, $remainingToPay);
                if ($applyAmount <= 0) {
                    continue;
                }

                $purchase->paid_amount = round((float) $purchase->paid_amount + $applyAmount, 2);
                $purchase->debt_amount = max(0, round((float) $purchase->total_amount - (float) $purchase->paid_amount, 2));
                $purchase->payment_status = $purchase->debt_amount <= 0 ? 'paid' : 'partial';
                if ($purchase->payment_method === 'debt' || $purchase->debt_amount <= 0) {
                    $purchase->payment_method = $paymentMethod;
                }
                $purchase->save();

                SupplierDebtPayment::create([
                    'supplier_id' => $supplier->id,
                    'purchase_id' => $purchase->id,
                    'staff_id' => $user?->id,
                    'staff_name' => $user?->name ?? '',
                    'amount' => $applyAmount,
                    'payment_method' => $paymentMethod,
                    'payment_date' => $paymentDate,
                    'note' => $note,
                ]);

                $remainingToPay = round($remainingToPay - $applyAmount, 2);
                $totalApplied = round($totalApplied + $applyAmount, 2);
            }

            return $totalApplied;
        });

        if ($result === null || $result <= 0) {
            return $this->errorResponse('Không có phiếu nhập nào còn nợ để thanh toán.', 422);
        }

        return $this->show($supplier);
    }
}
