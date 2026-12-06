import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { notificationService } from '../services/notificationService'
import type { AdminNotificationItem } from '../types'

export const useNotificationStore = defineStore('admin-notification', () => {
  const items = ref<AdminNotificationItem[]>([])
  const isLoading = ref<boolean>(false)
  const isLoaded = ref<boolean>(false)

  const unreadCount = computed<number>(() =>
    items.value.filter((item) => !item.is_read).length,
  )

  async function fetchNotifications(silent = false): Promise<void> {
    if (!silent) {
      isLoading.value = true
    }
    try {
      const data = await notificationService.getNotifications()
      items.value = Array.isArray(data.items) ? data.items : []
      isLoaded.value = true
    } finally {
      if (!silent) {
        isLoading.value = false
      }
    }
  }

  async function markAsRead(key: string): Promise<void> {
    const target = items.value.find((item) => item.key === key)
    if (target && !target.is_read) {
      target.is_read = true
      try {
        await notificationService.markAsRead(key)
      } catch {
        target.is_read = false
      }
    }
  }

  async function markAllAsRead(): Promise<void> {
    const unreadKeys = items.value.filter((item) => !item.is_read).map((item) => item.key)
    if (unreadKeys.length === 0) return

    const previousState = new Map(items.value.map((item) => [item.key, item.is_read]))
    items.value.forEach((item) => {
      item.is_read = true
    })

    try {
      await notificationService.markAllAsRead(unreadKeys)
    } catch {
      items.value.forEach((item) => {
        item.is_read = previousState.get(item.key) ?? item.is_read
      })
    }
  }

  return {
    items,
    isLoading,
    isLoaded,
    unreadCount,
    fetchNotifications,
    markAsRead,
    markAllAsRead,
  }
})
