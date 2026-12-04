import { apiClient } from '@/services/apiClient'
import type {
  CreateCustomerDebtPayload,
  CustomerDebt,
  CustomerDebtFilterParams,
  CustomerDebtStats,
  PayCustomerDebtPayload,
} from '../types'

export const customerDebtService = {
  async getDebts(params: CustomerDebtFilterParams = {}): Promise<{
    data: CustomerDebt[]
    total: number
    current_page: number
    last_page: number
    per_page: number
  }> {
    const response = await apiClient.get('/admin/customer-debts', { params })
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
      per_page: result?.per_page || 20,
    }
  },

  async getStats(customerId?: number): Promise<CustomerDebtStats> {
    const response = await apiClient.get('/admin/customer-debts/stats', {
      params: customerId ? { customer_id: customerId } : {},
    })
    return (
      response.data?.data || {
        total_debts: 0,
        unpaid_count: 0,
        partial_count: 0,
        paid_count: 0,
        total_amount: 0,
        total_paid: 0,
        total_remaining: 0,
      }
    )
  },

  async getDebt(id: number): Promise<CustomerDebt> {
    const response = await apiClient.get(`/admin/customer-debts/${id}`)
    return response.data?.data
  },

  async createDebt(payload: CreateCustomerDebtPayload): Promise<CustomerDebt> {
    const response = await apiClient.post('/admin/customer-debts', payload)
    return response.data?.data
  },

  async payDebt(id: number, payload: PayCustomerDebtPayload): Promise<CustomerDebt> {
    const response = await apiClient.post(`/admin/customer-debts/${id}/pay`, payload)
    return response.data?.data
  },

  async cancelDebt(id: number): Promise<CustomerDebt> {
    const response = await apiClient.post(`/admin/customer-debts/${id}/cancel`)
    return response.data?.data
  },
}
