import { apiClient } from '@/services/apiClient'
import type {
  PosProduct,
  PosCategory,
  PosCustomer,
  CreatePosCustomerPayload,
  CreatePosOrderPayload,
} from '../types'

export const posService = {
  /**
   * Tải danh sách sản phẩm POS trực tiếp từ backend API /admin/pos/products
   * Search và Category filter được xử lý trực tiếp trên database backend
   */
  async fetchProducts(params?: { search?: string; category_id?: number | null }): Promise<PosProduct[]> {
    try {
      const queryParams: Record<string, any> = {}
      if (params?.search && params.search.trim()) {
        queryParams.search = params.search.trim()
      }
      if (params?.category_id !== undefined && params?.category_id !== null) {
        queryParams.category_id = params.category_id
      }

      const response = await apiClient.get('/admin/pos/products', {
        params: queryParams,
      })
      const data = response.data?.data ?? response.data
      return Array.isArray(data) ? data : []
    } catch (err) {
      console.error('Lỗi khi tải danh sách sản phẩm POS từ API:', err)
      return []
    }
  },

  /**
   * Tải danh mục POS trực tiếp từ backend API /admin/pos/categories
   */
  async fetchCategories(): Promise<PosCategory[]> {
    try {
      const response = await apiClient.get('/admin/pos/categories')
      const data = response.data?.data ?? response.data
      return Array.isArray(data) ? data : []
    } catch (err) {
      console.error('Lỗi khi tải danh mục POS từ API:', err)
      return []
    }
  },

  /**
   * Tải danh sách khách hàng POS trực tiếp từ backend API /admin/pos/customers
   */
  async fetchCustomers(search?: string): Promise<PosCustomer[]> {
    try {
      const queryParams: Record<string, any> = {}
      if (search && search.trim()) {
        queryParams.search = search.trim()
      }
      const response = await apiClient.get('/admin/pos/customers', {
        params: queryParams,
      })
      const data = response.data?.data ?? response.data
      return Array.isArray(data) ? data : []
    } catch (err) {
      console.error('Lỗi khi tải danh sách khách hàng POS từ API:', err)
      return []
    }
  },

  /**
   * Tạo nhanh khách hàng mới từ POS qua API POST /admin/pos/customers
   */
  async createCustomer(
    payload: CreatePosCustomerPayload
  ): Promise<{ success: boolean; message: string; data?: PosCustomer }> {
    try {
      const response = await apiClient.post('/admin/pos/customers', payload)
      return {
        success: true,
        message: response.data?.message || 'Tạo khách hàng mới thành công',
        data: response.data?.data,
      }
    } catch (err: any) {
      const apiErrors = err?.response?.data?.errors
      const firstError = apiErrors ? Object.values(apiErrors).flat()[0] : null
      const message =
        String(firstError || err?.response?.data?.message || 'Không thể tạo khách hàng mới.')
      return { success: false, message }
    }
  },

  /**
   * Lưu thông tin đơn hàng vào database qua API POST /admin/orders
   */
  async saveOrder(
    payload: CreatePosOrderPayload
  ): Promise<{ success: boolean; message: string; data?: { id: number; code: string } }> {
    try {
      const response = await apiClient.post('/admin/orders', payload)
      return {
        success: true,
        message: response.data?.message || 'Đã lưu đơn hàng thành công',
        data: response.data?.data,
      }
    } catch (err: any) {
      const message =
        err?.response?.data?.message || 'Không thể lưu đơn hàng lên máy chủ. Vui lòng thử lại!'
      console.error('Lỗi khi lưu đơn hàng:', err)
      return { success: false, message }
    }
  },
}
