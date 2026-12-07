export type DashboardPeriod = 'today' | 'week' | 'month'

export interface DashboardSummary {
  revenue: number
  revenue_formatted?: string
  previous_revenue: number
  previous_revenue_formatted?: string
  revenue_growth: number
  profit: number
  profit_formatted?: string
  orders_count: number
  orders_count_formatted?: string
  previous_orders_count: number
  orders_growth: number
  avg_order_value: number
  avg_order_value_formatted?: string
  pos_orders_count: number
  online_orders_count: number
  active_products_count: number
  active_products_count_formatted?: string
  total_products_count: number
  total_products_count_formatted?: string
  low_stock_count: number
  low_stock_count_formatted?: string
  out_of_stock_count: number
  out_of_stock_count_formatted?: string
  customers_in_period: number
  customers_in_period_formatted?: string
  total_customers: number
  total_customers_formatted?: string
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
  amount_formatted?: string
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
  quantity_sold_formatted?: string
  revenue: number
  revenue_formatted?: string
}

export interface DashboardOrderItem {
  id: number
  product_name: string
  unit_name: string | null
  quantity: number
  quantity_formatted?: string
  unit_price: number
  unit_price_formatted?: string
  discount_amount: number
  discount_amount_formatted?: string
  total_price: number
  total_price_formatted?: string
}

export interface RecentOrder {
  id: number
  code: string
  order_type: 'pos' | 'online' | string
  cashier_name: string | null
  customer_name: string
  customer_phone: string
  total_items: number
  total_items_formatted?: string
  subtotal: number
  subtotal_formatted?: string
  discount_amount: number
  discount_amount_formatted?: string
  vat_amount: number
  vat_amount_formatted?: string
  total_amount: number
  total_amount_formatted?: string
  payment_method: 'cash' | 'qr' | 'transfer' | 'card' | string
  note: string | null
  items_summary: string
  items: DashboardOrderItem[]
  created_at: string
  created_at_formatted?: string
}

export interface LowStockProduct {
  id: number
  code: string
  name: string
  stock: number
  stock_formatted?: string
  min_stock: number
  min_stock_formatted?: string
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
