import { apiClient } from '@/services/apiClient'
import type { Order, OrderFilterParams } from '../types'

export const orderService = {
  async getOrders(params: OrderFilterParams = {}): Promise<{
    data: Order[]
    total: number
    current_page: number
    last_page: number
    per_page?: number
  }> {
    const response = await apiClient.get('/admin/orders', { params })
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
      per_page: result?.per_page || 10,
    }
  },

  async getOrder(id: number): Promise<Order> {
    const response = await apiClient.get(`/admin/orders/${id}`)
    return response.data?.data
  },
}
