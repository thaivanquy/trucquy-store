<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Admin\StoreStaffRequest;
use App\Http\Requests\Api\Admin\UpdateStaffRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('role', User::ROLE_STAFF)
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active') && $request->input('is_active') !== '') {
            $isActive = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $staff = $query->paginate($perPage);

        return $this->successResponse($staff, 'Lấy danh sách nhân viên thành công.');
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $staff = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => !empty($validated['email']) ? $validated['email'] : null,
            'password' => !empty($validated['password']) ? $validated['password'] : 'user@123',
            'role' => User::ROLE_STAFF,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return $this->successResponse($staff, 'Tạo tài khoản nhân viên thành công.', 201);
    }

    public function show(User $staff): JsonResponse
    {
        if (!$staff->isStaff()) {
            return $this->errorResponse('Không tìm thấy tài khoản nhân viên.', 404);
        }

        return $this->successResponse($staff, 'Lấy thông tin nhân viên thành công.');
    }

    public function update(UpdateStaffRequest $request, User $staff): JsonResponse
    {
        if (!$staff->isStaff()) {
            return $this->errorResponse('Không tìm thấy tài khoản nhân viên.', 404);
        }

        $validated = $request->validated();

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => !empty($validated['email']) ? $validated['email'] : null,
        ];

        if (array_key_exists('is_active', $validated)) {
            $payload['is_active'] = (bool) $validated['is_active'];
        }

        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $staff->update($payload);

        return $this->successResponse($staff->fresh(), 'Cập nhật tài khoản nhân viên thành công.');
    }

    public function toggleStatus(User $staff): JsonResponse
    {
        if (!$staff->isStaff()) {
            return $this->errorResponse('Không tìm thấy tài khoản nhân viên.', 404);
        }

        $staff->is_active = !$staff->is_active;
        $staff->save();

        $message = $staff->is_active
            ? 'Đã mở khóa tài khoản nhân viên.'
            : 'Đã khóa tài khoản nhân viên.';

        return $this->successResponse($staff, $message);
    }

    public function destroy(User $staff): JsonResponse
    {
        if (!$staff->isStaff()) {
            return $this->errorResponse('Không tìm thấy tài khoản nhân viên.', 404);
        }

        $staff->delete();

        return $this->successResponse(null, 'Đã xóa tài khoản nhân viên.');
    }
}
