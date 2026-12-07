<script setup lang="ts">
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  DashboardOutlined,
  ShoppingCartOutlined,
  ShoppingOutlined,
  AppstoreOutlined,
  TagsOutlined,
  TeamOutlined,
  ShopOutlined,
  BarChartOutlined,
  SettingOutlined,
  MenuFoldOutlined,
  MenuUnfoldOutlined,
  LogoutOutlined,
  UserOutlined,
  BellOutlined,
  DownOutlined,
  CheckCircleOutlined,
  WarningOutlined,
  DeploymentUnitOutlined,
  FileTextOutlined,
  AppstoreAddOutlined,
  DatabaseOutlined,
  IdcardOutlined,
  KeyOutlined,
} from '@ant-design/icons-vue'
import ChangePasswordModal from '@/features/admin/auth/components/ChangePasswordModal.vue'
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue'
import AppFooter from '@/components/common/AppFooter.vue'
import { useI18n } from '@/i18n'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'
import { useSettingStore } from '@/features/admin/settings/stores/settingStore'
import { useNotificationStore } from '@/features/admin/notifications/stores/notificationStore'
import type { AdminNotificationItem } from '@/features/admin/notifications/types'
import { useToast } from '@/composables/useToast'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const settingStore = useSettingStore()
const notificationStore = useNotificationStore()
const toast = useToast()

const notificationPopoverOpen = ref<boolean>(false)
const mobileNotificationsOpen = ref<boolean>(false)
let notificationPollTimer: number | null = null

function handleNotificationPopoverChange(open: boolean) {
  if (open) {
    notificationStore.fetchNotifications(true).catch(() => {})
  }
}

function openMobileNotifications() {
  mobileNotificationsOpen.value = true
  notificationStore.fetchNotifications(true).catch(() => {})
}

async function handleNotificationClick(item: AdminNotificationItem) {
  notificationPopoverOpen.value = false
  mobileNotificationsOpen.value = false
  await notificationStore.markAsRead(item.key)
  if (item.route_name) {
    router.push({ name: item.route_name })
  }
}

function formatNotificationTime(isoString: string | null): string {
  if (!isoString) return ''
  const date = new Date(isoString)
  if (Number.isNaN(date.getTime())) return ''
  const diffSeconds = Math.floor((Date.now() - date.getTime()) / 1000)
  if (diffSeconds < 60) return 'Vừa xong'
  const diffMinutes = Math.floor(diffSeconds / 60)
  if (diffMinutes < 60) return `${diffMinutes} phút trước`
  const diffHours = Math.floor(diffMinutes / 60)
  if (diffHours < 24) return `${diffHours} giờ trước`
  const diffDays = Math.floor(diffHours / 24)
  if (diffDays < 7) return `${diffDays} ngày trước`
  return date.toLocaleDateString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
  })
}

const isAdmin = computed(() => authStore.isAdmin)

onMounted(() => {
  settingStore.fetchSettings().catch(() => {})
  if (isAdmin.value) {
    notificationStore.fetchNotifications().catch(() => {})
    notificationPollTimer = window.setInterval(() => {
      notificationStore.fetchNotifications(true).catch(() => {})
    }, 60000)
  }
})

onUnmounted(() => {
  if (notificationPollTimer !== null) {
    window.clearInterval(notificationPollTimer)
    notificationPollTimer = null
  }
})
const { t } = useI18n()

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const isTablet = breakpoints.between('md', 'lg')

const collapsed = ref<boolean>(breakpoints.smaller('lg').value)
const mobileMoreOpen = ref<boolean>(false)
const mobileUserMenuOpen = ref<boolean>(false)
const changePasswordModalOpen = ref<boolean>(false)

const selectedKeys = ref<string[]>([
  route.name === 'admin-orders'
    ? 'orders-list'
    : route.name === 'admin-pos'
    ? 'pos'
    : route.name === 'admin-products'
    ? 'products-list'
    : route.name === 'admin-categories'
    ? 'categories'
    : route.name === 'admin-units'
    ? 'units'
    : route.name === 'admin-customers'
    ? 'customers-list'
    : route.name === 'admin-suppliers'
    ? 'suppliers'
    : route.name === 'admin-inventory'
    ? 'inventory-list'
    : route.name === 'admin-purchases'
    ? 'purchases'
    : route.name === 'admin-purchases-create'
    ? 'purchases-create'
    : route.name === 'admin-settings'
    ? 'settings'
    : route.name === 'admin-staff'
    ? 'staff'
    : 'dashboard',
])
const openKeys = ref<string[]>(
  route.name === 'admin-orders' || route.name === 'admin-pos'
    ? ['sub-sales']
    : route.name === 'admin-products' || route.name === 'admin-categories' || route.name === 'admin-units'
    ? ['sub-inventory']
    : route.name === 'admin-inventory' || route.name === 'admin-purchases' || route.name === 'admin-purchases-create'
    ? ['sub-purchases']
    : route.name === 'admin-suppliers' || route.name === 'admin-customers'
    ? ['sub-customers']
    : [],
)

interface BreadcrumbItem {
  title: string
  to?: string
}

