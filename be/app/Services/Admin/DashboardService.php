<?php

namespace App\Services\Admin;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\Common\FormatHelper;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DashboardService
{
    public function getStats(string $period = 'today', ?string $startDate = null, ?string $endDate = null): array
    {
        if (!in_array($period, ['today', 'week', 'month'], true)) {
            $period = 'today';
        }

        [$start, $end, $prevStart, $prevEnd] = $this->resolveDateRanges($period, $startDate, $endDate);
        $isSingleDay = $start->isSameDay($end);

        return [
            'period' => $period,
            'range' => [
                'start' => $start->toIso8601String(),
                'end' => $end->toIso8601String(),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'is_single_day' => $isSingleDay,
            ],
            'summary' => $this->buildSummary($start, $end, $prevStart, $prevEnd),
            'revenue_chart' => $this->buildRevenueChart($isSingleDay, $start, $end),
            'category_sales' => $this->buildCategorySales($start, $end),
            'top_products' => $this->buildTopProducts($start, $end),
            'recent_orders' => $this->buildRecentOrders(),
            'low_stock_products' => $this->buildLowStockProducts(),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon}
     */
    protected function resolveDateRanges(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        if ($startDate && $endDate) {
            try {
                $start = Carbon::parse($startDate)->startOfDay();
                $end = Carbon::parse($endDate)->endOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $prevStart = $start->copy()->subDays($days)->startOfDay();

                return [$start, $end, $prevStart, $prevEnd];
            } catch (\Throwable) {
                // Fallback to period if date parsing fails
            }
        }

        $now = Carbon::now();

        return match ($period) {
            'week' => [
                $now->copy()->subDays(6)->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDays(13)->startOfDay(),
                $now->copy()->subDays(7)->endOfDay(),
            ],
            'month' => [
                $now->copy()->subDays(29)->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDays(59)->startOfDay(),
                $now->copy()->subDays(30)->endOfDay(),
            ],
            default => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
                $now->copy()->subDay()->startOfDay(),
                $now->copy()->subDay()->endOfDay(),
            ],
        };
    }

