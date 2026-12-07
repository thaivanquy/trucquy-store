import { createRouter, createWebHistory } from 'vue-router'
import { adminRoutes } from './routes/admin.routes'
import { shopRoutes } from './routes/shop.routes'
import { clearAuthStorage, getStoredToken, getStoredUser, isTokenExpired } from '@/utils/authToken'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    ...shopRoutes,
    ...adminRoutes,
    {
      path: '/login',
      redirect: '/admin/login',
    },
  ],
})

router.beforeEach(async (to, _from, next) => {
  if (to.meta?.title) {
    document.title = `${to.meta.title} - TrucQuy Store`
  }

  const requiresAuth = to.matched.some((record) => record.meta?.requiresAuth)
  const token = getStoredToken()
  const hasValidToken = Boolean(token && !isTokenExpired(token))

  if (token && !hasValidToken) {
    clearAuthStorage()
  }

  if (requiresAuth && !hasValidToken) {
    return next({
      name: 'admin-login',
      query: to.fullPath && to.fullPath !== '/admin/login' ? { redirect: to.fullPath } : undefined,
    })
  }

  if (hasValidToken) {
    const authStore = useAuthStore()
    if (!authStore.user) {
      await authStore.fetchMe()
    } else {
      authStore.fetchMe().catch(() => {})
    }

    const role = authStore.user?.role ?? getStoredUser()?.role ?? 'admin'

    if (to.name === 'admin-login') {
      return next({ name: role === 'staff' ? 'admin-pos' : 'admin-dashboard' })
    }

    const allowedRoles = [...to.matched]
      .reverse()
      .find((record) => Array.isArray(record.meta?.roles))?.meta?.roles as string[] | undefined

    if (allowedRoles && !allowedRoles.includes(role)) {
      return next({ name: role === 'staff' ? 'admin-pos' : 'admin-dashboard' })
    }
  }

  return next()
})

export default router
