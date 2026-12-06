import { apiClient } from '@/services/apiClient'
import type { SystemSettings } from '../types'

export const settingService = {
  async getSettings(): Promise<SystemSettings> {
    const response = await apiClient.get('/admin/settings')
    return response.data?.data
  },

  async updateSettings(payload: SystemSettings): Promise<SystemSettings> {
    const response = await apiClient.put('/admin/settings', payload)
    return response.data?.data
  },
}
