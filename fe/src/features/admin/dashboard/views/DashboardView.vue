<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  DollarCircleOutlined,
  ShoppingCartOutlined,
  AppstoreOutlined,
  TeamOutlined,
  ArrowUpOutlined,
  ArrowDownOutlined,
  PlusOutlined,
  WarningOutlined,
  EyeOutlined,
  ShopOutlined,
  TagsOutlined,
  InboxOutlined,
  RiseOutlined,
  UsergroupAddOutlined,
  CalculatorOutlined,
  CalendarOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'
import { useToast } from '@/composables/useToast'
import { formatNumber, formatPrice } from '@/utils/format'
import { useDashboardStore } from '../stores/dashboardStore'
import RevenueChart from '../components/RevenueChart.vue'
import DateRangePickerModal, { type DateRangeSelection } from '../components/DateRangePickerModal.vue'
import type { RecentOrder } from '../types'

const router = useRouter()
const { t } = useI18n()
const authStore = useAuthStore()
const dashboardStore = useDashboardStore()
const toast = useToast()

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

function getTodayYmd(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

function formatShortDate(ymd: string): string {
  const parts = ymd.split('-')
  if (parts.length !== 3) return ymd
  return `${parts[2]}-${parts[1]}-${parts[0]}`
}

const selectedStartDate = ref<string>(getTodayYmd())
const selectedEndDate = ref<string>(getTodayYmd())
const selectedPresetKey = ref<string | undefined>('today')
const isDateModalOpen = ref<boolean>(false)

const selectedOrder = ref<RecentOrder | null>(null)
const isModalVisible = ref<boolean>(false)
const mobileDetailTab = ref<'orders' | 'top' | 'categories' | 'lowStock'>('orders')

const currentUserName = computed(() => authStore.user?.name || t('admin.adminRole'))
const stats = computed(() => dashboardStore.stats)
const summary = computed(() => stats.value?.summary)
const isLoading = computed(() => dashboardStore.isLoading)

const presetLabels = computed<Record<string, string>>(() => ({
  today: t('dashboard.todayPreset'),
  yesterday: t('dashboard.yesterdayPreset'),
  week: t('dashboard.sevenDaysPreset'),
  month: t('dashboard.thirtyDaysPreset'),
  this_month: t('dashboard.thisMonthPreset'),
  prev_month: t('dashboard.prevMonthPreset'),
}))

const dateRangeButtonLabel = computed(() => {
  const startLabel = formatShortDate(selectedStartDate.value)
  const endLabel = formatShortDate(selectedEndDate.value)
  const rangeText = selectedStartDate.value === selectedEndDate.value ? startLabel : `${startLabel} - ${endLabel}`

  if (selectedPresetKey.value && presetLabels.value[selectedPresetKey.value]) {
    return `${presetLabels.value[selectedPresetKey.value]} (${rangeText})`
  }
  return rangeText
})

const periodComparisonLabel = computed(() => {
  if (selectedPresetKey.value === 'today') return t('admin.vsYesterday')
  return t('dashboard.vsPrevPeriod')
})

const revenueTitle = computed(() => {
  if (selectedPresetKey.value === 'today') return t('admin.todayRevenue')
  if (selectedPresetKey.value === 'yesterday') return t('dashboard.yesterdayRevenue')
  return t('dashboard.periodRevenue')
})

async function loadDashboard() {
  try {
    await dashboardStore.fetchStats({
      start_date: selectedStartDate.value,
      end_date: selectedEndDate.value,
    })
  } catch {
    toast.error(t('admin.loadError'))
  }
}

function handleDateRangeApply(payload: DateRangeSelection) {
  selectedStartDate.value = payload.startDate
  selectedEndDate.value = payload.endDate
  selectedPresetKey.value = payload.presetKey
  loadDashboard()
}

onMounted(() => {
  loadDashboard()
})

function viewOrderDetail(record: RecentOrder) {
  selectedOrder.value = record
  isModalVisible.value = true
}

function formatPaymentMethod(method: string): string {
  switch (method) {
    case 'cash':
      return t('dashboard.paymentCash')
    case 'qr':
      return t('dashboard.paymentQr')
    case 'transfer':
      return t('dashboard.paymentTransfer')
    case 'card':
      return t('dashboard.paymentCard')
    default:
      return method
  }
}

function getPaymentTagColor(method: string): string {
  switch (method) {
    case 'qr':
      return 'blue'
    case 'transfer':
      return 'cyan'
    case 'card':
      return 'purple'
    default:
      return 'default'
  }
}

function formatRelativeTime(isoDate?: string): string {
  if (!isoDate) return ''
  const date = new Date(isoDate)
  const diffMs = Date.now() - date.getTime()
  const diffMins = Math.floor(diffMs / 60000)

  if (diffMins < 1) return t('dashboard.justNow')
  if (diffMins < 60) return t('dashboard.minutesAgo', { count: diffMins })
  const diffHours = Math.floor(diffMins / 60)
  if (diffHours < 24) return t('dashboard.hoursAgo', { count: diffHours })

  const day = String(date.getDate()).padStart(2, '0')
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  return `${day}-${month} ${hours}:${minutes}`
}

const orderColumns = computed(() => [
  { title: t('dashboard.orderCodeCol'), dataIndex: 'code', key: 'code', width: 150 },
  { title: t('dashboard.customerCol'), dataIndex: 'customer_name', key: 'customer', width: 140 },
  { title: t('dashboard.productsCol'), dataIndex: 'items_summary', key: 'items', ellipsis: true },
  { title: t('dashboard.totalCol'), dataIndex: 'total_amount', key: 'total', width: 120 },
  { title: t('dashboard.paymentCol'), dataIndex: 'payment_method', key: 'paymentMethod', width: 115 },
  { title: t('dashboard.channelCol'), dataIndex: 'order_type', key: 'orderType', width: 85 },
  { title: t('dashboard.actionCol'), key: 'action', width: 70, align: 'center' as const, fixed: 'right' as const },
])
</script>

<template>
  <div class="w-full flex flex-col gap-3 sm:gap-5">
    <!-- Header -->
    <div
      class="bg-white rounded-2xl p-3 sm:p-4 md:p-5 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4"
    >
      <div class="min-w-0">
        <div class="flex items-center justify-between sm:justify-start gap-2">
          <h1 class="text-base sm:text-xl md:text-2xl font-bold text-slate-800 tracking-tight leading-tight">
            {{ t('admin.overview') }}
          </h1>
          <a-tag color="processing" class="!rounded-full !px-2.5 !py-0.5 !text-[11px] !border-0 !bg-sky-50 !text-sky-700 font-semibold shrink-0 !mr-0">
            ● {{ t('admin.online') }}
          </a-tag>
        </div>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
          {{ t('dashboard.welcomeHello') }} <span class="font-semibold text-slate-700">{{ currentUserName }}</span>! {{ t('admin.welcome') }}
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a-button
          :loading="isLoading"
          @click="isDateModalOpen = true"
          class="!flex !items-center !gap-1.5 sm:!gap-2 !rounded-xl !h-8 sm:!h-9 !px-2.5 sm:!px-3.5 !border-slate-200 hover:!border-sky-400 hover:!text-sky-600 text-xs sm:text-sm font-medium text-slate-700 bg-slate-50/70"
        >
          <template #icon><CalendarOutlined class="text-sky-500" /></template>
          <span>{{ dateRangeButtonLabel }}</span>
        </a-button>
      </div>
    </div>

    <!-- KPI Cards -->
    <a-row :gutter="isMobile ? [10, 10] : [16, 16]">
      <!-- Revenue -->
      <a-col :xs="12" :sm="12" :md="6" :lg="6">
        <a-card :bordered="false" :loading="isLoading && !stats" :bodyStyle="{ padding: isMobile ? '12px' : '18px' }" class="!rounded-2xl !shadow-xs hover:!shadow-md transition-shadow !h-full">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[11px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
                {{ revenueTitle }}
              </p>
              <div class="text-base sm:text-2xl font-black text-slate-800 leading-none truncate">
                {{ formatPrice(summary?.revenue ?? 0) }}
              </div>
            </div>
            <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-xl bg-sky-50 flex items-center justify-center text-sky-500 text-sm sm:text-xl shadow-xs shrink-0">
              <DollarCircleOutlined />
            </div>
          </div>
          <div class="flex items-center justify-between gap-1.5 mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-100 text-[11px] sm:text-xs">
            <div class="flex items-center gap-1 min-w-0">
              <span
                class="font-semibold flex items-center gap-0.5 shrink-0"
                :class="(summary?.revenue_growth ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-500'"
              >
                <ArrowUpOutlined v-if="(summary?.revenue_growth ?? 0) >= 0" />
                <ArrowDownOutlined v-else />
                {{ (summary?.revenue_growth ?? 0) >= 0 ? '+' : '' }}{{ summary?.revenue_growth ?? 0 }}%
              </span>
              <span class="text-slate-400 truncate hidden sm:inline">{{ periodComparisonLabel }}</span>
            </div>
            <span class="text-slate-500 font-medium hidden xl:inline shrink-0">
              {{ t('dashboard.profitLabel', { amount: formatPrice(summary?.profit ?? 0) }) }}
            </span>
          </div>
        </a-card>
      </a-col>

      <!-- Orders -->
      <a-col :xs="12" :sm="12" :md="6" :lg="6">
        <a-card :bordered="false" :loading="isLoading && !stats" :bodyStyle="{ padding: isMobile ? '12px' : '18px' }" class="!rounded-2xl !shadow-xs hover:!shadow-md transition-shadow !h-full">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[11px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
                {{ t('admin.orders') }}
              </p>
              <div class="text-base sm:text-2xl font-black text-slate-800 leading-none truncate">
                {{ formatNumber(summary?.orders_count ?? 0) }}
                <span class="text-[11px] sm:text-sm font-semibold text-slate-500">{{ t('admin.ordersUnit') }}</span>
              </div>
            </div>
            <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-xl bg-cyan-50 flex items-center justify-center text-cyan-600 text-sm sm:text-xl shadow-xs shrink-0">
              <ShoppingCartOutlined />
            </div>
          </div>
          <div class="flex items-center justify-between gap-1.5 mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-100 text-[11px] sm:text-xs">
            <span class="text-slate-500 truncate flex items-center gap-1">
              <CalculatorOutlined class="text-cyan-600" />
              {{ t('dashboard.avgOrderLabel', { amount: formatPrice(summary?.avg_order_value ?? 0) }) }}
            </span>
            <span
              class="font-semibold flex items-center gap-0.5 shrink-0"
              :class="(summary?.orders_growth ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-500'"
            >
              {{ (summary?.orders_growth ?? 0) >= 0 ? '+' : '' }}{{ summary?.orders_growth ?? 0 }}%
            </span>
          </div>
        </a-card>
      </a-col>

      <!-- Products & Stock -->
      <a-col :xs="12" :sm="12" :md="6" :lg="6">
        <a-card :bordered="false" :loading="isLoading && !stats" :bodyStyle="{ padding: isMobile ? '12px' : '18px' }" class="!rounded-2xl !shadow-xs hover:!shadow-md transition-shadow !h-full">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[11px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
                {{ t('admin.products') }}
              </p>
              <div class="text-base sm:text-2xl font-black text-slate-800 leading-none truncate">
                {{ formatNumber(summary?.active_products_count ?? 0) }}
                <span class="text-[11px] sm:text-sm font-semibold text-slate-500">
                  / {{ formatNumber(summary?.total_products_count ?? 0) }}
                </span>
              </div>
            </div>
            <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 flex items-center justify-center text-indigo-600 text-sm sm:text-xl shadow-xs shrink-0">
              <AppstoreOutlined />
            </div>
          </div>
          <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-100 text-[11px] sm:text-xs">
            <span
              class="font-semibold flex items-center gap-0.5"
              :class="(summary?.low_stock_count ?? 0) > 0 ? 'text-rose-500' : 'text-emerald-600'"
            >
              <WarningOutlined v-if="(summary?.low_stock_count ?? 0) > 0" />
              {{ t('admin.lowStockCount', { count: summary?.low_stock_count ?? 0 }) }}
            </span>
            <span class="text-slate-400 truncate hidden sm:inline">{{ t('admin.aboutToRunOut') }}</span>
          </div>
        </a-card>
      </a-col>

      <!-- Customers -->
      <a-col :xs="12" :sm="12" :md="6" :lg="6">
        <a-card :bordered="false" :loading="isLoading && !stats" :bodyStyle="{ padding: isMobile ? '12px' : '18px' }" class="!rounded-2xl !shadow-xs hover:!shadow-md transition-shadow !h-full">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-[11px] sm:text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
                {{ t('admin.customers') }}
              </p>
              <div class="text-base sm:text-2xl font-black text-slate-800 leading-none truncate">
                {{ formatNumber(summary?.customers_in_period ?? 0) }}
                <span class="text-[11px] sm:text-sm font-semibold text-slate-500">{{ t('admin.buyersUnit') }}</span>
              </div>
            </div>
            <div class="w-8 h-8 sm:w-11 sm:h-11 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 text-sm sm:text-xl shadow-xs shrink-0">
              <TeamOutlined />
            </div>
          </div>
          <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 sm:pt-3 border-t border-slate-100 text-[11px] sm:text-xs">
            <span class="text-slate-500 truncate">
              {{ t('dashboard.totalCustomersBought', { count: formatNumber(summary?.total_customers ?? 0) }) }}
            </span>
          </div>
        </a-card>
      </a-col>
    </a-row>

    <!-- Compact Quick Actions Strip (Mobile & Tablet) -->
    <div class="lg:hidden grid grid-cols-4 gap-2 sm:gap-3">
      <button
        type="button"
        @click="router.push({ name: 'admin-pos' })"
        class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 p-2.5 sm:p-3 rounded-xl bg-white hover:bg-sky-50 border border-slate-200/80 shadow-xs text-sky-700 transition-colors cursor-pointer"
      >
        <ShopOutlined class="text-base sm:text-lg text-sky-500 shrink-0" />
        <span class="text-[11px] sm:text-xs font-semibold truncate">{{ t('dashboard.quickPosTitle') }}</span>
      </button>
      <button
        type="button"
        @click="router.push({ name: 'admin-products' })"
        class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 p-2.5 sm:p-3 rounded-xl bg-white hover:bg-cyan-50 border border-slate-200/80 shadow-xs text-cyan-700 transition-colors cursor-pointer"
      >
        <InboxOutlined class="text-base sm:text-lg text-cyan-600 shrink-0" />
        <span class="text-[11px] sm:text-xs font-semibold truncate">{{ t('dashboard.quickProductsTitle') }}</span>
      </button>
      <button
        type="button"
        @click="router.push({ name: 'admin-categories' })"
        class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 p-2.5 sm:p-3 rounded-xl bg-white hover:bg-emerald-50 border border-slate-200/80 shadow-xs text-emerald-700 transition-colors cursor-pointer"
      >
        <TagsOutlined class="text-base sm:text-lg text-emerald-600 shrink-0" />
        <span class="text-[11px] sm:text-xs font-semibold truncate">{{ t('dashboard.quickCategoriesTitle') }}</span>
      </button>
      <button
        type="button"
        @click="router.push({ name: 'admin-suppliers' })"
        class="flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 p-2.5 sm:p-3 rounded-xl bg-white hover:bg-amber-50 border border-slate-200/80 shadow-xs text-amber-700 transition-colors cursor-pointer"
      >
        <UsergroupAddOutlined class="text-base sm:text-lg text-amber-600 shrink-0" />
        <span class="text-[11px] sm:text-xs font-semibold truncate">{{ t('dashboard.quickSuppliersTitle') }}</span>
      </button>
    </div>

    <!-- Main Content Grid -->
    <a-row :gutter="isMobile ? [12, 12] : [16, 16]">
      <!-- Left Column (16) -->
      <a-col :xs="24" :lg="16">
        <div class="flex flex-col gap-3 sm:gap-5">
        <!-- Revenue Chart -->
        <a-card :bordered="false" :bodyStyle="{ padding: isMobile ? '12px' : '20px' }" class="!rounded-2xl !shadow-xs">
          <template #title>
            <div class="flex items-center gap-2">
              <RiseOutlined class="text-sky-500" />
              <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.revenueChart') }}</span>
            </div>
          </template>

          <RevenueChart :data="stats?.revenue_chart ?? []" :loading="isLoading && !stats" />
        </a-card>

        <!-- Mobile Tabbed Details (avoids long vertical scroll on mobile) -->
        <div class="md:hidden bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
          <div class="grid grid-cols-4 border-b border-slate-100 bg-slate-50/70 p-1 gap-1">
            <button
              type="button"
              @click="mobileDetailTab = 'orders'"
              class="py-1.5 px-1 rounded-xl text-[11px] font-semibold transition-all cursor-pointer truncate"
              :class="mobileDetailTab === 'orders' ? 'bg-white text-sky-600 shadow-xs' : 'text-slate-500'"
            >
              Đơn ({{ stats?.recent_orders?.length ?? 0 }})
            </button>
            <button
              type="button"
              @click="mobileDetailTab = 'top'"
              class="py-1.5 px-1 rounded-xl text-[11px] font-semibold transition-all cursor-pointer truncate"
              :class="mobileDetailTab === 'top' ? 'bg-white text-sky-600 shadow-xs' : 'text-slate-500'"
            >
              Bán chạy
            </button>
            <button
              type="button"
              @click="mobileDetailTab = 'categories'"
              class="py-1.5 px-1 rounded-xl text-[11px] font-semibold transition-all cursor-pointer truncate"
              :class="mobileDetailTab === 'categories' ? 'bg-white text-sky-600 shadow-xs' : 'text-slate-500'"
            >
              Ngành hàng
            </button>
            <button
              type="button"
              @click="mobileDetailTab = 'lowStock'"
              class="py-1.5 px-1 rounded-xl text-[11px] font-semibold transition-all cursor-pointer truncate"
              :class="mobileDetailTab === 'lowStock' ? 'bg-white text-rose-600 shadow-xs' : 'text-slate-500'"
            >
              Sắp hết ({{ summary?.low_stock_count ?? 0 }})
            </button>
          </div>

          <!-- Tab 1: Recent Orders -->
          <div v-if="mobileDetailTab === 'orders'">
            <div v-if="!stats?.recent_orders?.length && !isLoading" class="py-6 text-center text-xs text-slate-400">
              {{ t('dashboard.noOrdersYet') }}
            </div>
            <div v-else class="divide-y divide-slate-100 max-h-[340px] overflow-y-auto">
              <div
                v-for="order in stats?.recent_orders ?? []"
                :key="order.id"
                class="px-3 py-2.5 hover:bg-slate-50 transition-colors flex flex-col gap-1 cursor-pointer"
                @click="viewOrderDetail(order)"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-1.5 min-w-0">
                    <span class="font-mono font-bold text-slate-900 text-xs shrink-0">{{ order.code }}</span>
                    <a-tag :color="order.order_type === 'pos' ? 'green' : 'blue'" class="!text-[10px] !mr-0 !px-1.5 !leading-4 uppercase shrink-0">
                      {{ order.order_type }}
                    </a-tag>
                    <a-tag :color="getPaymentTagColor(order.payment_method)" class="!text-[10px] !mr-0 !px-1.5 !leading-4 shrink-0">
                      {{ formatPaymentMethod(order.payment_method) }}
                    </a-tag>
                  </div>
                  <span class="font-bold text-sky-600 text-xs shrink-0">{{ formatPrice(order.total_amount) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                  <span class="truncate">
                    <strong class="font-medium text-slate-700">{{ order.customer_name || t('dashboard.walkInCustomer') }}</strong>
                    <template v-if="order.items_summary"> • {{ order.items_summary }}</template>
                  </span>
                  <span class="text-[10px] text-slate-400 shrink-0">{{ formatRelativeTime(order.created_at) }}</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab 2: Top Products -->
          <div v-else-if="mobileDetailTab === 'top'" class="p-3">
            <div v-if="!stats?.top_products?.length" class="py-6 text-center text-xs text-slate-400">
              {{ t('dashboard.noTopProducts') }}
            </div>
            <div v-else class="space-y-2 max-h-[340px] overflow-y-auto">
              <div
                v-for="(prod, idx) in stats.top_products"
                :key="prod.product_id"
                class="flex items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-100"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <span
                    class="w-5 h-5 rounded-md text-[11px] font-bold flex items-center justify-center shrink-0"
                    :class="idx === 0 ? 'bg-amber-100 text-amber-700' : idx === 1 ? 'bg-slate-200 text-slate-700' : idx === 2 ? 'bg-orange-100 text-orange-700' : 'bg-sky-50 text-sky-600'"
                  >
                    {{ idx + 1 }}
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-800 truncate">{{ prod.name }}</div>
                    <div class="text-[10px] text-slate-400 truncate">
                      {{ prod.code }} • {{ t('dashboard.soldCount', { count: formatNumber(prod.quantity_sold) }) }}
                    </div>
                  </div>
                </div>
                <div class="text-xs font-bold text-sky-600 shrink-0">{{ formatPrice(prod.revenue) }}</div>
              </div>
            </div>
          </div>

          <!-- Tab 3: Category Sales -->
          <div v-else-if="mobileDetailTab === 'categories'" class="p-3">
            <div v-if="!stats?.category_sales?.length" class="py-6 text-center text-xs text-slate-400">
              {{ t('dashboard.noCategorySales') }}
            </div>
            <div v-else class="grid grid-cols-1 gap-2 max-h-[340px] overflow-y-auto">
              <div v-for="cat in stats.category_sales" :key="cat.name" class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                <div class="flex items-center justify-between text-xs mb-1 gap-2">
                  <span class="font-semibold text-slate-700 truncate">{{ cat.name }}</span>
                  <span class="font-bold text-slate-900 shrink-0">{{ formatPrice(cat.amount) }}</span>
                </div>
                <a-progress
                  :percent="cat.percent"
                  :stroke-color="cat.color"
                  size="small"
                  :format="(percent: number | undefined) => `${percent ?? 0}%`"
                />
              </div>
            </div>
          </div>

          <!-- Tab 4: Low Stock -->
          <div v-else class="p-3">
            <div v-if="!stats?.low_stock_products?.length" class="py-6 text-center text-xs text-emerald-600 font-medium">
              {{ t('dashboard.stockSafe') }}
            </div>
            <div v-else class="space-y-2 max-h-[340px] overflow-y-auto">
              <div
                v-for="item in stats.low_stock_products"
                :key="item.id"
                class="p-2 rounded-xl bg-rose-50/50 border border-rose-100"
              >
                <div class="flex items-center justify-between gap-2">
                  <span class="font-semibold text-xs text-slate-800 truncate">{{ item.name }}</span>
                  <a-tag color="error" class="!text-[10px] !mr-0 shrink-0">
                    {{ t('dashboard.stockRemaining', { stock: formatNumber(item.stock), unit: item.unit }) }}
                  </a-tag>
                </div>
                <a-progress :percent="item.percent" status="exception" size="small" :showInfo="false" class="!mt-1" />
              </div>
              <a-button
                block
                type="dashed"
                size="small"
                @click="router.push({ name: 'admin-products' })"
                class="!text-xs !rounded-lg hover:!text-sky-600 hover:!border-sky-500"
              >
                <PlusOutlined /> {{ t('dashboard.checkAndRestock') }}
              </a-button>
            </div>
          </div>
        </div>

        <!-- Recent Orders (Tablet & Desktop) -->
        <a-card v-if="!isMobile" :bordered="false" class="!rounded-2xl !shadow-xs overflow-hidden">
          <template #title>
            <div class="flex items-center gap-2">
              <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.recentOrders') }}</span>
              <a-tag color="processing" class="!text-xs !bg-sky-50 !text-sky-600 !border-sky-200">
                {{ stats?.recent_orders?.length ?? 0 }}
              </a-tag>
            </div>
          </template>

          <div v-if="!stats?.recent_orders?.length && !isLoading" class="py-8 text-center text-xs text-slate-400">
            {{ t('dashboard.noOrdersYet') }}
          </div>

          <a-table
            v-else
            :columns="orderColumns"
            :dataSource="stats?.recent_orders ?? []"
            :loading="isLoading"
            :pagination="false"
            row-key="id"
            size="middle"
            :scroll="{ x: 720 }"
          >
            <template #bodyCell="{ column, record }">
              <template v-if="column.key === 'code'">
                <span class="font-mono font-bold text-slate-800 text-xs">{{ record.code }}</span>
                <span class="block text-[10px] text-slate-400">{{ formatRelativeTime(record.created_at) }}</span>
              </template>

              <template v-else-if="column.key === 'customer'">
                <div class="font-medium text-slate-800 text-xs leading-tight">
                  {{ record.customer_name || t('dashboard.walkInCustomer') }}
                </div>
                <div v-if="record.customer_phone" class="text-[11px] text-slate-400">{{ record.customer_phone }}</div>
              </template>

              <template v-else-if="column.key === 'items'">
                <span class="text-xs text-slate-600">
                  {{ record.items_summary || t('dashboard.productsCountUnit', { count: record.total_items }) }}
                </span>
              </template>

              <template v-else-if="column.key === 'total'">
                <span class="font-bold text-sky-600 text-xs">{{ formatPrice(record.total_amount) }}</span>
              </template>

              <template v-else-if="column.key === 'paymentMethod'">
                <a-tag :color="getPaymentTagColor(record.payment_method)" class="!text-[11px]">
                  {{ formatPaymentMethod(record.payment_method) }}
                </a-tag>
              </template>

              <template v-else-if="column.key === 'orderType'">
                <a-tag :color="record.order_type === 'pos' ? 'green' : 'blue'" class="!text-[11px] uppercase">
                  {{ record.order_type }}
                </a-tag>
              </template>

              <template v-else-if="column.key === 'action'">
                <a-button
                  type="text"
                  size="small"
                  class="text-sky-600 hover:text-sky-700"
                  @click="viewOrderDetail(record)"
                >
                  <EyeOutlined />
                </a-button>
              </template>
            </template>
          </a-table>
        </a-card>

        <!-- Category Revenue Share (Tablet & Desktop) -->
        <a-card v-if="!isMobile" :bordered="false" class="!rounded-2xl !shadow-xs">
          <template #title>
            <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.categoryRevenue') }}</span>
          </template>

          <div v-if="!stats?.category_sales?.length" class="py-6 text-center text-xs text-slate-400">
            {{ t('dashboard.noCategorySales') }}
          </div>

          <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div v-for="cat in stats.category_sales" :key="cat.name" class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
              <div class="flex items-center justify-between text-xs mb-1.5 gap-2">
                <span class="font-semibold text-slate-700 truncate">{{ cat.name }}</span>
                <span class="font-bold text-slate-900 shrink-0">{{ formatPrice(cat.amount) }}</span>
              </div>
              <a-progress
                :percent="cat.percent"
                :stroke-color="cat.color"
                size="small"
                :format="(percent: number | undefined) => `${percent ?? 0}%`"
              />
            </div>
          </div>
        </a-card>
        </div>
      </a-col>

      <!-- Right Column (8) - Tablet & Desktop -->
      <a-col v-if="!isMobile" :xs="24" :lg="8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-1 gap-4 sm:gap-5">
        <!-- Quick Actions (Desktop only; mobile & tablet use compact strip above) -->
        <a-card :bordered="false" class="!hidden lg:!block !rounded-2xl !shadow-xs">
          <template #title>
            <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.quickActions') }}</span>
          </template>

          <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 gap-2.5 sm:gap-3">
            <button
              type="button"
              @click="router.push({ name: 'admin-pos' })"
              class="flex flex-col items-center justify-center p-3 sm:p-3.5 rounded-xl bg-sky-50 hover:bg-sky-100/70 border border-sky-100 text-sky-800 transition-colors cursor-pointer group"
            >
              <ShopOutlined class="text-xl sm:text-2xl text-sky-500 group-hover:scale-110 transition-transform mb-1" />
              <span class="text-xs font-semibold">{{ t('dashboard.quickPosTitle') }}</span>
              <span class="text-[10px] text-sky-600">{{ t('dashboard.quickPosDesc') }}</span>
            </button>

            <button
              type="button"
              @click="router.push({ name: 'admin-products' })"
              class="flex flex-col items-center justify-center p-3 sm:p-3.5 rounded-xl bg-cyan-50 hover:bg-cyan-100/70 border border-cyan-100 text-cyan-800 transition-colors cursor-pointer group"
            >
              <InboxOutlined class="text-xl sm:text-2xl text-cyan-600 group-hover:scale-110 transition-transform mb-1" />
              <span class="text-xs font-semibold">{{ t('dashboard.quickProductsTitle') }}</span>
              <span class="text-[10px] text-cyan-600">{{ t('dashboard.quickProductsDesc') }}</span>
            </button>

            <button
              type="button"
              @click="router.push({ name: 'admin-categories' })"
              class="flex flex-col items-center justify-center p-3 sm:p-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-100/70 border border-emerald-100 text-emerald-800 transition-colors cursor-pointer group"
            >
              <TagsOutlined class="text-xl sm:text-2xl text-emerald-600 group-hover:scale-110 transition-transform mb-1" />
              <span class="text-xs font-semibold">{{ t('dashboard.quickCategoriesTitle') }}</span>
              <span class="text-[10px] text-emerald-600">{{ t('dashboard.quickCategoriesDesc') }}</span>
            </button>

            <button
              type="button"
              @click="router.push({ name: 'admin-suppliers' })"
              class="flex flex-col items-center justify-center p-3 sm:p-3.5 rounded-xl bg-amber-50 hover:bg-amber-100/70 border border-amber-100 text-amber-800 transition-colors cursor-pointer group"
            >
              <UsergroupAddOutlined class="text-xl sm:text-2xl text-amber-600 group-hover:scale-110 transition-transform mb-1" />
              <span class="text-xs font-semibold">{{ t('dashboard.quickSuppliersTitle') }}</span>
              <span class="text-[10px] text-amber-600">{{ t('dashboard.quickSuppliersDesc') }}</span>
            </button>
          </div>
        </a-card>

        <!-- Top Selling Products -->
        <a-card :bordered="false" class="!rounded-2xl !shadow-xs">
          <template #title>
            <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.topProducts') }}</span>
          </template>

          <div v-if="!stats?.top_products?.length" class="py-6 text-center text-xs text-slate-400">
            {{ t('dashboard.noTopProducts') }}
          </div>

          <div v-else class="space-y-2.5">
            <div
              v-for="(prod, idx) in stats.top_products"
              :key="prod.product_id"
              class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-100"
            >
              <div class="flex items-center gap-2.5 min-w-0">
                <span
                  class="w-6 h-6 rounded-lg text-xs font-bold flex items-center justify-center shrink-0"
                  :class="idx === 0 ? 'bg-amber-100 text-amber-700' : idx === 1 ? 'bg-slate-200 text-slate-700' : idx === 2 ? 'bg-orange-100 text-orange-700' : 'bg-sky-50 text-sky-600'"
                >
                  {{ idx + 1 }}
                </span>
                <div class="min-w-0">
                  <div class="text-xs font-semibold text-slate-800 truncate">{{ prod.name }}</div>
                  <div class="text-[11px] text-slate-400">
                    {{ prod.code }} • {{ t('dashboard.soldCount', { count: formatNumber(prod.quantity_sold) }) }}
                  </div>
                </div>
              </div>
              <div class="text-xs font-bold text-sky-600 shrink-0">
                {{ formatPrice(prod.revenue) }}
              </div>
            </div>
          </div>
        </a-card>

        <!-- Low Stock Alert -->
        <a-card :bordered="false" class="!rounded-2xl !shadow-xs">
          <template #title>
            <div class="flex items-center gap-2">
              <span class="font-bold text-slate-800 text-sm sm:text-base">{{ t('admin.lowStockAlert') }}</span>
              <a-badge :count="summary?.low_stock_count ?? 0" :overflow-count="99" />
            </div>
          </template>

          <div v-if="!stats?.low_stock_products?.length" class="py-4 text-center text-xs text-emerald-600 font-medium">
            {{ t('dashboard.stockSafe') }}
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="item in stats.low_stock_products"
              :key="item.id"
              class="p-2.5 sm:p-3 rounded-xl bg-rose-50/50 border border-rose-100"
            >
              <div class="flex items-start justify-between gap-2">
                <span class="font-semibold text-xs text-slate-800 leading-tight">
                  {{ item.name }}
                </span>
                <a-tag color="error" class="!text-[10px] !mr-0 shrink-0">
                  {{ t('dashboard.stockRemaining', { stock: formatNumber(item.stock), unit: item.unit }) }}
                </a-tag>
              </div>
              <div class="mt-2">
                <a-progress
                  :percent="item.percent"
                  status="exception"
                  size="small"
                  :showInfo="false"
                />
              </div>
            </div>

            <a-button
              block
              type="dashed"
              @click="router.push({ name: 'admin-products' })"
              class="!text-xs !rounded-lg hover:!text-sky-600 hover:!border-sky-500"
            >
              <PlusOutlined /> {{ t('dashboard.checkAndRestock') }}
            </a-button>
          </div>
        </a-card>
        </div>
      </a-col>
    </a-row>

    <!-- Date Range Picker Modal -->
    <DateRangePickerModal
      v-model:open="isDateModalOpen"
      :start-date="selectedStartDate"
      :end-date="selectedEndDate"
      :preset-key="selectedPresetKey"
      @apply="handleDateRangeApply"
    />

    <!-- Order Detail Modal / Mobile Bottom Sheet -->
    <component
      :is="isMobile ? 'a-drawer' : 'a-modal'"
      v-model:open="isModalVisible"
      v-bind="
        isMobile
          ? {
              placement: 'bottom',
              height: '88vh',
              closable: false,
              bodyStyle: { padding: 0, display: 'flex', flexDirection: 'column', height: '100%' },
              contentWrapperStyle: { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' },
            }
          : {
              footer: null,
              centered: true,
              width: 560,
            }
      "
      class="!rounded-2xl"
    >
      <template v-if="!isMobile" #title>
        <div class="flex flex-wrap items-center gap-2 pr-6">
          <span class="font-bold text-slate-800">{{ t('dashboard.orderDetailTitle') }}</span>
          <span v-if="selectedOrder" class="font-mono text-xs font-semibold px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200">
            {{ selectedOrder.code }}
          </span>
          <span v-if="selectedOrder?.created_at" class="text-xs font-normal text-slate-400">
            • {{ formatRelativeTime(selectedOrder.created_at) }}
          </span>
        </div>
      </template>

      <div v-if="selectedOrder" class="flex flex-col h-full" :class="isMobile ? 'bg-slate-50' : 'gap-4 pt-2'">
        <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
          <div class="w-10 h-1 rounded-full bg-slate-300" />
        </div>

        <div v-if="isMobile" class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm text-slate-800 truncate">{{ t('dashboard.orderDetailTitle') }}</span>
              <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 shrink-0">
                {{ selectedOrder.code }}
              </span>
            </div>
            <p v-if="selectedOrder.created_at" class="text-[11px] text-slate-400 mt-0.5">
              {{ formatRelativeTime(selectedOrder.created_at) }}
            </p>
          </div>
          <button
            type="button"
            @click="isModalVisible = false"
            class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs shrink-0 cursor-pointer"
            aria-label="Đóng"
          >
            ✕
          </button>
        </div>

        <div :class="isMobile ? 'flex-1 overflow-y-auto p-3.5 flex flex-col gap-3.5' : 'flex flex-col gap-4'">
        <!-- Customer & Cashier Info -->
        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
          <div class="p-2.5 sm:p-3 rounded-xl bg-white sm:bg-slate-50 border border-slate-200/70 flex flex-col gap-0.5 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-medium text-slate-400 uppercase tracking-wider truncate">{{ t('dashboard.customerLabel') }}</span>
            <span class="font-bold text-slate-800 text-xs sm:text-sm truncate">{{ selectedOrder.customer_name || t('dashboard.walkInCustomer') }}</span>
            <span v-if="selectedOrder.customer_phone" class="text-[11px] sm:text-xs text-slate-500 truncate">
              {{ selectedOrder.customer_phone }}
            </span>
          </div>

          <div class="p-2.5 sm:p-3 rounded-xl bg-white sm:bg-slate-50 border border-slate-200/70 flex flex-col gap-1 items-end text-right min-w-0">
            <span class="text-[10px] sm:text-[11px] font-medium text-slate-400 uppercase tracking-wider truncate max-w-full">{{ t('dashboard.channelCashierLabel') }}</span>
            <div class="flex items-center justify-end gap-1.5 min-w-0 max-w-full">
              <a-tag :color="selectedOrder.order_type === 'pos' ? 'green' : 'blue'" class="!mr-0 !text-[10px] sm:!text-xs uppercase font-semibold shrink-0">
                {{ selectedOrder.order_type }}
              </a-tag>
              <span v-if="selectedOrder.cashier_name" class="text-xs font-semibold text-slate-700 truncate">
                {{ selectedOrder.cashier_name }}
              </span>
            </div>
          </div>
        </div>

        <!-- Order Items -->
        <div class="rounded-xl border border-slate-200/80 overflow-hidden">
          <div class="bg-slate-50 px-3.5 py-2 flex items-center justify-between text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
            <span>{{ t('dashboard.itemsHeader', { count: selectedOrder.items.length }) }}</span>
            <span>{{ t('dashboard.lineTotalHeader') }}</span>
          </div>
          <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            <div
              v-for="(item, idx) in selectedOrder.items"
              :key="item.id"
              class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs bg-white"
            >
              <div class="flex items-start gap-2.5 min-w-0">
                <span class="w-5 h-5 rounded-md bg-slate-100 text-slate-500 text-[11px] font-semibold flex items-center justify-center shrink-0 mt-0.5">
                  {{ idx + 1 }}
                </span>
                <div class="min-w-0">
                  <div class="font-semibold text-slate-800 leading-snug">{{ item.product_name }}</div>
                  <div class="text-[11px] text-slate-400 mt-0.5">
                    {{ formatNumber(item.quantity) }} {{ item.unit_name || '' }} × {{ formatPrice(item.unit_price) }}
                  </div>
                </div>
              </div>
              <div class="font-bold text-slate-800 shrink-0">
                {{ formatPrice(item.total_price) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Payment Summary -->
        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 flex flex-col gap-2 text-xs">
          <div class="flex items-center justify-between text-slate-500">
            <span>{{ t('dashboard.subtotalLabel') }}</span>
            <span class="font-medium text-slate-700">{{ formatPrice(selectedOrder.subtotal) }}</span>
          </div>
          <div v-if="selectedOrder.discount_amount > 0" class="flex items-center justify-between text-rose-500">
            <span>{{ t('dashboard.discountLabel') }}</span>
            <span class="font-medium">-{{ formatPrice(selectedOrder.discount_amount) }}</span>
          </div>
          <div v-if="selectedOrder.vat_amount > 0" class="flex items-center justify-between text-slate-500">
            <span>{{ t('dashboard.vatLabel') }}</span>
            <span class="font-medium text-slate-700">{{ formatPrice(selectedOrder.vat_amount) }}</span>
          </div>
          <div class="flex items-center justify-between text-slate-500">
            <span>{{ t('dashboard.paymentMethodLabel') }}</span>
            <a-tag :color="getPaymentTagColor(selectedOrder.payment_method)" class="!mr-0 !text-[11px] font-medium">
              {{ formatPaymentMethod(selectedOrder.payment_method) }}
            </a-tag>
          </div>
          <div v-if="selectedOrder.note" class="flex items-start justify-between gap-4 text-slate-500">
            <span>{{ t('dashboard.noteLabel') }}</span>
            <span class="text-right text-slate-700">{{ selectedOrder.note }}</span>
          </div>

          <div class="flex items-center justify-between pt-2.5 mt-0.5 border-t border-dashed border-slate-200">
            <span class="text-sm font-bold text-slate-800">{{ t('dashboard.grandTotalLabel') }}</span>
            <span class="text-lg font-black text-sky-600">{{ formatPrice(selectedOrder.total_amount) }}</span>
          </div>
        </div>

        </div>

        <div :class="isMobile ? 'px-4 py-3 bg-white border-t border-slate-200 shrink-0 pb-safe' : 'flex justify-end'">
          <button
            type="button"
            @click="isModalVisible = false"
            class="h-10 sm:h-9 px-5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
            :class="isMobile ? 'w-full' : ''"
          >
            {{ t('dashboard.closeBtn') }}
          </button>
        </div>
      </div>
    </component>
  </div>
</template>

<style scoped>
:deep(.ant-card) {
  border-radius: 16px;
}
</style>
