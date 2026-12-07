export type DebtStatus = 'unpaid' | 'partial' | 'paid' | 'cancelled'
export type DebtPaymentMethod = 'cash' | 'transfer' | 'card' | 'qr'

export interface CustomerDebtItem {
  id?: number
  customer_debt_id?: number
  product_id?: number | null
  unit_id?: number | null
  product_code?: string | null
  product_name: string
  unit_name?: string | null
  quantity: number
  unit_price: number
  total_price: number
  total_price_formatted?: string
}

export interface CustomerDebtPayment {
  id: number
  customer_debt_id: number
  customer_id: number
  amount: number
  payment_date: string
  payment_method: DebtPaymentMethod
  note?: string | null
  created_at?: string
}

export interface CustomerDebtCustomer {
  id: number
  code: string
  name: string
  phone?: string | null
  debt: number
}

export interface CustomerDebt {
  id: number
  code: string
  customer_id: number
  order_id?: number | null
  purchase_date: string
  total_amount: number
  total_amount_formatted?: string
  paid_amount: number
  paid_amount_formatted?: string
  remaining_amount: number
  remaining_amount_formatted?: string
  status: DebtStatus
  note?: string | null
  customer?: CustomerDebtCustomer
  items?: CustomerDebtItem[]
  payments?: CustomerDebtPayment[]
  created_at?: string
  updated_at?: string
}

export interface CustomerDebtStats {
  total_debts: number
  unpaid_count: number
  partial_count: number
  paid_count: number
  total_amount: number
  total_paid: number
  total_remaining: number
}

export interface CustomerDebtFilterParams {
  customer_id?: number
  status?: DebtStatus | ''
  search?: string
  date_from?: string
  date_to?: string
  page?: number
  per_page?: number
  all?: boolean
}

export interface CreateCustomerDebtPayload {
  customer_id: number
  purchase_date: string
  paid_amount?: number
  payment_method?: DebtPaymentMethod
  note?: string
  items: Array<{
    product_id?: number | null
    unit_id?: number | null
    product_code?: string | null
    product_name: string
    unit_name?: string | null
    quantity: number
    unit_price: number
  }>
}

export interface PayCustomerDebtPayload {
  amount: number
  payment_date?: string
  payment_method?: DebtPaymentMethod
  note?: string
}
