import { apiClient } from '@/services/apiClient'
import type { ApiResponse } from '@/features/admin/auth/types'
import type { PaginatedStaff, StaffFilterParams, StaffMember, StaffPayload } from '../types'

export const staffService = {
  async getAll(params: StaffFilterParams = {}): Promise<PaginatedStaff> {
    const response = await apiClient.get<ApiResponse<PaginatedStaff>>('/admin/staff', { params })
    return response.data.data
  },

  async create(payload: StaffPayload): Promise<StaffMember> {
    const response = await apiClient.post<ApiResponse<StaffMember>>('/admin/staff', payload)
    return response.data.data
  },

  async update(id: number, payload: StaffPayload): Promise<StaffMember> {
    const response = await apiClient.put<ApiResponse<StaffMember>>(`/admin/staff/${id}`, payload)
    return response.data.data
  },

  async toggleStatus(id: number): Promise<StaffMember> {
    const response = await apiClient.patch<ApiResponse<StaffMember>>(`/admin/staff/${id}/toggle-status`)
    return response.data.data
  },

  async remove(id: number): Promise<void> {
    await apiClient.delete(`/admin/staff/${id}`)
  },
}
