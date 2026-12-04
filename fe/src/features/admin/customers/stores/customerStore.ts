import { defineStore } from 'pinia'
import { ref } from 'vue'
import { customerService } from '../services/customerService'
import type {
  Customer,
  CustomerFilterParams,
  CustomerFormData,
  CustomerStats,
  Province,
  Ward,
} from '../types'

export const useCustomerStore = defineStore('customer', () => {
  const customers = ref<Customer[]>([])
  const stats = ref<CustomerStats>({ total: 0, active: 0, vip: 0, total_debt: 0 })
  const provinces = ref<Province[]>([])
  const wardsCache = ref<Record<number, Ward[]>>({})
  const isLoading = ref<boolean>(false)
  const isActionLoading = ref<boolean>(false)

  async function fetchCustomers(params?: CustomerFilterParams) {
    isLoading.value = true
    try {
      const response = await customerService.getCustomers(params)
      customers.value = response.data
      return response
    } finally {
      isLoading.value = false
    }
  }

  async function fetchStats() {
    const data = await customerService.getStats()
    stats.value = data
    return data
  }

  async function fetchProvinces() {
    if (provinces.value.length > 0) return provinces.value
    const data = await customerService.getProvinces()
    provinces.value = data
    return data
  }

  async function fetchWards(provinceCode: number) {
    if (wardsCache.value[provinceCode]) {
      return wardsCache.value[provinceCode]
    }
    const data = await customerService.getWards(provinceCode)
    wardsCache.value[provinceCode] = data
    return data
  }

  async function createCustomer(payload: CustomerFormData) {
    isActionLoading.value = true
    try {
      return await customerService.createCustomer(payload)
    } finally {
      isActionLoading.value = false
    }
  }

  async function updateCustomer(id: number, payload: CustomerFormData) {
    isActionLoading.value = true
    try {
      return await customerService.updateCustomer(id, payload)
    } finally {
      isActionLoading.value = false
    }
  }

  async function deleteCustomer(id: number) {
    isActionLoading.value = true
    try {
      return await customerService.deleteCustomer(id)
    } finally {
      isActionLoading.value = false
    }
  }

  async function toggleStatus(customer: Customer) {
    const result = await customerService.toggleStatus(customer.id)
    customer.is_active = result.is_active
    return result
  }

  return {
    customers,
    stats,
    provinces,
    wardsCache,
    isLoading,
    isActionLoading,
    fetchCustomers,
    fetchStats,
    fetchProvinces,
    fetchWards,
    createCustomer,
    updateCustomer,
    deleteCustomer,
    toggleStatus,
  }
})
