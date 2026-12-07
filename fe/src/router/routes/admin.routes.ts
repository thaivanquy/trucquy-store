import type { RouteRecordRaw } from 'vue-router'

export const adminRoutes: RouteRecordRaw[] = [
  {
    path: '/admin/login',
    name: 'admin-login',
    component: () => import('@/features/admin/auth/views/LoginView.vue'),
    meta: {
      title: 'Đăng nhập Quản trị',
    },
  },
  {
    path: '/admin',
    component: () => import('@/layouts/AdminLayout.vue'),
    children: [
      {
        path: '',
        redirect: { name: 'admin-dashboard' },
      },
      {
        path: 'orders',
        name: 'admin-orders',
        component: () => import('@/features/admin/orders/views/OrderListView.vue'),
        meta: {
          title: 'Quản lý Đơn hàng',
          requiresAuth: true,
          roles: ['admin', 'staff'],
          breadcrumbs: ['admin.orders'],
        },
      },
      {
        path: '/pos',
        alias: '/admin/pos',
        name: 'admin-pos',
        component: () => import('@/features/admin/pos/views/PosView.vue'),
        meta: {
          title: 'Bán hàng POS',
          requiresAuth: true,
          roles: ['admin', 'staff'],
          breadcrumbs: ['admin.orders', 'admin.pos'],
          noPadding: true,
          noScroll: true,
        },
      },
      {
        path: 'dashboard',
        name: 'admin-dashboard',
        component: () => import('@/features/admin/dashboard/views/DashboardView.vue'),
        meta: {
          title: 'Tổng quan quản trị',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.dashboard'],
        },
      },
      {
        path: 'products',
        name: 'admin-products',
        component: () => import('@/features/admin/products/views/ProductListView.vue'),
        meta: {
          title: 'Quản lý Sản phẩm',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.products', 'admin.productsList'],
        },
      },
      {
        path: 'categories',
        name: 'admin-categories',
        component: () => import('@/features/admin/categories/views/CategoryListView.vue'),
        meta: {
          title: 'Quản lý Danh mục',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.products', 'admin.categories'],
        },
      },
      {
        path: 'units',
        name: 'admin-units',
        component: () => import('@/features/admin/units/views/UnitListView.vue'),
        meta: {
          title: 'Quản lý Đơn vị tính',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.products', 'admin.units'],
        },
      },
      {
        path: 'customers',
        name: 'admin-customers',
        component: () => import('@/features/admin/customers/views/CustomerListView.vue'),
        meta: {
          title: 'Quản lý Khách hàng',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.customers', 'admin.customersList'],
        },
      },
      {
        path: 'suppliers',
        name: 'admin-suppliers',
        component: () => import('@/features/admin/suppliers/views/SupplierListView.vue'),
        meta: {
          title: 'Quản lý Nhà cung cấp',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.customers', 'admin.suppliers'],
        },
      },
      {
        path: 'inventory',
        name: 'admin-inventory',
        component: () => import('@/features/admin/inventory/views/InventoryListView.vue'),
        meta: {
          title: 'Danh sách tồn kho',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.inventoryAndPurchase', 'admin.inventoryList'],
        },
      },
      {
        path: 'purchases',
        name: 'admin-purchases',
        component: () => import('@/features/admin/purchases/views/PurchaseListView.vue'),
        meta: {
          title: 'Lịch sử nhập kho',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.inventoryAndPurchase', 'admin.purchaseHistory'],
        },
      },
      {
        path: 'purchases/create',
        name: 'admin-purchases-create',
        component: () => import('@/features/admin/purchases/views/PurchaseCreateView.vue'),
        meta: {
          title: 'Tạo phiếu nhập kho',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.inventoryAndPurchase', 'admin.purchaseCreate'],
          noPadding: true,
          noScroll: true,
        },
      },
      {
        path: 'staff',
        name: 'admin-staff',
        component: () => import('@/features/admin/staff/views/StaffListView.vue'),
        meta: {
          title: 'Quản lý Nhân viên',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.staff'],
        },
      },
      {
        path: 'settings',
        name: 'admin-settings',
        component: () => import('@/features/admin/settings/views/SettingsView.vue'),
        meta: {
          title: 'Cài đặt hệ thống',
          requiresAuth: true,
          roles: ['admin'],
          breadcrumbs: ['admin.settings'],
        },
      },
    ],
  },
]
