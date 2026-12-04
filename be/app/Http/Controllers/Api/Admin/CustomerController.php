<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customer\StoreCustomerRequest;
use App\Http\Requests\Admin\Customer\UpdateCustomerRequest;
use App\Services\Admin\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerService $customerService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->list($request->all());

        return $this->successResponse($customers, 'Lấy danh sách khách hàng thành công.');
    }

    public function stats(): JsonResponse
    {
        $stats = $this->customerService->stats();

        return $this->successResponse($stats, 'Lấy thống kê khách hàng thành công.');
    }

    public function show(int $customer): JsonResponse
    {
        $found = $this->customerService->find($customer);

        return $this->successResponse($found, 'Lấy thông tin khách hàng thành công.');
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->create($request->validated());

        return $this->successResponse($customer, 'Tạo khách hàng mới thành công.', 201);
    }

    public function update(UpdateCustomerRequest $request, int $customer): JsonResponse
    {
        $found = $this->customerService->find($customer);
        $updated = $this->customerService->update($found, $request->validated());

        return $this->successResponse($updated, 'Cập nhật khách hàng thành công.');
    }

    public function destroy(int $customer): JsonResponse
    {
        $found = $this->customerService->find($customer);
        $this->customerService->delete($found);

        return $this->successResponse(null, 'Đã xóa khách hàng thành công.');
    }

    public function toggleStatus(int $customer): JsonResponse
    {
        $found = $this->customerService->find($customer);
        $updated = $this->customerService->toggleStatus($found);

        $statusText = $updated->is_active ? 'kích hoạt' : 'tạm dừng';

        return $this->successResponse($updated, "Đã {$statusText} khách hàng thành công.");
    }
}
