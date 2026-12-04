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
  cost_price: number
  unit_price: number
  discount_amount: number
  total_price: number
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
  subtotal: number
  discount_type: OrderDiscountType
  discount_value: number
  discount_amount: number
  vat_percent: number
  vat_amount: number
  total_amount: number
  payment_method: OrderPaymentMethod
  note: string | null
  items: OrderItem[]
  created_at?: string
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
