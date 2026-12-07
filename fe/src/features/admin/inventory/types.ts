export type StockStatusFilter = '' | 'in_stock' | 'low_stock' | 'out_of_stock' | 'over_stock'

export interface InventoryUnitInfo {
  id: number
  unit_id: number
  barcode?: string | null
  conversion_rate: number
  conversion_rate_formatted?: string
  is_base_unit: boolean
  cost_price: number
  cost_price_formatted?: string
  selling_price: number
  selling_price_formatted?: string
  converted_stock_text?: string
  unit?: {
    id: number
    name: string
    code: string
  } | null
}

export interface InventorySupplierInfo {
  id: number
  product_id: number
  supplier_id: number
  supplier_product_code?: string | null
  purchase_price: number
  purchase_price_formatted?: string
  is_default: boolean
  supplier?: {
    id: number
    code: string
    name: string
    phone?: string | null
    contact_person?: string | null
    contact_phone?: string | null
    email?: string | null
  } | null
}

export interface InventoryProductInfo {
  id: number
  category_id?: number | null
  code: string
  name: string
  image?: string | null
  is_active: boolean
  category?: {
    id: number
    name: string
    code: string
  } | null
  base_unit?: InventoryUnitInfo | null
  product_units?: InventoryUnitInfo[]
  product_suppliers?: InventorySupplierInfo[]
}

export interface InventoryRecord {
  id: number
  product_id: number
  warehouse_id?: number | null
  quantity: number
  quantity_formatted?: string
  min_stock: number
  min_stock_formatted?: string
  max_stock?: number | null
  max_stock_formatted?: string
  cost_price: number
  cost_price_formatted?: string
  selling_price?: number
  selling_price_formatted?: string
  stock_value?: number
  stock_value_formatted?: string
  secondary_unit_hint?: string | null
  created_at?: string
  updated_at?: string
  product?: InventoryProductInfo | null
}

export interface InventoryStats {
  total_skus: number
  total_skus_formatted?: string
  total_quantity: number
  total_quantity_formatted?: string
  total_stock_value: number
  total_stock_value_formatted?: string
  low_stock_count: number
  low_stock_count_formatted?: string
  out_of_stock_count: number
  out_of_stock_count_formatted?: string
  over_stock_count: number
  over_stock_count_formatted?: string
}

export interface InventoryFilterParams {
  product_id?: number
  search?: string
  category_id?: number | null
  stock_status?: StockStatusFilter
  is_active?: boolean | ''
  sort_by?: string
  sort_direction?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

export interface UpdateInventoryThresholdsPayload {
  min_stock: number
  max_stock: number | null
}

export interface InventoryLastPurchase {
  purchase_id: number
  purchase_code: string
  supplier_name?: string | null
  purchased_at?: string | null
  purchased_at_formatted?: string
  quantity: number
  quantity_formatted?: string
  unit_name?: string | null
  conversion_rate: number
  unit_price: number
  unit_price_formatted?: string
  base_unit_cost: number
  base_unit_cost_formatted?: string
}

export interface InventoryLastSale {
  order_id: number
  order_code: string
  sold_at?: string | null
  sold_at_formatted?: string
  quantity: number
  quantity_formatted?: string
  unit_name?: string | null
  conversion_rate: number
  unit_price: number
  unit_price_formatted?: string
}

export interface InventoryDetailResponse {
  inventory: InventoryRecord
  last_purchase: InventoryLastPurchase | null
  sales_summary: {
    last_sale: InventoryLastSale | null
    sold_7_days: number
    sold_7_days_formatted?: string
    sold_30_days: number
    sold_30_days_formatted?: string
  }
}