const breadcrumbs = computed<BreadcrumbItem[]>(() => {
  const metaCrumbs = (route.meta?.breadcrumbs || route.meta?.breadcrumb) as
    | Array<string | { title?: string; labelKey?: string; to?: string }>
    | undefined

  if (metaCrumbs && Array.isArray(metaCrumbs)) {
    return metaCrumbs.map((item) => {
      if (typeof item === 'string') {
        return {
          title: t(item),
        }
      }
      return {
        title: item.labelKey ? t(item.labelKey) : item.title || '',
        to: item.to,
      }
    })
  }

  if (route.name === 'admin-products') {
    return [
      { title: t('admin.products') },
      { title: t('admin.productsList') },
    ]
  }

  if (route.name === 'admin-categories') {
    return [
      { title: t('admin.products') },
      { title: t('admin.categories') },
    ]
  }

  if (route.name === 'admin-units') {
    return [
      { title: t('admin.products') },
      { title: t('admin.units') },
    ]
  }

  if (route.name === 'admin-customers') {
    return [
      { title: t('admin.customers') },
      { title: t('admin.customersList') },
    ]
  }

  if (route.name === 'admin-suppliers') {
    return [
      { title: t('admin.customers') },
      { title: t('admin.suppliers') },
    ]
  }

  if (route.name === 'admin-orders') {
    return [{ title: t('admin.orders') }]
  }

  if (route.name === 'admin-pos') {
    return [
      { title: t('admin.orders') },
      { title: t('admin.pos') },
    ]
  }

  if (route.name === 'admin-staff') {
    return [{ title: t('admin.staff') }]
  }

  if (route.name === 'admin-settings') {
    return [{ title: t('admin.settings') }]
  }

  return [{ title: t('admin.dashboard') }]
})

watch(
  () => route.name,
  (name) => {
    if (name === 'admin-products') {
      selectedKeys.value = ['products-list']
      if (!collapsed.value) openKeys.value = ['sub-inventory']
    } else if (name === 'admin-categories') {
      selectedKeys.value = ['categories']
      if (!collapsed.value) openKeys.value = ['sub-inventory']
    } else if (name === 'admin-units') {
      selectedKeys.value = ['units']
      if (!collapsed.value) openKeys.value = ['sub-inventory']
    } else if (name === 'admin-inventory') {
      selectedKeys.value = ['inventory-list']
      if (!collapsed.value) openKeys.value = ['sub-purchases']
    } else if (name === 'admin-purchases') {
      selectedKeys.value = ['purchases']
      if (!collapsed.value) openKeys.value = ['sub-purchases']
    } else if (name === 'admin-purchases-create') {
      selectedKeys.value = ['purchases-create']
      if (!collapsed.value) openKeys.value = ['sub-purchases']
    } else if (name === 'admin-customers') {
      selectedKeys.value = ['customers-list']
      if (!collapsed.value) openKeys.value = ['sub-customers']
    } else if (name === 'admin-suppliers') {
      selectedKeys.value = ['suppliers']
      if (!collapsed.value) openKeys.value = ['sub-customers']
    } else if (name === 'admin-orders') {
      selectedKeys.value = ['orders-list']
      if (!collapsed.value) openKeys.value = ['sub-sales']
    } else if (name === 'admin-pos') {
      selectedKeys.value = ['pos']
      if (!collapsed.value) openKeys.value = ['sub-sales']
    } else if (name === 'admin-settings') {
      selectedKeys.value = ['settings']
    } else if (name === 'admin-staff') {
      selectedKeys.value = ['staff']
    } else if (name === 'admin-dashboard') {
      selectedKeys.value = ['dashboard']
    }
  },
  { immediate: true }
)

const currentUserName = computed(() => authStore.user?.name || '')
const currentUserEmail = computed(() => authStore.user?.email || authStore.user?.username || '')

watch(isTablet, (val) => {
  if (val) {
    collapsed.value = true
  }
})

const primaryMobileKeys = new Set(['dashboard', 'pos', 'products-list', 'customers-list'])
const isMoreTabActive = computed(() => !primaryMobileKeys.has(selectedKeys.value[0] || 'dashboard'))

const mobileNavTabs = computed(() => {
  if (!isAdmin.value) {
    return [
      { key: 'pos', label: 'POS', icon: ShoppingOutlined, active: selectedKeys.value[0] === 'pos' },
      { key: 'orders-list', label: t('admin.todayOrdersShort'), icon: ShoppingCartOutlined, active: selectedKeys.value[0] === 'orders-list' },
    ]
  }

  const baseTabs = [
    { key: 'pos', label: 'POS', icon: ShoppingOutlined, active: selectedKeys.value[0] === 'pos' },
    { key: 'products-list', label: t('admin.products'), icon: AppstoreOutlined, active: selectedKeys.value[0] === 'products-list' },
    { key: 'dashboard', label: t('admin.dashboard'), icon: DashboardOutlined, active: selectedKeys.value[0] === 'dashboard' },
    { key: 'customers-list', label: t('admin.customers'), icon: TeamOutlined, active: selectedKeys.value[0] === 'customers-list' },
    { key: 'more', label: 'Thêm', icon: AppstoreAddOutlined, active: isMoreTabActive.value },
  ]

  const activeIdx = baseTabs.findIndex((tab) => tab.active)
  if (activeIdx === -1 || activeIdx === 2) {
    return baseTabs
  }

  const activeTab = baseTabs[activeIdx]!
  const others = baseTabs.filter((_, idx) => idx !== activeIdx)
  return [others[0]!, others[1]!, activeTab, others[2]!, others[3]!]
})

