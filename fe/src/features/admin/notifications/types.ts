export type AdminNotificationType = 'order' | 'low_stock' | 'customer'

export interface AdminNotificationItem {
  key: string
  type: AdminNotificationType
  title: string
  description: string
  route_name: string
  created_at: string | null
  is_read: boolean
}

export interface AdminNotificationResponse {
  items: AdminNotificationItem[]
  unread_count: number
  total_count: number
}
