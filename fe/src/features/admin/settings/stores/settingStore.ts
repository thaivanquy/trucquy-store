import { defineStore } from 'pinia'
import { ref } from 'vue'
import { settingService } from '../services/settingService'
import type { SystemSettings } from '../types'

export const useSettingStore = defineStore('admin-setting', () => {
  const loyaltyAmountPerPoint = ref<number>(1000)
  const storeName = ref<string>('')
  const storeLogo = ref<string | null>(null)
  const isLoaded = ref<boolean>(false)
  const isLoading = ref<boolean>(false)

  function applySettings(data?: Partial<SystemSettings>) {
    if (!data) return
    if (data.loyalty_amount_per_point !== undefined) {
      loyaltyAmountPerPoint.value = Number(data.loyalty_amount_per_point) || 1000
    }
    if (data.store_name !== undefined) {
      storeName.value = data.store_name ?? ''
    }
    if (data.store_logo !== undefined) {
      storeLogo.value = data.store_logo || null
    }
  }

  async function fetchSettings(force = false): Promise<SystemSettings | undefined> {
    if (isLoaded.value && !force) {
      return {
        loyalty_amount_per_point: loyaltyAmountPerPoint.value,
        store_name: storeName.value,
        store_logo: storeLogo.value,
      }
    }

    isLoading.value = true
    try {
      const data = await settingService.getSettings()
      applySettings(data)
      isLoaded.value = true
      return data
    } finally {
      isLoading.value = false
    }
  }

  async function updateSettings(payload: SystemSettings): Promise<SystemSettings> {
    const data = await settingService.updateSettings(payload)
    applySettings(data)
    isLoaded.value = true
    return data
  }

  return {
    loyaltyAmountPerPoint,
    storeName,
    storeLogo,
    isLoaded,
    isLoading,
    fetchSettings,
    updateSettings,
  }
})
