import { apiClient } from '@/services/apiClient'
import type { ApiResponse, AuthUser, LoginFormData, LoginResponse } from '../types'

export const authService = {
  async login(payload: LoginFormData): Promise<LoginResponse> {
    const response = await apiClient.post<ApiResponse<LoginResponse>>('/admin/auth/login', payload)
    return response.data.data
  },
  async me(): Promise<AuthUser> {
    const response = await apiClient.get<ApiResponse<{ user: AuthUser }>>('/admin/auth/me')
    return response.data.data.user
  },
  async changePassword(payload: {
    current_password: string
    password: string
    password_confirmation: string
  }): Promise<void> {
    await apiClient.post('/admin/auth/change-password', payload)
  },
  async logout(): Promise<void> {
    await apiClient.post('/admin/auth/logout')
  },
}
