import type { RouteRecordRaw } from 'vue-router'

export const shopRoutes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'shop-home',
    component: () => import('@/features/shop/home/views/HomeView.vue'),
    meta: {
      title: 'TrucQuy Store',
    },
  },
]
