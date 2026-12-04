import { apiClient } from '@/services/apiClient'
import type { DashboardStats, DashboardStatsParams } from '../types'

export const dashboardService = {
  async getStats(params: DashboardStatsParams = { period: 'today' }): Promise<DashboardStats> {
    const response = await apiClient.get('/admin/dashboard/stats', {
      params,
    })
    return response.data?.data ?? response.data
  },
}
