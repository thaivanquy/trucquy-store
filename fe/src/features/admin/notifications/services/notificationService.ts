import { apiClient } from '@/services/apiClient'
import type { AdminNotificationResponse } from '../types'

export const notificationService = {
  async getNotifications(limit = 15): Promise<AdminNotificationResponse> {
    const response = await apiClient.get('/admin/notifications', {
      params: { limit },
    })
    return response.data?.data ?? { items: [], unread_count: 0, total_count: 0 }
  },

  async markAsRead(key: string): Promise<void> {
    await apiClient.post('/admin/notifications/read', { key })
  },

  async markAllAsRead(keys: string[] = []): Promise<void> {
    await apiClient.post('/admin/notifications/read-all', { keys })
  },
}