function handleMobileTabClick(key: string) {
  if (key === 'more') {
    mobileMoreOpen.value = true
    return
  }
  handleMenuSelect({ key })
}

watch(isMobile, (mobile) => {
  if (!mobile) {
    mobileMoreOpen.value = false
    mobileUserMenuOpen.value = false
    mobileNotificationsOpen.value = false
  }
})

const themeConfig = {
  token: {
    colorPrimary: '#0ea5e9',
    colorInfo: '#0ea5e9',
    borderRadius: 8,
    fontSize: 15,
    fontFamily: 'inherit',
  },
}

function handleMenuSelect({ key }: { key: string }) {
  if (isMobile.value) {
    mobileMoreOpen.value = false
  }
  if (key === 'dashboard') {
    router.push('/admin/dashboard')
  } else if (key === 'orders-list') {
    router.push('/admin/orders')
  } else if (key === 'pos') {
    router.push('/admin/pos')
  } else if (key === 'products-list' || key === 'products') {
    router.push('/admin/products')
  } else if (key === 'categories') {
    router.push('/admin/categories')
  } else if (key === 'units') {
    router.push('/admin/units')
  } else if (key === 'customers-list') {
    router.push('/admin/customers')
  } else if (key === 'suppliers') {
    router.push('/admin/suppliers')
  } else if (key === 'inventory-list') {
    router.push('/admin/inventory')
  } else if (key === 'purchases') {
    router.push('/admin/purchases')
  } else if (key === 'purchases-create') {
    router.push('/admin/purchases/create')
  } else if (key === 'settings') {
    router.push('/admin/settings')
  } else if (key === 'staff') {
    router.push('/admin/staff')
  } else {
    toast.info(`${t('admin.overview')} - Tính năng đang phát triển`)
  }
}

function toggleSidebar() {
  collapsed.value = !collapsed.value
}

async function handleLogout() {
  await authStore.logout()
  toast.success(t('auth.logoutSuccess'))
  router.push('/admin/login')
}
</script>