    protected function buildSummary(Carbon $start, Carbon $end, Carbon $prevStart, Carbon $prevEnd): array
    {
        $currStats = Order::whereBetween('created_at', [$start, $end])
            ->selectRaw('
                COALESCE(SUM(total_amount), 0) as revenue,
                COALESCE(SUM(total_amount - vat_amount), 0) as net_sales,
                COUNT(*) as orders_count,
                SUM(CASE WHEN order_type = ? THEN 1 ELSE 0 END) as pos_orders_count,
                SUM(CASE WHEN order_type = ? THEN 1 ELSE 0 END) as online_orders_count
            ', ['pos', 'online'])
            ->first();

        $prevStats = Order::whereBetween('created_at', [$prevStart, $prevEnd])
            ->selectRaw('
                COALESCE(SUM(total_amount), 0) as revenue,
                COUNT(*) as orders_count
            ')
            ->first();

        $revenue = (float) ($currStats->revenue ?? 0);
        $prevRevenue = (float) ($prevStats->revenue ?? 0);
        $ordersCount = (int) ($currStats->orders_count ?? 0);
        $prevOrdersCount = (int) ($prevStats->orders_count ?? 0);

        $totalCost = (float) OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(order_items.cost_price * order_items.quantity), 0) as total_cost')
            ->value('total_cost');

        $netSales = (float) ($currStats->net_sales ?? 0);
        $profit = $netSales - $totalCost;

        $activeProductsCount = Product::where('is_active', true)->count();
        $totalProductsCount = Product::count();

        $lowStockCount = Inventory::whereHas('product', fn ($q) => $q->where('is_active', true))
            ->whereColumn('quantity', '<=', 'min_stock')
            ->count();

        $outOfStockCount = Inventory::whereHas('product', fn ($q) => $q->where('is_active', true))
            ->where('quantity', '<=', 0)
            ->count();

        $customersInPeriod = Order::whereBetween('created_at', [$start, $end])
            ->whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->distinct('customer_phone')
            ->count('customer_phone');

        $totalCustomers = Order::whereNotNull('customer_phone')
            ->where('customer_phone', '!=', '')
            ->distinct('customer_phone')
            ->count('customer_phone');

        $revenueRounded = round($revenue);
        $prevRevenueRounded = round($prevRevenue);
        $profitRounded = round($profit);
        $avgOrderVal = $ordersCount > 0 ? round($revenue / $ordersCount) : 0;

        return [
            'revenue' => $revenueRounded,
            'revenue_formatted' => FormatHelper::formatPrice($revenueRounded),
            'previous_revenue' => $prevRevenueRounded,
            'previous_revenue_formatted' => FormatHelper::formatPrice($prevRevenueRounded),
            'revenue_growth' => $this->calcGrowth($revenue, $prevRevenue),
            'profit' => $profitRounded,
            'profit_formatted' => FormatHelper::formatPrice($profitRounded),
            'orders_count' => $ordersCount,
            'orders_count_formatted' => FormatHelper::formatNumber($ordersCount),
            'previous_orders_count' => $prevOrdersCount,
            'orders_growth' => $this->calcGrowth((float) $ordersCount, (float) $prevOrdersCount),
            'avg_order_value' => $avgOrderVal,
            'avg_order_value_formatted' => FormatHelper::formatPrice($avgOrderVal),
            'pos_orders_count' => (int) ($currStats->pos_orders_count ?? 0),
            'online_orders_count' => (int) ($currStats->online_orders_count ?? 0),
            'active_products_count' => $activeProductsCount,
            'active_products_count_formatted' => FormatHelper::formatNumber($activeProductsCount),
            'total_products_count' => $totalProductsCount,
            'total_products_count_formatted' => FormatHelper::formatNumber($totalProductsCount),
            'low_stock_count' => $lowStockCount,
            'low_stock_count_formatted' => FormatHelper::formatNumber($lowStockCount),
            'out_of_stock_count' => $outOfStockCount,
            'out_of_stock_count_formatted' => FormatHelper::formatNumber($outOfStockCount),
            'customers_in_period' => $customersInPeriod,
            'customers_in_period_formatted' => FormatHelper::formatNumber($customersInPeriod),
            'total_customers' => $totalCustomers,
            'total_customers_formatted' => FormatHelper::formatNumber($totalCustomers),
        ];
    }

    protected function buildRevenueChart(bool $isSingleDay, Carbon $start, Carbon $end): array
    {
        if ($isSingleDay) {
            $rows = Order::whereBetween('created_at', [$start, $end])
                ->selectRaw('HOUR(created_at) as bucket, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders_count')
                ->groupByRaw('HOUR(created_at)')
                ->get()
                ->keyBy('bucket');

            $series = [];
            for ($h = 0; $h < 24; $h++) {
                $row = $rows->get($h);
                $series[] = [
                    'label' => sprintf('%02d:00', $h),
                    'date' => $start->toDateString(),
                    'revenue' => round((float) ($row->revenue ?? 0)),
                    'orders_count' => (int) ($row->orders_count ?? 0),
                ];
            }

            return $series;
        }

        $rows = Order::whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as bucket, COALESCE(SUM(total_amount), 0) as revenue, COUNT(*) as orders_count')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('bucket');

        $series = [];
        $datePeriod = CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay());

        foreach ($datePeriod as $date) {
            $key = $date->toDateString();
            $row = $rows->get($key);
            $series[] = [
                'label' => $date->format('d-m'),
                'date' => $key,
                'revenue' => round((float) ($row->revenue ?? 0)),
                'orders_count' => (int) ($row->orders_count ?? 0),
            ];
        }

        return $series;
    }

    protected function buildCategorySales(Carbon $start, Carbon $end): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('
                categories.id as category_id,
                COALESCE(categories.name, ?) as name,
                COALESCE(SUM(order_items.total_price), 0) as amount,
                COALESCE(SUM(order_items.quantity), 0) as items_sold
            ', ['Chưa phân loại'])
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('amount')
            ->get();

        $totalAmount = (float) $rows->sum('amount');

        $palette = ['#0ea5e9', '#38bdf8', '#10b981', '#8b5cf6', '#f59e0b', '#ec4899'];
        $items = [];
        $otherAmount = 0.0;
        $otherItemsSold = 0.0;

        foreach ($rows as $index => $row) {
            if ($index < 5) {
                $amount = round((float) $row->amount);
                $items[] = [
                    'category_id' => $row->category_id ? (int) $row->category_id : null,
                    'name' => (string) $row->name,
                    'amount' => $amount,
                    'amount_formatted' => FormatHelper::formatPrice($amount),
                    'items_sold' => round((float) $row->items_sold, 2),
                    'percent' => $totalAmount > 0 ? round(($amount / $totalAmount) * 100, 1) : 0,
                    'color' => $palette[$index % count($palette)],
                ];
            } else {
                $otherAmount += (float) $row->amount;
                $otherItemsSold += (float) $row->items_sold;
            }
        }

        if ($otherAmount > 0) {
            $roundedOther = round($otherAmount);
            $items[] = [
                'category_id' => null,
                'name' => 'Danh mục khác',
                'amount' => $roundedOther,
                'amount_formatted' => FormatHelper::formatPrice($roundedOther),
                'items_sold' => round($otherItemsSold, 2),
                'percent' => $totalAmount > 0 ? round(($roundedOther / $totalAmount) * 100, 1) : 0,
                'color' => $palette[5],
            ];
        }

        return $items;
    }

