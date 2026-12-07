export type StockStatusFilter = '' | 'in_stock' | 'low_stock' | 'out_of_stock' | 'over_stock'

export interface InventoryUnitInfo {
  id: number
  unit_id: number
  barcode?: string | null
  conversion_rate: number
  is_base_unit: boolean
  cost_price: number
  selling_price: number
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
  min_stock: number
  max_stock?: number | null
  cost_price: number
  created_at?: string
  updated_at?: string
  product?: InventoryProductInfo | null
}

export interface InventoryStats {
  total_skus: number
  total_quantity: number
  total_stock_value: number
  low_stock_count: number
  out_of_stock_count: number
  over_stock_count: number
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
  quantity: number
  unit_name?: string | null
  conversion_rate: number
  unit_price: number
  base_unit_cost: number
}

export interface InventoryLastSale {
  order_id: number
  order_code: string
  sold_at?: string | null
  quantity: number
  unit_name?: string | null
  conversion_rate: number
  unit_price: number
}

export interface InventoryDetailResponse {
  inventory: InventoryRecord
  last_purchase: InventoryLastPurchase | null
  sales_summary: {
    last_sale: InventoryLastSale | null
    sold_7_days: number
    sold_30_days: number
  }
}
