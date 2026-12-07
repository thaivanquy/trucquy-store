export type PurchaseStatus = 'draft' | 'completed' | 'cancelled'
export type PurchasePaymentMethod = 'cash' | 'transfer' | 'card' | 'debt'
export type PurchaseDiscountType = 'amount' | 'percent'

export interface PurchaseProductUnit {
  id?: number
  unit_id: number | null
  unit_name: string
  conversion_rate: number
  cost_price: number
  cost_price_formatted?: string
  selling_price: number
  selling_price_formatted?: string
  barcode?: string | null
  is_base_unit?: boolean
  is_direct_sale?: boolean
}

export interface PurchaseProduct {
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
  is_active?: boolean
  product_units?: PurchaseProductUnit[]
}

export interface PurchaseCategory {
  id: number
  name: string
  code?: string
  image?: string | null
  products_count?: number
}

export interface PurchaseSupplier {
  id: number
  code: string
  name: string
  phone?: string | null
  address?: string | null
  contact_person?: string | null
}

export interface PurchaseCartItem {
  key: string
  product_id: number
  code: string
  barcode?: string | null
  name: string
  image?: string | null
  unit_id: number | null
  unit_name: string
  conversion_rate: number
  quantity: number
  unit_price: number
  discount_amount: number
  stock_quantity: number
  note?: string
  available_units: PurchaseProductUnit[]
}

export interface PurchaseItem {
  id: number
  purchase_id: number
  product_id: number
  unit_id: number | null
  product_code?: string | null
  product_name: string
  unit_name?: string | null
  conversion_rate: number
  quantity: number
  quantity_formatted?: string
  base_quantity: number
  unit_price: number
  unit_price_formatted?: string
  discount_amount: number
  discount_amount_formatted?: string
  total_price: number
  total_price_formatted?: string
  note?: string | null
  created_at?: string
}

export interface PurchaseDebtPayment {
  id: number
  supplier_id: number
  purchase_id: number | null
  staff_id?: number | null
  staff_name?: string | null
  amount: number
  amount_formatted?: string
  payment_method: 'cash' | 'transfer' | 'card'
  payment_date: string
  payment_date_formatted?: string
  note?: string | null
  created_at?: string
}

export interface Purchase {
  id: number
  code: string
  supplier_id: number | null
  supplier_name?: string | null
  supplier_phone?: string | null
  staff_id?: number | null
  staff_name?: string | null
  status: PurchaseStatus
  total_items: number
  total_items_formatted?: string
  subtotal: number
  subtotal_formatted?: string
  discount_type: PurchaseDiscountType
  discount_value: number
  discount_amount: number
  discount_amount_formatted?: string
  other_fee: number
  other_fee_formatted?: string
  total_amount: number
  total_amount_formatted?: string
  paid_amount: number
  paid_amount_formatted?: string
  debt_amount: number
  debt_amount_formatted?: string
  payment_method: PurchasePaymentMethod
  purchased_at?: string | null
  purchased_at_formatted?: string
  created_at_formatted?: string
  note?: string | null
  items?: PurchaseItem[]
  payments?: PurchaseDebtPayment[]
  supplier?: PurchaseSupplier | null
  created_at: string
  updated_at?: string
}

export interface StorePurchasePayload {
  code?: string | null
  supplier_id?: number | null
  status?: 'draft' | 'completed'
  discount_type?: PurchaseDiscountType
  discount_value?: number
  other_fee?: number
  paid_amount?: number
  payment_method?: PurchasePaymentMethod
  purchased_at?: string | null
  update_cost_price?: boolean
  note?: string | null
  items: Array<{
    product_id: number
    unit_id: number | null
    unit_name?: string
    conversion_rate: number
    quantity: number
    unit_price: number
    discount_amount?: number
    note?: string
  }>
}

export interface PurchaseFilterParams {
  search?: string
  supplier_id?: number
  status?: PurchaseStatus | ''
  payment_method?: PurchasePaymentMethod | ''
  start_date?: string
  end_date?: string
  page?: number
  per_page?: number
}

export interface PurchaseStats {
  total_count: number
  completed_count: number
  draft_count: number
  total_amount: number
  total_debt: number
}
