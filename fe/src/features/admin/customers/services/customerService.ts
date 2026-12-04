import { apiClient } from '@/services/apiClient'
import type {
  Customer,
  CustomerFilterParams,
  CustomerFormData,
  CustomerStats,
  Province,
  Ward,
} from '../types'

export const customerService = {
  async getCustomers(params: CustomerFilterParams = {}): Promise<{
    data: Customer[]
    total: number
    current_page: number
    last_page: number
    per_page?: number
  }> {
    const response = await apiClient.get('/admin/customers', { params })
    const result = response.data?.data

    if (Array.isArray(result)) {
      return {
        data: result,
        total: result.length,
        current_page: 1,
        last_page: 1,
        per_page: result.length,
      }
    }

    return {
      data: result?.data || [],
      total: result?.total ?? (result?.data ? result.data.length : 0),
      current_page: result?.current_page || 1,
      last_page: result?.last_page || 1,
      per_page: result?.per_page || 10,
    }
  },

  async getStats(): Promise<CustomerStats> {
    const response = await apiClient.get('/admin/customers/stats')
    return response.data?.data || { total: 0, active: 0, vip: 0, total_debt: 0 }
  },

  async createCustomer(formData: CustomerFormData): Promise<Customer> {
    const response = await apiClient.post('/admin/customers', formData)
    return response.data?.data
  },

  async updateCustomer(id: number, formData: CustomerFormData): Promise<Customer> {
    const response = await apiClient.put(`/admin/customers/${id}`, formData)
    return response.data?.data
  },

  async toggleStatus(id: number): Promise<Customer> {
    const response = await apiClient.patch(`/admin/customers/${id}/toggle-status`)
    return response.data?.data
  },

  async deleteCustomer(id: number): Promise<void> {
    await apiClient.delete(`/admin/customers/${id}`)
  },

  async getProvinces(): Promise<Province[]> {
    const response = await apiClient.get('/admin/provinces')
    return response.data?.data || []
  },

  async getWards(provinceCode: number): Promise<Ward[]> {
    const response = await apiClient.get(`/admin/provinces/${provinceCode}/wards`)
    return response.data?.data || []
  },
}
