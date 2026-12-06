import axios from 'axios'
import router from '@/router'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'
import { clearAuthStorage, getStoredToken } from '@/utils/authToken'

export const apiClient = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  timeout: 60000,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
})

let isRedirectingToLogin = false

apiClient.interceptors.request.use(
  (config) => {
    const token = getStoredToken()
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error),
)

apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    const requestUrl = String(error.config?.url || '')
    const isLoginRequest = requestUrl.includes('/admin/auth/login')

    if (error.response?.status === 401 && !isLoginRequest) {
      clearAuthStorage()

      try {
        useAuthStore().clearSession()
      } catch {
        // Store might not be initialized yet
      }

      const currentRoute = router.currentRoute.value
      if (currentRoute.name !== 'admin-login' && !isRedirectingToLogin) {
        isRedirectingToLogin = true
        try {
          await router.replace({
            name: 'admin-login',
            query:
              currentRoute.fullPath && currentRoute.fullPath !== '/admin/login'
                ? { redirect: currentRoute.fullPath }
                : undefined,
          })
        } finally {
          isRedirectingToLogin = false
        }
      }
    }
    return Promise.reject(error)
  },
)
