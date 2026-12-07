import { apiClient } from '@/services/apiClient'
import type {
  InventoryDetailResponse,
  InventoryFilterParams,
  InventoryRecord,
  InventoryStats,
  UpdateInventoryThresholdsPayload,
} from '../types'

export const inventoryService = {
  async getInventories(params: InventoryFilterParams = {}): Promise<{
    data: InventoryRecord[]
    total: number
    current_page: number
    last_page: number
    per_page: number
  }> {
    const response = await apiClient.get('/admin/inventories', { params })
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
      per_page: result?.per_page || 20,
    }
  },

  async getStats(): Promise<InventoryStats> {
    const response = await apiClient.get('/admin/inventories/stats')
    return response.data?.data
  },

  async getInventoryDetail(id: number): Promise<InventoryDetailResponse> {
    const response = await apiClient.get(`/admin/inventories/${id}`)
    return response.data?.data
  },

  async updateThresholds(
    id: number,
    payload: UpdateInventoryThresholdsPayload
  ): Promise<InventoryRecord> {
    const response = await apiClient.patch(`/admin/inventories/${id}`, payload)
    return response.data?.data
  },
}
