import { createRouter, createWebHistory } from 'vue-router'
import { adminRoutes } from './routes/admin.routes'
import { shopRoutes } from './routes/shop.routes'
import { clearAuthStorage, getStoredToken, isTokenExpired } from '@/utils/authToken'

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

router.beforeEach((to, _from, next) => {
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

  if (to.name === 'admin-login' && hasValidToken) {
    return next({ name: 'admin-dashboard' })
  }

  return next()
})

export default router
