<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $inventories = $this->inventoryService->list($request->all());

        return $this->successResponse($inventories, 'Lấy danh sách tồn kho thành công.');
    }

    public function stats(): JsonResponse
    {
        $stats = $this->inventoryService->getStats();

        return $this->successResponse($stats, 'Lấy thống kê tồn kho thành công.');
    }

    public function show(int $inventory): JsonResponse
    {
        $detail = $this->inventoryService->getDetail($inventory);

        return $this->successResponse($detail, 'Lấy chi tiết tồn kho thành công.');
    }

    public function update(Request $request, int $inventory): JsonResponse
    {
        $validated = $request->validate([
            'min_stock' => ['required', 'numeric', 'min:0'],
            'max_stock' => ['nullable', 'numeric', 'gte:min_stock'],
        ], [
            'min_stock.required' => 'Vui lòng nhập định mức tồn tối thiểu.',
            'min_stock.numeric' => 'Định mức tồn tối thiểu phải là số.',
            'min_stock.min' => 'Định mức tồn tối thiểu không được nhỏ hơn 0.',
            'max_stock.numeric' => 'Định mức tồn tối đa phải là số.',
            'max_stock.gte' => 'Định mức tồn tối đa phải lớn hơn hoặc bằng tồn tối thiểu.',
        ]);

        $found = $this->inventoryService->find($inventory);
        $updated = $this->inventoryService->updateThresholds($found, $validated);

        return $this->successResponse($updated, 'Cập nhật định mức tồn kho thành công.');
    }
}
