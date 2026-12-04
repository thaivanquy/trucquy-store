export type DashboardPeriod = 'today' | 'week' | 'month'

export interface DashboardSummary {
  revenue: number
  previous_revenue: number
  revenue_growth: number
  profit: number
  orders_count: number
  previous_orders_count: number
  orders_growth: number
  avg_order_value: number
  pos_orders_count: number
  online_orders_count: number
  active_products_count: number
  total_products_count: number
  low_stock_count: number
  out_of_stock_count: number
  customers_in_period: number
  total_customers: number
}

export interface RevenueChartPoint {
  label: string
  date: string
  revenue: number
  orders_count: number
}

export interface CategorySalesStat {
  category_id: number | null
  name: string
  amount: number
  items_sold: number
  percent: number
  color: string
}

export interface TopProductStat {
  product_id: number
  code: string
  name: string
  image: string | null
  quantity_sold: number
  revenue: number
}

export interface DashboardOrderItem {
  id: number
  product_name: string
  unit_name: string | null
  quantity: number
  unit_price: number
  discount_amount: number
  total_price: number
}

export interface RecentOrder {
  id: number
  code: string
  order_type: 'pos' | 'online' | string
  cashier_name: string | null
  customer_name: string
  customer_phone: string
  total_items: number
  subtotal: number
  discount_amount: number
  vat_amount: number
  total_amount: number
  payment_method: 'cash' | 'qr' | 'transfer' | 'card' | string
  note: string | null
  items_summary: string
  items: DashboardOrderItem[]
  created_at: string
}

export interface LowStockProduct {
  id: number
  code: string
  name: string
  stock: number
  min_stock: number
  unit: string
  percent: number
}

export interface DashboardStatsParams {
  period?: DashboardPeriod
  start_date?: string
  end_date?: string
}

export interface DashboardStats {
  period: DashboardPeriod
  range: {
    start: string
    end: string
    start_date: string
    end_date: string
    is_single_day: boolean
  }
  summary: DashboardSummary
  revenue_chart: RevenueChartPoint[]
  category_sales: CategorySalesStat[]
  top_products: TopProductStat[]
  recent_orders: RecentOrder[]
  low_stock_products: LowStockProduct[]
}
