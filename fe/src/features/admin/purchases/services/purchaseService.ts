import { apiClient } from '@/services/apiClient'
import type {
  Purchase,
  PurchaseCategory,
  PurchaseFilterParams,
  PurchaseProduct,
  PurchaseStats,
  PurchaseSupplier,
  StorePurchasePayload,
} from '../types'

export const purchaseService = {
  async getPurchases(params: PurchaseFilterParams = {}): Promise<{
    data: Purchase[]
    total: number
    current_page: number
    last_page: number
    per_page: number
  }> {
    const response = await apiClient.get('/admin/purchases', { params })
    const result = response.data?.data

    if (Array.isArray(result)) {
      return {
        data: result,
        total: result.length,
        current_page: 1,
        last_page: 1,
        per_page: result.length,
      }
    }

    return {
      data: result?.data || [],
      total: result?.total ?? (result?.data ? result.data.length : 0),
      current_page: result?.current_page || 1,
      last_page: result?.last_page || 1,
      per_page: result?.per_page || 15,
    }
  },

  async getStats(params?: { start_date?: string; end_date?: string }): Promise<PurchaseStats> {
    const response = await apiClient.get('/admin/purchases/stats', { params })
    return response.data?.data
  },

  async getPurchase(id: number): Promise<Purchase> {
    const response = await apiClient.get(`/admin/purchases/${id}`)
    return response.data?.data
  },

  async createPurchase(payload: StorePurchasePayload): Promise<Purchase> {
    const response = await apiClient.post('/admin/purchases', payload)
    return response.data?.data
  },

  async completePurchase(id: number): Promise<Purchase> {
    const response = await apiClient.post(`/admin/purchases/${id}/complete`)
    return response.data?.data
  },

  async cancelPurchase(id: number): Promise<Purchase> {
    const response = await apiClient.post(`/admin/purchases/${id}/cancel`)
    return response.data?.data
  },

  async payPurchase(
    id: number,
    payload: {
      amount: number
      payment_method?: 'cash' | 'transfer' | 'card'
      payment_date?: string
      note?: string
    }
  ): Promise<Purchase> {
    const response = await apiClient.post(`/admin/purchases/${id}/pay`, payload)
    return response.data?.data
  },

  async getProducts(params?: {
    search?: string
    category_id?: number | null
    only_active?: boolean
    limit?: number
  }): Promise<PurchaseProduct[]> {
    const response = await apiClient.get('/admin/purchases/products', {
      params: {
        ...params,
        category_id: params?.category_id ?? undefined,
      },
    })
    return response.data?.data || []
  },

  async getCategories(): Promise<PurchaseCategory[]> {
    const response = await apiClient.get('/admin/purchases/categories')
    return response.data?.data || []
  },

  async getSuppliers(search?: string): Promise<PurchaseSupplier[]> {
    const response = await apiClient.get('/admin/purchases/suppliers', {
      params: search ? { search } : undefined,
    })
    return response.data?.data || []
  },
}
