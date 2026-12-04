import { apiClient } from '@/services/apiClient'
import type { PosProduct, PosCategory, PosCustomer, CreatePosOrderPayload } from '../types'

// Fallback customers list for quick selection
export const MOCK_CUSTOMERS: PosCustomer[] = [
  { id: 1, name: 'Nguyễn Văn An', phone: '0901234567', email: 'an.nguyen@gmail.com', points: 150, debt: 0, address: '123 Cầu Giấy, Hà Nội' },
  { id: 2, name: 'Trần Thị Mai', phone: '0988776655', email: 'mai.tran@yahoo.com', points: 340, debt: 0, address: 'Chung cư Hateco Apollo, Nam Từ Liêm' },
  { id: 3, name: 'Lê Hoàng Nam', phone: '0912334455', email: 'nam.le@gmail.com', points: 80, debt: 50000, address: '88 Trúc Quy, Gia Lâm' },
  { id: 4, name: 'Phạm Thu Hương', phone: '0977889900', email: 'huong.pham@outlook.com', points: 520, debt: 0, address: 'Phố Nối, Hưng Yên' },
]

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
