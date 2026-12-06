<?php

namespace App\Services\Admin;

use App\Models\AdminNotificationRead;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;

class NotificationService
{
    private const SOURCE_LIMIT = 6;

    public function getNotifications(int $userId, int $limit = 15): array
    {
        $items = array_merge(
            $this->buildOrderNotifications(),
            $this->buildLowStockNotifications(),
            $this->buildCustomerNotifications(),
        );

        usort($items, static fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);
        $items = array_slice($items, 0, max(1, $limit));

        $keys = array_column($items, 'key');
        $readKeys = $keys === []
            ? []
            : AdminNotificationRead::query()
                ->where('user_id', $userId)
                ->whereIn('notification_key', $keys)
                ->pluck('notification_key')
                ->all();

        $readMap = array_flip($readKeys);
        $unreadCount = 0;

        $formatted = array_map(static function (array $item) use ($readMap, &$unreadCount): array {
            $isRead = isset($readMap[$item['key']]);
            if (!$isRead) {
                $unreadCount++;
            }

            unset($item['timestamp']);
            $item['is_read'] = $isRead;

            return $item;
        }, $items);

        return [
            'items' => $formatted,
            'unread_count' => $unreadCount,
            'total_count' => count($formatted),
        ];
    }

    public function markAsRead(int $userId, string $notificationKey): void
    {
        AdminNotificationRead::updateOrCreate(
            [
                'user_id' => $userId,
                'notification_key' => $notificationKey,
            ],
            [
                'read_at' => now(),
            ]
        );
    }

    public function markAllAsRead(int $userId, array $keys = []): void
    {
        if ($keys === []) {
            $data = $this->getNotifications($userId);
            $keys = array_column($data['items'], 'key');
        }

        $now = now();
        foreach (array_unique($keys) as $key) {
            if (!is_string($key) || $key === '') {
                continue;
            }

            AdminNotificationRead::updateOrCreate(
                [
                    'user_id' => $userId,
                    'notification_key' => $key,
                ],
                [
                    'read_at' => $now,
                ]
            );
        }
    }

    private function buildOrderNotifications(): array
    {
        $orders = Order::query()
            ->latest('id')
            ->limit(self::SOURCE_LIMIT)
            ->get(['id', 'code', 'customer_name', 'total_amount', 'created_at']);

        return $orders->map(function (Order $order): array {
            $amountFormatted = number_format((float) $order->total_amount, 0, ',', '.');
            $customerName = $order->customer_name ?: 'Khách lẻ';

            return [
                'key' => "order:{$order->id}",
                'type' => 'order',
                'title' => "Đơn hàng mới #{$order->code}",
                'description' => "{$customerName} • {$amountFormatted} ₫",
                'route_name' => 'admin-orders',
                'created_at' => $order->created_at?->toIso8601String(),
                'timestamp' => $order->created_at?->timestamp ?? 0,
            ];
        })->all();
    }

    private function buildLowStockNotifications(): array
    {
        $inventories = Inventory::query()
            ->with(['product.baseUnit.unit'])
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->whereColumn('quantity', '<=', 'min_stock')
            ->orderBy('quantity', 'asc')
            ->limit(self::SOURCE_LIMIT)
            ->get();

        return $inventories->map(function (Inventory $inv): array {
            $productName = $inv->product?->name ?? 'Sản phẩm';
            $unitName = $inv->product?->baseUnit?->unit?->name ?? 'sản phẩm';
            $qty = (float) $inv->quantity;
            $qtyFormatted = rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');

            $description = $qty <= 0
                ? "{$productName} đã hết hàng"
                : "{$productName} chỉ còn {$qtyFormatted} {$unitName}";

            return [
                'key' => "low_stock:{$inv->product_id}",
                'type' => 'low_stock',
                'title' => 'Cảnh báo tồn kho',
                'description' => $description,
                'route_name' => 'admin-products',
                'created_at' => $inv->updated_at?->toIso8601String(),
                'timestamp' => $inv->updated_at?->timestamp ?? 0,
            ];
        })->all();
    }

    private function buildCustomerNotifications(): array
    {
        $customers = Customer::query()
            ->latest('id')
            ->limit(self::SOURCE_LIMIT)
            ->get(['id', 'name', 'created_at']);

        return $customers->map(function (Customer $customer): array {
            return [
                'key' => "customer:{$customer->id}",
                'type' => 'customer',
                'title' => 'Khách hàng mới',
                'description' => "{$customer->name} vừa mở tài khoản",
                'route_name' => 'admin-customers',
                'created_at' => $customer->created_at?->toIso8601String(),
                'timestamp' => $customer->created_at?->timestamp ?? 0,
            ];
        })->all();
    }
}