<template>
  <a-config-provider :theme="themeConfig">
    <a-layout
      class="bg-slate-100 flex flex-row"
      :class="route.meta?.noScroll ? 'h-dvh overflow-hidden' : 'min-h-dvh md:h-dvh md:overflow-hidden'"
    >

      <a-layout-sider
        v-if="!isMobile"
        v-model:collapsed="collapsed"
        :trigger="null"
        collapsible
        :width="240"
        :collapsedWidth="72"
        class="admin-sider !bg-slate-900 shadow-xl shrink-0 z-30 h-screen flex flex-col"
      >

        <div class="h-16 shrink-0 flex items-center px-4 border-b border-slate-800 transition-all duration-300">
          <div class="flex items-center gap-3 overflow-hidden w-full" :class="{ 'justify-center': collapsed }">
            <img
              v-if="settingStore.storeLogo"
              :src="settingStore.storeLogo"
              :alt="settingStore.storeName || t('common.brandName')"
              class="w-9 h-9 rounded-xl object-cover shrink-0 shadow-md shadow-sky-500/20 bg-white"
            />
            <div
              v-else
              class="w-9 h-9 rounded-xl bg-gradient-to-tr from-sky-500 to-sky-400 flex items-center justify-center text-white font-black text-sm shrink-0 shadow-md shadow-sky-500/30"
            >
              TQ
            </div>
            <div v-if="!collapsed" class="flex flex-col min-w-0 transition-opacity duration-200">
              <span class="font-bold text-white tracking-tight truncate text-base leading-tight">
                {{ settingStore.storeName || t('common.brandName') }}
              </span>
              <span class="text-[10px] text-sky-400 font-semibold tracking-wider uppercase mt-0.5">
                {{ t('common.adminPortal') }}
              </span>
            </div>
          </div>
        </div>

        <div class="flex-1 overflow-y-auto overflow-x-hidden py-3 admin-sider-scroll">
          <a-menu
            v-model:selectedKeys="selectedKeys"
            v-model:openKeys="openKeys"
            theme="dark"
            :mode="collapsed ? 'vertical' : 'inline'"
            class="!bg-transparent !border-r-0 admin-menu"
            @select="handleMenuSelect"
          >
            <a-menu-item v-if="isAdmin" key="dashboard">
              <template #icon><DashboardOutlined /></template>
              <span>{{ t('admin.dashboard') }}</span>
            </a-menu-item>

            <a-sub-menu key="sub-sales">
              <template #icon><ShoppingCartOutlined /></template>
              <template #title>{{ t('admin.orders') }}</template>
              <a-menu-item key="pos">
                <template #icon><ShoppingOutlined /></template>
                <span>{{ t('admin.pos') }}</span>
              </a-menu-item>
              <a-menu-item key="orders-list">
                <template #icon><ShoppingCartOutlined /></template>
                <span>{{ isAdmin ? t('admin.orders') : t('admin.todayOrders') }}</span>
              </a-menu-item>
            </a-sub-menu>

            <a-sub-menu v-if="isAdmin" key="sub-purchases">
              <template #icon><DatabaseOutlined /></template>
              <template #title>{{ t('admin.inventoryAndPurchase') }}</template>
              <a-menu-item key="inventory-list">
                <template #icon><DatabaseOutlined /></template>
                <span>{{ t('admin.inventoryList') }}</span>
              </a-menu-item>
              <a-menu-item key="purchases-create">
                <template #icon><AppstoreAddOutlined /></template>
                <span>{{ t('admin.purchaseCreate') }}</span>
              </a-menu-item>
              <a-menu-item key="purchases">
                <template #icon><FileTextOutlined /></template>
                <span>{{ t('admin.purchaseHistory') }}</span>
              </a-menu-item>
            </a-sub-menu>

            <a-sub-menu v-if="isAdmin" key="sub-inventory">
              <template #icon><AppstoreOutlined /></template>
              <template #title>{{ t('admin.products') }}</template>
              <a-menu-item key="products-list">
                <template #icon><AppstoreOutlined /></template>
                <span>{{ t('admin.products') }}</span>
              </a-menu-item>
              <a-menu-item key="categories">
                <template #icon><TagsOutlined /></template>
                <span>{{ t('admin.categories') }}</span>
              </a-menu-item>
              <a-menu-item key="units">
                <template #icon><DeploymentUnitOutlined /></template>
                <span>{{ t('admin.units') }}</span>
              </a-menu-item>
            </a-sub-menu>

            <a-sub-menu v-if="isAdmin" key="sub-customers">
              <template #icon><TeamOutlined /></template>
              <template #title>{{ t('admin.customers') }}</template>
              <a-menu-item key="customers-list">
                <template #icon><TeamOutlined /></template>
                <span>{{ t('admin.customers') }}</span>
              </a-menu-item>
              <a-menu-item key="suppliers">
                <template #icon><ShopOutlined /></template>
                <span>{{ t('admin.suppliers') }}</span>
              </a-menu-item>
            </a-sub-menu>

            <a-menu-item v-if="isAdmin" key="staff">
              <template #icon><IdcardOutlined /></template>
              <span>{{ t('admin.staff') }}</span>
            </a-menu-item>

            <a-menu-item v-if="isAdmin" key="settings">
              <template #icon><SettingOutlined /></template>
              <span>{{ t('admin.settings') }}</span>
            </a-menu-item>
          </a-menu>
        </div>
      </a-layout-sider>

      <a-layout
        class="bg-slate-100 flex flex-col flex-1 min-w-0 min-h-0"
        :class="route.meta?.noScroll ? 'h-dvh overflow-hidden' : 'min-h-dvh md:h-dvh md:overflow-hidden'"
      >

        <a-layout-header
          class="!bg-white !px-2 sm:!px-6 !h-16 flex items-center justify-between border-b border-slate-200/80 shadow-xs admin-header leading-normal"
          :class="isMobile ? 'fixed top-0 left-0 right-0 z-40' : 'shrink-0 z-20'"
        >

          <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
            <button
              v-if="!isMobile"
              type="button"
              class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:text-sky-600 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
              @click="toggleSidebar"
              :aria-label="collapsed ? 'Expand menu' : 'Collapse menu'"
            >
              <MenuUnfoldOutlined v-if="collapsed" class="text-lg" />
              <MenuFoldOutlined v-else class="text-lg" />
            </button>

            <router-link v-if="isMobile" :to="isAdmin ? '/admin/dashboard' : '/pos'" class="flex items-center gap-2 min-w-0 pl-1">
              <img
                v-if="settingStore.storeLogo"
                :src="settingStore.storeLogo"
                :alt="settingStore.storeName || t('common.brandName')"
                class="w-8 h-8 rounded-xl object-cover shadow-sm shadow-sky-500/20 bg-white shrink-0"
              />
              <div
                v-else
                class="w-8 h-8 rounded-xl bg-gradient-to-tr from-sky-500 to-sky-400 flex items-center justify-center text-white font-black text-xs shadow-sm shadow-sky-500/25 shrink-0"
              >
                TQ
              </div>
              <div class="flex flex-col min-w-0">
                <span class="font-bold text-slate-800 text-sm tracking-tight truncate leading-tight">
                  {{ currentUserName || settingStore.storeName || t('common.brandName') }}
                </span>
                <span class="text-[10px] text-sky-600 font-semibold tracking-wider uppercase leading-none mt-0.5 truncate">
                  {{ isAdmin ? t('admin.adminRole') : t('admin.staffRole') }}
                </span>
              </div>
            </router-link>

            <a-breadcrumb class="hidden md:inline-flex text-xs font-medium leading-normal">
              <a-breadcrumb-item>
                <router-link to="/admin/dashboard" class="text-slate-500 hover:text-sky-600">
                  {{ t('admin.systemManagement') }}
                </router-link>
              </a-breadcrumb-item>
              <a-breadcrumb-item
                v-for="(item, index) in breadcrumbs"
                :key="index"
              >
                <router-link
                  v-if="item.to && index < breadcrumbs.length - 1"
                  :to="item.to"
                  class="text-slate-500 hover:text-sky-600"
                >
                  {{ item.title }}
                </router-link>
                <span
                  v-else
                  :class="index === breadcrumbs.length - 1 ? 'text-slate-800 font-semibold' : 'text-slate-500'"
                >
                  {{ item.title }}
                </span>
              </a-breadcrumb-item>
            </a-breadcrumb>
          </div>

          <div class="flex items-center gap-2 sm:gap-3 leading-normal">

            <button
              v-if="isMobile && isAdmin"
              type="button"
              @click="openMobileNotifications"
              class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-500 hover:text-sky-600 hover:bg-slate-100 transition-colors cursor-pointer relative"
              aria-label="Thông báo"
            >
              <a-badge :count="notificationStore.unreadCount" :offset="[2, -2]">
                <BellOutlined class="text-base text-slate-600" />
              </a-badge>
            </button>

            <a-popover
              v-else-if="isAdmin"
              v-model:open="notificationPopoverOpen"
              placement="bottomRight"
              trigger="click"
              @openChange="handleNotificationPopoverChange"
            >
              <template #title>
                <div class="flex items-center justify-between gap-2 py-1 leading-normal">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-sm text-slate-800">Thông báo mới</span>
                    <a-tag
                      v-if="notificationStore.unreadCount > 0"
                      color="processing"
                      class="!mr-0 !bg-sky-50 !text-sky-600 !border-sky-200"
                    >
                      {{ notificationStore.unreadCount }} mới
                    </a-tag>
                    <a-tag
                      v-else
                      class="!mr-0 !bg-slate-50 !text-slate-500 !border-slate-200"
                    >
                      Đã đọc hết
                    </a-tag>
                  </div>
                  <button
                    v-if="notificationStore.unreadCount > 0"
                    type="button"
                    @click="notificationStore.markAllAsRead()"
                    class="text-[11px] font-medium text-sky-600 hover:text-sky-700 hover:underline cursor-pointer bg-transparent border-0 p-0"
                  >
                    Đọc tất cả
                  </button>
                </div>
              </template>
              <template #content>
                <div class="w-80 max-w-[calc(100vw-32px)] divide-y divide-slate-100 max-h-80 overflow-y-auto leading-normal">
                  <div
                    v-if="notificationStore.isLoading && !notificationStore.isLoaded"
                    class="py-8 flex items-center justify-center"
                  >
                    <a-spin size="small" />
                  </div>
                  <div
                    v-else-if="notificationStore.items.length === 0"
                    class="py-8 text-center text-xs text-slate-400"
                  >
                    Chưa có thông báo nào
                  </div>
                  <template v-else>
                    <div
                      v-for="item in notificationStore.items"
                      :key="item.key"
                      @click="handleNotificationClick(item)"
                      class="py-2.5 flex items-start gap-2.5 hover:bg-slate-50 p-2 rounded-lg cursor-pointer transition-colors"
                      :class="item.is_read ? '' : 'bg-sky-50/50'"
                    >
                      <WarningOutlined
                        v-if="item.type === 'low_stock'"
                        class="!text-amber-500 text-base mt-0.5 shrink-0"
                      />
                      <CheckCircleOutlined
                        v-else-if="item.type === 'customer'"
                        class="!text-emerald-500 text-base mt-0.5 shrink-0"
                      />
                      <CheckCircleOutlined
                        v-else
                        class="!text-sky-500 text-base mt-0.5 shrink-0"
                      />
                      <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                          <p
                            class="!mb-0 text-[13px] leading-snug truncate"
                            :class="item.is_read ? 'font-semibold text-slate-700' : 'font-bold text-slate-900'"
                          >
                            {{ item.title }}
                          </p>
                          <span
                            v-if="!item.is_read"
                            class="w-2 h-2 rounded-full bg-sky-500 shrink-0"
                          />
                        </div>
                        <p class="!mb-0 text-xs font-medium text-slate-600 mt-0.5 line-clamp-2">
                          {{ item.description }}
                        </p>
                        <p
                          v-if="item.created_at"
                          class="!mb-0 text-[11px] text-slate-500 mt-0.5"
                        >
                          {{ formatNotificationTime(item.created_at) }}
                        </p>
                      </div>
                    </div>
                  </template>
                </div>
              </template>
              <button
                type="button"
                class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-lg text-slate-500 hover:text-sky-600 hover:bg-slate-100 transition-colors cursor-pointer relative"
                aria-label="Thông báo"
              >
                <a-badge :count="notificationStore.unreadCount" :offset="[2, -2]">
                  <BellOutlined class="text-base sm:text-lg text-slate-600" />
                </a-badge>
              </button>
            </a-popover>

            <!-- Mobile Notifications Bottom Sheet -->
            <a-drawer
              v-if="isMobile"
              v-model:open="mobileNotificationsOpen"
              placement="bottom"
              :closable="false"
              height="auto"
              class="admin-mobile-bottom-sheet"
              :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
            >
              <div class="bg-white pt-2 pb-1 flex justify-center">
                <div class="w-10 h-1 rounded-full bg-slate-300" />
              </div>

              <div class="p-4 bg-white border-b border-slate-200/80 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                  <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                    <BellOutlined class="text-base" />
                  </div>
                  <div class="flex items-center gap-2 min-w-0">
                    <span class="text-[15px] font-bold text-slate-900 leading-none truncate">Thông báo mới</span>
                    <a-tag
                      v-if="notificationStore.unreadCount > 0"
                      color="processing"
                      class="!mr-0 !text-xs !font-semibold !bg-sky-50 !text-sky-600 !border-sky-200"
                    >
                      {{ notificationStore.unreadCount }} mới
                    </a-tag>
                    <a-tag
                      v-else
                      class="!mr-0 !text-xs !font-medium !bg-slate-50 !text-slate-600 !border-slate-200"
                    >
                      Đã đọc hết
                    </a-tag>
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <button
                    v-if="notificationStore.unreadCount > 0"
                    type="button"
                    @click="notificationStore.markAllAsRead()"
                    class="text-xs font-semibold text-sky-600 hover:text-sky-700 cursor-pointer bg-transparent border-0 px-1.5 py-1"
                  >
                    Đọc tất cả
                  </button>
                  <AppCloseButton @click="mobileNotificationsOpen = false" />
                </div>
              </div>

              <div class="p-3.5 pb-safe">
                <div class="bg-white rounded-2xl border border-slate-200/90 overflow-hidden divide-y divide-slate-100 max-h-[65vh] overflow-y-auto">
                  <div
                    v-if="notificationStore.isLoading && !notificationStore.isLoaded"
                    class="py-10 flex items-center justify-center"
                  >
                    <a-spin size="small" />
                  </div>
                  <div
                    v-else-if="notificationStore.items.length === 0"
                    class="py-10 text-center text-xs text-slate-400"
                  >
                    Chưa có thông báo nào
                  </div>
                  <template v-else>
                    <div
                      v-for="item in notificationStore.items"
                      :key="item.key"
                      @click="handleNotificationClick(item)"
                      class="px-3.5 py-3 flex items-start gap-3 hover:bg-slate-50 cursor-pointer transition-colors"
                      :class="item.is_read ? '' : 'bg-sky-50/50'"
                    >
                      <WarningOutlined
                        v-if="item.type === 'low_stock'"
                        class="!text-amber-500 text-lg mt-0.5 shrink-0"
                      />
                      <CheckCircleOutlined
                        v-else-if="item.type === 'customer'"
                        class="!text-emerald-500 text-lg mt-0.5 shrink-0"
                      />
                      <CheckCircleOutlined
                        v-else
                        class="!text-sky-500 text-lg mt-0.5 shrink-0"
                      />
                      <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                          <p
                            class="!mb-0 text-sm leading-snug truncate"
                            :class="item.is_read ? 'font-semibold text-slate-700' : 'font-bold text-slate-900'"
                          >
                            {{ item.title }}
                          </p>
                          <span
                            v-if="!item.is_read"
                            class="w-2 h-2 rounded-full bg-sky-500 shrink-0"
                          />
                        </div>
                        <p class="!mb-0 text-[13px] font-medium text-slate-600 mt-0.5 line-clamp-2">
                          {{ item.description }}
                        </p>
                        <p
                          v-if="item.created_at"
                          class="!mb-0 text-xs text-slate-500 mt-1"
                        >
                          {{ formatNotificationTime(item.created_at) }}
                        </p>
                      </div>
                    </div>
                  </template>
                </div>
              </div>
            </a-drawer>

            <LanguageSwitcher />

            <button
              v-if="isMobile"
              type="button"
              @click="mobileUserMenuOpen = true"
              class="flex items-center gap-2 pl-1.5 py-1 pr-1.5 rounded-full hover:bg-slate-100 cursor-pointer transition-colors border border-transparent hover:border-slate-200 select-none"
              aria-label="Tài khoản"
            >
              <a-avatar
                size="small"
                class="!bg-gradient-to-tr !from-sky-500 !to-sky-400 !text-white font-semibold shadow-xs shrink-0"
              >
                <template #icon><UserOutlined /></template>
              </a-avatar>
            </button>

            <a-dropdown v-else placement="bottomRight" :trigger="['click']">
              <div
                class="flex items-center gap-2 pl-1.5 py-1 pr-1.5 rounded-full hover:bg-slate-100 cursor-pointer transition-colors border border-transparent hover:border-slate-200 select-none"
              >
                <a-avatar
                  size="small"
                  class="!bg-gradient-to-tr !from-sky-500 !to-sky-400 !text-white font-semibold shadow-xs shrink-0"
                >
                  <template #icon><UserOutlined /></template>
                </a-avatar>
                <div class="hidden sm:flex flex-col text-left">
                  <span class="text-xs font-semibold text-slate-800 leading-tight max-w-[110px] md:max-w-[140px] truncate">
                    {{ currentUserName }}
                  </span>
                  <span class="text-[10px] text-sky-600 font-medium leading-none mt-0.5">
                    {{ isAdmin ? t('admin.adminRole') : t('admin.staffRole') }}
                  </span>
                </div>
                <DownOutlined class="text-[10px] text-slate-400 hidden sm:inline-block" />
              </div>

              <template #overlay>
                <a-menu class="w-56 !rounded-xl !p-2 !shadow-lg leading-normal">
                  <div class="px-3 py-2 border-b border-slate-100 mb-1">
                    <p class="text-xs font-bold text-slate-800 truncate !mb-0">{{ currentUserName }}</p>
                    <p v-if="currentUserEmail" class="text-[11px] text-slate-400 truncate !mb-0 mt-0.5">{{ currentUserEmail }}</p>
                  </div>

                  <a-menu-item key="user-profile" @click="toast.info('Tính năng đang phát triển')">
                    <template #icon><UserOutlined /></template>
                    <span>{{ t('admin.profile') }}</span>
                  </a-menu-item>

                  <a-menu-item key="user-change-password" @click="changePasswordModalOpen = true">
                    <template #icon><KeyOutlined /></template>
                    <span>{{ t('admin.changePassword') }}</span>
                  </a-menu-item>

                  <a-menu-item v-if="isAdmin" key="user-settings" @click="router.push('/admin/settings')">
                    <template #icon><SettingOutlined /></template>
                    <span>{{ t('admin.settings') }}</span>
                  </a-menu-item>

                  <a-menu-divider />

                  <a-menu-item key="user-logout" danger @click="handleLogout">
                    <template #icon><LogoutOutlined /></template>
                    <span>{{ t('common.logout') }}</span>
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>

            <!-- Mobile User Profile Bottom Sheet -->
            <a-drawer
              v-if="isMobile"
              v-model:open="mobileUserMenuOpen"
              placement="bottom"
              :closable="false"
              height="auto"
              class="admin-mobile-bottom-sheet"
              :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
            >
              <div class="bg-white pt-2 pb-1 flex justify-center">
                <div class="w-10 h-1 rounded-full bg-slate-300" />
              </div>

              <div class="p-4 bg-white border-b border-slate-200/80 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                  <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-sky-500 to-cyan-400 text-white font-bold text-base flex items-center justify-center shrink-0 shadow-xs">
                    {{ currentUserName.charAt(0).toUpperCase() }}
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                      <p class="text-sm font-bold text-slate-900 truncate !mb-0 leading-tight">{{ currentUserName }}</p>
                      <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 shrink-0 leading-tight">
                        {{ isAdmin ? t('admin.adminRole') : t('admin.staffRole') }}
                      </span>
                    </div>
                    <p v-if="currentUserEmail" class="text-xs text-slate-500 truncate !mb-0 mt-1 leading-tight">{{ currentUserEmail }}</p>
                  </div>
                </div>
                <AppCloseButton @click="mobileUserMenuOpen = false" />
              </div>

              <div class="p-3.5 space-y-2 pb-safe">
                <div class="bg-white rounded-2xl border border-slate-200/90 overflow-hidden divide-y divide-slate-100">
                  <button
                    type="button"
                    @click="mobileUserMenuOpen = false; toast.info('Tính năng đang phát triển')"
                    class="w-full px-4 py-3 flex items-center gap-3 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer text-left"
                  >
                    <UserOutlined class="text-sky-600 text-base" />
                    <span>{{ t('admin.profile') }}</span>
                  </button>
                  <button
                    type="button"
                    @click="mobileUserMenuOpen = false; changePasswordModalOpen = true"
                    class="w-full px-4 py-3 flex items-center gap-3 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer text-left"
                  >
                    <KeyOutlined class="text-amber-600 text-base" />
                    <span>{{ t('admin.changePassword') }}</span>
                  </button>
                  <button
                    v-if="isAdmin"
                    type="button"
                    @click="mobileUserMenuOpen = false; router.push('/admin/settings')"
                    class="w-full px-4 py-3 flex items-center gap-3 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer text-left"
                  >
                    <SettingOutlined class="text-slate-500 text-base" />
                    <span>{{ t('admin.settings') }}</span>
                  </button>
                </div>

                <button
                  type="button"
                  @click="mobileUserMenuOpen = false; handleLogout()"
                  class="w-full px-4 py-3 rounded-2xl bg-rose-50 hover:bg-rose-100 border border-rose-200/80 text-rose-600 text-sm font-semibold flex items-center justify-center gap-2 transition-colors cursor-pointer"
                >
                  <LogoutOutlined />
                  <span>{{ t('common.logout') }}</span>
                </button>
              </div>
            </a-drawer>
          </div>
        </a-layout-header>

        <a-layout-content
          class="flex-1 min-h-0 min-w-0 flex flex-col"
          :class="[
            route.meta?.noScroll ? 'overflow-hidden' : 'md:overflow-y-auto md:overflow-x-hidden admin-main-scroll',
            isMobile ? 'pt-16' : '',
          ]"
        >
          <div
            class="w-full"
            :class="[
              route.meta?.noPadding
                ? 'flex-1 min-h-0 h-full flex flex-col'
                : 'admin-readable px-3 py-3 sm:p-5 md:p-6 max-w-[1920px] mx-auto',
              isMobile
                ? route.meta?.noPadding
                  ? 'pb-[calc(3.5rem+env(safe-area-inset-bottom,0px))]'
                  : 'pb-[calc(4.5rem+env(safe-area-inset-bottom,0px))]'
                : '',
            ]"
          >
            <RouterView />
          </div>
        </a-layout-content>

        <!-- Mobile App Bottom Navigation Bar -->
        <Teleport to="body">
          <nav
            v-if="isMobile"
            class="fixed bottom-0 left-0 right-0 z-40 bg-white border-t border-slate-200/90 shadow-[0_-4px_16px_rgba(15,23,42,0.06)] bottom-nav-safe overflow-visible"
            aria-label="Mobile Bottom Navigation"
          >
            <div class="flex items-end justify-around h-14 px-1 overflow-visible">
              <button
                v-for="tab in mobileNavTabs"
                :key="tab.key"
                type="button"
                @click="handleMobileTabClick(tab.key)"
                class="relative flex flex-col items-center justify-end flex-1 h-full pb-1.5 transition-colors select-none cursor-pointer"
                :class="tab.active ? 'text-sky-600 font-semibold' : 'text-slate-500 hover:text-sky-600'"
              >
                <!-- White cover to blend raised dome seamlessly into the navbar -->
                <span
                  v-if="tab.active"
                  class="absolute bottom-0 inset-x-0 h-7 bg-white pointer-events-none z-0"
                />

                <!-- Raised circular dome when active -->
                <span
                  class="relative z-10 flex items-center justify-center transition-all duration-200"
                  :class="
                    tab.active
                      ? 'w-12 h-12 rounded-full bg-white -translate-y-3 shadow-[0_-4px_10px_rgba(15,23,42,0.08)] border-t border-slate-200/80 mb-[-10px]'
                      : 'w-7 h-7 mb-0.5'
                  "
                >
                  <span
                    class="flex items-center justify-center transition-all duration-200"
                    :class="
                      tab.active
                        ? 'w-9 h-9 rounded-full bg-sky-50 border-2 border-sky-500 text-sky-600'
                        : 'text-slate-500'
                    "
                  >
                    <component :is="tab.icon" class="text-lg leading-none" />
                  </span>
                </span>

                <span class="relative z-10 text-[10px] leading-tight truncate max-w-full px-1">
                  {{ tab.label }}
                </span>
              </button>
            </div>
          </nav>
        </Teleport>

        <!-- Mobile Bottom Sheet for More Menu Items -->
        <a-drawer
          v-if="isMobile"
          v-model:open="mobileMoreOpen"
          placement="bottom"
          :closable="false"
          height="auto"
          class="admin-mobile-bottom-sheet"
          :bodyStyle="{ padding: 0, backgroundColor: '#ffffff' }"
        >
          <div class="pt-2.5 pb-1 flex justify-center">
            <div class="w-10 h-1 rounded-full bg-slate-300" />
          </div>

          <div class="px-4 py-2.5 flex items-center justify-between border-b border-slate-100">
            <span class="text-sm font-bold text-slate-800">Danh mục quản lý</span>
            <AppCloseButton @click="mobileMoreOpen = false" />
          </div>

          <div class="p-4 space-y-4 max-h-[70vh] overflow-y-auto pb-safe">
            <div>
              <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Bán hàng & Nhập hàng</p>
              <div class="grid grid-cols-3 gap-2.5">
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'orders-list' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'orders-list' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <ShoppingCartOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.orders') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'inventory-list' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'inventory-list' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <DatabaseOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.stockShort') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'purchases-create' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'purchases-create' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <AppstoreAddOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.purchaseCreate') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'purchases' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'purchases' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <FileTextOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.purchaseHistoryShort') }}</span>
                </button>
              </div>
            </div>

            <div>
              <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Danh mục & Đơn vị</p>
              <div class="grid grid-cols-3 gap-2.5">
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'categories' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'categories' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <TagsOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.categories') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'units' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'units' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <DeploymentUnitOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.units') }}</span>
                </button>
              </div>
            </div>

            <div>
              <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Đối tác & Hệ thống</p>
              <div class="grid grid-cols-3 gap-2.5">
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'suppliers' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'suppliers' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <ShopOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.suppliers') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'staff' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'staff' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <IdcardOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.staff') }}</span>
                </button>
                <button
                  type="button"
                  @click="handleMenuSelect({ key: 'settings' })"
                  class="flex flex-col items-center justify-center gap-1.5 p-3 rounded-xl border transition-colors cursor-pointer"
                  :class="selectedKeys[0] === 'settings' ? 'bg-sky-50 border-sky-200 text-sky-600' : 'bg-slate-50 border-slate-100 text-slate-700 hover:bg-slate-100'"
                >
                  <SettingOutlined class="text-lg" />
                  <span class="text-[11px] font-medium text-center leading-tight">{{ t('admin.settings') }}</span>
                </button>
              </div>
            </div>
          </div>
        </a-drawer>

        <ChangePasswordModal v-model:open="changePasswordModalOpen" />
      </a-layout>
    </a-layout>
  </a-config-provider>
