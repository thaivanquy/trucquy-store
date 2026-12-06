<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $limit = max(1, min(30, (int) $request->input('limit', 15)));
        $data = $this->notificationService->getNotifications((int) $request->user()->id, $limit);

        return $this->successResponse($data, 'Lấy danh sách thông báo thành công.');
    }

    public function markAsRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:120'],
        ]);

        $this->notificationService->markAsRead((int) $request->user()->id, $validated['key']);

        return $this->successResponse(null, 'Đã đánh dấu thông báo đã đọc.');
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'keys' => ['nullable', 'array'],
            'keys.*' => ['string', 'max:120'],
        ]);

        $this->notificationService->markAllAsRead(
            (int) $request->user()->id,
            $validated['keys'] ?? []
        );

        return $this->successResponse(null, 'Đã đánh dấu tất cả thông báo đã đọc.');
    }
}