    protected function buildTopProducts(Carbon $start, Carbon $end): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->whereNull('orders.deleted_at')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('
                order_items.product_id,
                MAX(order_items.product_code) as product_code,
                MAX(order_items.product_name) as product_name,
                MAX(products.image) as image,
                COALESCE(SUM(order_items.quantity), 0) as quantity_sold,
                COALESCE(SUM(order_items.total_price), 0) as revenue
            ')
            ->groupBy('order_items.product_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        return $rows->map(function ($row) {
            $qtySold = round((float) $row->quantity_sold, 2);
            $rev = round((float) $row->revenue);

            return [
                'product_id' => (int) $row->product_id,
                'code' => (string) ($row->product_code ?? ''),
                'name' => (string) ($row->product_name ?? ''),
                'image' => $row->image,
                'quantity_sold' => $qtySold,
                'quantity_sold_formatted' => FormatHelper::formatNumber($qtySold),
                'revenue' => $rev,
                'revenue_formatted' => FormatHelper::formatPrice($rev),
            ];
        })->values()->all();
    }

    protected function buildRecentOrders(): array
    {
        $orders = Order::query()
            ->with('items')
            ->latest('id')
            ->limit(8)
            ->get();

        return $orders->map(function (Order $order) {
            $itemsSummary = $order->items
                ->map(fn (OrderItem $item) => sprintf(
                    '%s x%s',
                    $item->product_name,
                    rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.')
                ))
                ->implode(', ');

            return [
                'id' => $order->id,
                'code' => $order->code,
                'order_type' => $order->order_type,
                'cashier_name' => $order->cashier_name,
                'customer_name' => $order->customer_name ?: 'Khách lẻ',
                'customer_phone' => $order->customer_phone ?: '',
                'total_items' => (int) $order->total_items,
                'total_items_formatted' => FormatHelper::formatNumber($order->total_items),
                'subtotal' => (float) $order->subtotal,
                'subtotal_formatted' => FormatHelper::formatPrice($order->subtotal),
                'discount_amount' => (float) $order->discount_amount,
                'discount_amount_formatted' => FormatHelper::formatPrice($order->discount_amount),
                'vat_amount' => (float) $order->vat_amount,
                'vat_amount_formatted' => FormatHelper::formatPrice($order->vat_amount),
                'total_amount' => (float) $order->total_amount,
                'total_amount_formatted' => FormatHelper::formatPrice($order->total_amount),
                'payment_method' => $order->payment_method,
                'note' => $order->note,
                'items_summary' => $itemsSummary,
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'unit_name' => $item->unit_name,
                    'quantity' => (float) $item->quantity,
                    'quantity_formatted' => FormatHelper::formatNumber($item->quantity),
                    'unit_price' => (float) $item->unit_price,
                    'unit_price_formatted' => FormatHelper::formatPrice($item->unit_price),
                    'discount_amount' => (float) $item->discount_amount,
                    'discount_amount_formatted' => FormatHelper::formatPrice($item->discount_amount),
                    'total_price' => (float) $item->total_price,
                    'total_price_formatted' => FormatHelper::formatPrice($item->total_price),
                ])->values()->all(),
                'created_at' => $order->created_at?->toIso8601String(),
                'created_at_formatted' => FormatHelper::formatDateTime($order->created_at),
            ];
        })->values()->all();
    }

    protected function buildLowStockProducts(): array
    {
        $inventories = Inventory::query()
            ->with(['product.baseUnit.unit'])
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->whereColumn('quantity', '<=', 'min_stock')
            ->orderBy('quantity', 'asc')
            ->limit(6)
            ->get();

        return $inventories->map(function (Inventory $inv) {
            $stock = (float) $inv->quantity;
            $minStock = (float) $inv->min_stock;
            $percent = $minStock > 0
                ? min(100, max(0, (int) round(($stock / $minStock) * 100)))
                : ($stock <= 0 ? 0 : 100);

            return [
                'id' => $inv->product_id,
                'code' => $inv->product?->code ?? '',
                'name' => $inv->product?->name ?? '',
                'stock' => $stock,
                'stock_formatted' => FormatHelper::formatNumber($stock),
                'min_stock' => $minStock,
                'min_stock_formatted' => FormatHelper::formatNumber($minStock),
                'unit' => $inv->product?->baseUnit?->unit?->name ?? 'đv',
                'percent' => $percent,
            ];
        })->values()->all();
    }

    protected function calcGrowth(float $current, float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
