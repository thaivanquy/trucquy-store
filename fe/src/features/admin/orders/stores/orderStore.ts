import { defineStore } from 'pinia'
import { ref } from 'vue'
import { orderService } from '../services/orderService'
import type { Order, OrderFilterParams } from '../types'

export const useOrderStore = defineStore('order', () => {
  const orders = ref<Order[]>([])
  const selectedOrder = ref<Order | null>(null)
  const isLoading = ref<boolean>(false)
  const isDetailLoading = ref<boolean>(false)

  async function fetchOrders(params?: OrderFilterParams) {
    isLoading.value = true
    try {
      const response = await orderService.getOrders(params)
      orders.value = response.data
      return response
    } finally {
      isLoading.value = false
    }
  }

  async function fetchOrderDetail(id: number) {
    isDetailLoading.value = true
    try {
      const data = await orderService.getOrder(id)
      selectedOrder.value = data
      return data
    } finally {
      isDetailLoading.value = false
    }
  }

  return {
    orders,
    selectedOrder,
    isLoading,
    isDetailLoading,
    fetchOrders,
    fetchOrderDetail,
  }
})
