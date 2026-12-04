<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customer\StoreCustomerRequest;
use App\Http\Resources\PosProductResource;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Admin\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosController extends Controller
{
    /**
     * Lấy danh sách sản phẩm phục vụ POS (hỗ trợ search barcode, name, code & filter category).
     */
    public function products(Request $request): JsonResponse
    {
        $query = Product::query()
            ->where('is_active', true)
            ->with([
                'category:id,name,code',
                'productUnits.unit:id,name,code',
                'baseUnit.unit:id,name,code',
                'inventory',
            ]);

        // Filter by category (bao gồm cả danh mục con nếu có)
        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $childCatIds = Category::where('parent_id', $catId)->pluck('id')->toArray();
            $categoryIds = array_merge([$catId], $childCatIds);
            $query->whereIn('category_id', $categoryIds);
        }

        // Search by keyword / barcode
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

        $products = $query->orderBy('name', 'asc')->get();

        return $this->successResponse(
            PosProductResource::collection($products),
            'Lấy danh sách sản phẩm POS thành công.'
        );
    }

    /**
     * Lấy danh mục phục vụ POS (kèm số lượng sản phẩm đang hoạt động).
     */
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

        return $this->successResponse(
            $categoryData,
            'Lấy danh mục POS thành công.'
        );
    }

    /**
     * Lấy danh sách khách hàng phục vụ POS (hỗ trợ tìm kiếm theo tên, SĐT, mã KH).
     */
    public function customers(Request $request): JsonResponse
    {
        $query = Customer::query()->active();

        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }

        $customers = $query
            ->orderBy('name', 'asc')
            ->limit(50)
            ->get(['id', 'code', 'name', 'phone', 'email', 'address', 'customer_group', 'points', 'debt']);

        return $this->successResponse(
            $customers,
            'Lấy danh sách khách hàng POS thành công.'
        );
    }

    /**
     * Tạo nhanh khách hàng từ màn hình POS.
     */
    public function storeCustomer(StoreCustomerRequest $request, CustomerService $customerService): JsonResponse
    {
        $data = $request->validated();
        if (empty($data['phone'])) {
            return $this->errorResponse('Vui lòng nhập số điện thoại khách hàng.', 422);
        }

        $customer = $customerService->create($data);

        return $this->successResponse(
            $customer->only(['id', 'code', 'name', 'phone', 'email', 'address', 'customer_group', 'points', 'debt']),
            'Tạo khách hàng mới thành công.',
            201
        );
    }
}
