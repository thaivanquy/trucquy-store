import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService } from '../services/authService'
import type { AuthUser, LoginFormData } from '../types'

import { clearAuthStorage, getStoredToken, getStoredUser } from '@/utils/authToken'

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(getStoredToken())
  const user = ref<AuthUser | null>(getStoredUser<AuthUser>())
  const isLoading = ref<boolean>(false)
  const errorMessage = ref<string | null>(null)
  const hasSyncedMe = ref<boolean>(false)

  const isAdmin = computed(() => (user.value?.role ?? 'admin') === 'admin')
  const isStaff = computed(() => user.value?.role === 'staff')

  function persistUser(nextUser: AuthUser, remember?: boolean) {
    user.value = nextUser
    const useLocal = remember ?? Boolean(localStorage.getItem('token'))
    if (useLocal) {
      localStorage.setItem('user', JSON.stringify(nextUser))
    } else {
      sessionStorage.setItem('user', JSON.stringify(nextUser))
    }
  }

  async function login(credentials: LoginFormData) {
    isLoading.value = true
    errorMessage.value = null
    try {
      const data = await authService.login(credentials)
      token.value = data.token
      hasSyncedMe.value = true
      if (credentials.remember) {
        localStorage.setItem('token', data.token)
      } else {
        sessionStorage.setItem('token', data.token)
      }
      persistUser(data.user, credentials.remember)
      return data
    } catch (err: unknown) {
      const error = err as { response?: { data?: { message?: string } } }
      errorMessage.value = error.response?.data?.message || 'Đăng nhập không thành công. Vui lòng thử lại!'
      throw err
    } finally {
      isLoading.value = false
    }
  }

  async function fetchMe(force = false): Promise<AuthUser | null> {
    if (!token.value) return null
    if (hasSyncedMe.value && !force) return user.value
    try {
      const freshUser = await authService.me()
      persistUser(freshUser)
      hasSyncedMe.value = true
      return freshUser
    } catch {
      return user.value
    }
  }

  function clearSession() {
    token.value = null
    user.value = null
    hasSyncedMe.value = false
    clearAuthStorage()
  }

  async function logout() {
    try {
      await authService.logout()
    } catch {
    } finally {
      clearSession()
    }
  }

  return {
    token,
    user,
    isAdmin,
    isStaff,
    isLoading,
    errorMessage,
    login,
    fetchMe,
    logout,
    clearSession,
  }
})
