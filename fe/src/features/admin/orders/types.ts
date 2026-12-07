export type OrderType = 'pos' | 'online'
export type OrderDiscountType = 'amount' | 'percent'
export type OrderPaymentMethod = 'cash' | 'transfer' | 'card' | 'qr' | 'debt'

export interface OrderItem {
  id: number
  order_id: number
  product_id: number
  unit_id: number | null
  product_code: string | null
  product_name: string
  unit_name: string | null
  conversion_rate: number
  quantity: number
  quantity_formatted?: string
  cost_price: number
  unit_price: number
  unit_price_formatted?: string
  discount_amount: number
  discount_amount_formatted?: string
  total_price: number
  total_price_formatted?: string
  created_at?: string
  updated_at?: string
}

export interface Order {
  id: number
  code: string
  order_type: OrderType
  cashier_id: number | null
  cashier_name: string | null
  customer_id: number | null
  customer_name: string | null
  customer_phone: string | null
  total_items: number
  total_items_formatted?: string
  subtotal: number
  subtotal_formatted?: string
  discount_type: OrderDiscountType
  discount_value: number
  discount_amount: number
  discount_amount_formatted?: string
  vat_percent: number
  vat_amount: number
  vat_amount_formatted?: string
  total_amount: number
  total_amount_formatted?: string
  payment_method: OrderPaymentMethod
  note: string | null
  items: OrderItem[]
  created_at?: string
  created_at_formatted?: string
  updated_at?: string
  deleted_at?: string | null
}

export interface OrderFilterParams {
  search?: string
  order_type?: OrderType | ''
  payment_method?: OrderPaymentMethod | ''
  start_date?: string
  end_date?: string
  page?: number
  per_page?: number
}
