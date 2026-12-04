import { defineStore } from 'pinia'
import { ref } from 'vue'
import { dashboardService } from '../services/dashboardService'
import type { DashboardPeriod, DashboardStats, DashboardStatsParams } from '../types'

export const useDashboardStore = defineStore('dashboard', () => {
  const stats = ref<DashboardStats | null>(null)
  const period = ref<DashboardPeriod>('today')
  const startDate = ref<string>('')
  const endDate = ref<string>('')
  const isLoading = ref<boolean>(false)
  const error = ref<string | null>(null)

  async function fetchStats(params?: DashboardStatsParams) {
    if (params?.period) {
      period.value = params.period
    }
    if (params?.start_date !== undefined) {
      startDate.value = params.start_date
    }
    if (params?.end_date !== undefined) {
      endDate.value = params.end_date
    }

    isLoading.value = true
    error.value = null
    try {
      const query: DashboardStatsParams = { period: period.value }
      if (startDate.value && endDate.value) {
        query.start_date = startDate.value
        query.end_date = endDate.value
      }
      const data = await dashboardService.getStats(query)
      stats.value = data
      return data
    } catch (err: any) {
      error.value = err?.response?.data?.message || 'Không thể tải dữ liệu thống kê dashboard'
      throw err
    } finally {
      isLoading.value = false
    }
  }

  return {
    stats,
    period,
    startDate,
    endDate,
    isLoading,
    error,
    fetchStats,
  }
})
