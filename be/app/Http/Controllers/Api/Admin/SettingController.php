<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Setting\UpdateSettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return $this->successResponse(
            Setting::getAllSettings(),
            'Lấy cài đặt hệ thống thành công.'
        );
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        Setting::setValue(
            Setting::LOYALTY_AMOUNT_PER_POINT_KEY,
            $validated['loyalty_amount_per_point'],
            ['type' => 'integer', 'group' => 'loyalty']
        );

        Setting::setValue(
            Setting::STORE_NAME_KEY,
            trim((string) ($validated['store_name'] ?? '')),
            ['type' => 'string', 'group' => 'store']
        );

        Setting::setValue(
            Setting::STORE_LOGO_KEY,
            $validated['store_logo'] ?? null,
            ['type' => 'string', 'group' => 'store']
        );

        return $this->successResponse(
            Setting::getAllSettings(),
            'Cập nhật cài đặt hệ thống thành công.'
        );
    }
}
