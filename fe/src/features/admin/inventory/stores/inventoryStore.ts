import { defineStore } from 'pinia'
import { ref } from 'vue'
import { inventoryService } from '../services/inventoryService'
import type {
  InventoryFilterParams,
  InventoryRecord,
  InventoryStats,
  UpdateInventoryThresholdsPayload,
} from '../types'

export const useInventoryStore = defineStore('admin-inventory', () => {
  const inventories = ref<InventoryRecord[]>([])
  const stats = ref<InventoryStats>({
    total_skus: 0,
    total_quantity: 0,
    total_stock_value: 0,
    low_stock_count: 0,
    out_of_stock_count: 0,
    over_stock_count: 0,
  })
  const isLoading = ref(false)
  const isSaving = ref(false)

  async function fetchInventories(params: InventoryFilterParams = {}) {
    isLoading.value = true
    try {
      const res = await inventoryService.getInventories(params)
      inventories.value = res.data
      return res
    } finally {
      isLoading.value = false
    }
  }

  async function fetchStats() {
    const res = await inventoryService.getStats()
    if (res) {
      stats.value = res
    }
    return res
  }

  async function updateThresholds(id: number, payload: UpdateInventoryThresholdsPayload) {
    isSaving.value = true
    try {
      const updated = await inventoryService.updateThresholds(id, payload)
      const index = inventories.value.findIndex((item) => item.id === id)
      if (index !== -1) {
        inventories.value[index] = updated
      }
      await fetchStats()
      return updated
    } finally {
      isSaving.value = false
    }
  }

  return {
    inventories,
    stats,
    isLoading,
    isSaving,
    fetchInventories,
    fetchStats,
    updateThresholds,
  }
})
