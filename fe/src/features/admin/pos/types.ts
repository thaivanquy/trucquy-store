export interface PosProductUnit {
  id?: number
  unit_id: number | null
  unit_name?: string
  conversion_rate: number
  cost_price?: number
  cost_price_formatted?: string
  selling_price: number
  selling_price_formatted?: string
  barcode?: string | null
}

export interface PosProduct {
  id: number
  code: string
  barcode?: string | null
  name: string
  category_id?: number | null
  category_name?: string
  unit_id?: number | null
  unit_name?: string
  cost_price: number
  cost_price_formatted?: string
  selling_price: number
  selling_price_formatted?: string
  stock_quantity: number
  stock_quantity_formatted?: string
  image?: string | null
  description?: string | null
  is_active?: boolean
  product_units?: PosProductUnit[]
}

export interface PosCartItem {
  id: string // unique id in cart
  product_id: number
  code: string
  barcode?: string | null
  name: string
  image?: string | null
  unit_id?: number | null
  unit_name: string
  conversion_rate: number
  original_price: number
  price: number
  quantity: number
  discount: number // VNĐ
  discount_percent: number // %
  note?: string
  stock_quantity: number
  available_units: Array<{
    unit_id: number | null
    unit_name: string
    conversion_rate: number
    selling_price: number
    barcode?: string | null
  }>
}

export interface PosCustomer {
  id: number
  code?: string
  name: string
  phone: string
  email?: string
  address?: string
  customer_group?: string
  points?: number
  debt?: number
}

export interface CreatePosCustomerPayload {
  name: string
  phone: string
  address?: string
  email?: string
}

export type PaymentMethod = 'cash' | 'transfer' | 'card' | 'qr' | 'debt'

export interface PosOrder {
  code: string
  customer: PosCustomer | null
  items: PosCartItem[]
  discount_type: 'amount' | 'percent'
  discount_value: number
  vat_percent: number
  note: string
  created_at: Date
}

export interface CreatePosOrderPayload {
  order_code?: string
  order_type?: 'pos' | 'online'
  customer_id?: number | null
  customer_name?: string
  customer_phone?: string
  discount_type: 'amount' | 'percent'
  discount_value: number
  vat_percent: number
  payment_method: PaymentMethod
  purchase_date?: string
  note?: string
  items: Array<{
    product_id: number
    unit_id?: number | null
    unit_name: string
    conversion_rate: number
    quantity: number
    price: number
    discount: number
  }>
}

export interface PosReceipt {
  order_code: string
  created_at: string
  cashier_name: string
  customer_name: string
  customer_phone?: string
  items: Array<{
    name: string
    unit_name: string
    quantity: number
    price: number
    discount: number
    total: number
  }>
  total_items: number
  subtotal: number
  discount_amount: number
  vat_amount: number
  final_total: number
  payment_method: PaymentMethod
  payment_method_label: string
  customer_paid: number
  change_amount: number
  note?: string
  store_info: {
    name: string
    address: string
    phone: string
    hotline: string
  }
}

export interface PosCategory {
  id: number
  name: string
  code?: string
  image?: string | null
  icon?: string
  count?: number
  products_count?: number
}