</template>

<style scoped>
.admin-sider {
  display: flex;
  flex-direction: column;
}

.admin-header {
  line-height: normal !important;
}

:deep(.admin-menu.ant-menu-dark) {
  background: transparent !important;
}

:deep(.admin-menu.ant-menu-dark .ant-menu-item-selected) {
  background-color: #0ea5e9 !important;
  color: #ffffff !important;
  border-radius: 10px;
  margin-left: 8px;
  margin-right: 8px;
  width: calc(100% - 16px);
}

:deep(.admin-menu.ant-menu-dark .ant-menu-item),
:deep(.admin-menu.ant-menu-dark .ant-menu-submenu-title) {
  border-radius: 10px;
  margin-left: 8px;
  margin-right: 8px;
  width: calc(100% - 16px);
  margin-top: 4px;
  margin-bottom: 4px;
}

:deep(.admin-mobile-bottom-sheet.ant-drawer .ant-drawer-content-wrapper) {
  border-top-left-radius: 20px;
  border-top-right-radius: 20px;
  overflow: hidden;
  box-shadow: 0 -10px 32px rgba(15, 23, 42, 0.16) !important;
}

:deep(.admin-mobile-bottom-sheet.ant-drawer .ant-drawer-content) {
  border-top-left-radius: 20px;
  border-top-right-radius: 20px;
}

:deep(.admin-mobile-bottom-sheet.ant-drawer .ant-drawer-mask) {
  backdrop-filter: blur(3px);
  background-color: rgba(15, 23, 42, 0.45) !important;
}
</style>
