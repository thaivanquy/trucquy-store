<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\PayCustomerDebtRequest;
use App\Http\Requests\Api\Admin\StoreCustomerDebtRequest;
use App\Services\Admin\CustomerDebtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerDebtController extends Controller
{
    public function __construct(
        protected CustomerDebtService $debtService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $debts = $this->debtService->list($request->all());

        return $this->successResponse($debts, 'Lấy danh sách công nợ khách hàng thành công.');
    }

    public function stats(Request $request): JsonResponse
    {
        $stats = $this->debtService->stats($request->all());

        return $this->successResponse($stats, 'Lấy thống kê công nợ thành công.');
    }

    public function show(int $customerDebt): JsonResponse
    {
        $debt = $this->debtService->find($customerDebt);

        return $this->successResponse($debt, 'Lấy chi tiết công nợ thành công.');
    }

    public function store(StoreCustomerDebtRequest $request): JsonResponse
    {
        $debt = $this->debtService->create($request->validated(), $request->user()?->id);

        return $this->successResponse($debt, 'Ghi nợ khách hàng thành công.', 201);
    }

    public function pay(PayCustomerDebtRequest $request, int $customerDebt): JsonResponse
    {
        $debt = $this->debtService->find($customerDebt);
        $updated = $this->debtService->recordPayment($debt, $request->validated(), $request->user()?->id);

        return $this->successResponse($updated, 'Thanh toán công nợ thành công.');
    }

    public function cancel(int $customerDebt): JsonResponse
    {
        $debt = $this->debtService->find($customerDebt);
        $cancelled = $this->debtService->cancel($debt);

        return $this->successResponse($cancelled, 'Đã hủy phiếu ghi nợ thành công.');
    }
}
