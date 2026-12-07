<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import {
  SearchOutlined,
  PlusOutlined,
  EyeOutlined,
  PhoneOutlined,
  UserOutlined,
  ClockCircleOutlined,
  CalendarOutlined,
} from '@ant-design/icons-vue'
import type { Order, OrderFilterParams, OrderPaymentMethod } from '../types'
import { useOrderStore } from '../stores/orderStore'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'
import { orderService } from '../services/orderService'
import OrderDetailModal from '../components/OrderDetailModal.vue'
import DateRangePickerModal, { type DateRangeSelection } from '@/components/common/DateRangePickerModal.vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { getOrderTypeColor, getPaymentMethodColor } from '../utils'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { t } = useI18n()

const orderStore = useOrderStore()
const authStore = useAuthStore()
const { orders, isLoading } = storeToRefs(orderStore)

const filters = reactive<OrderFilterParams>({
  search: '',
  order_type: '',
  payment_method: '',
})

const pagination = reactive({
  current: 1,
  pageSize: 10,
  total: 0,
})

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

const isDetailVisible = ref<boolean>(false)
const selectedOrder = ref<Order | null>(null)

let debounceTimer: ReturnType<typeof setTimeout> | null = null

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

const paymentLabelMap = computed<Record<OrderPaymentMethod, string>>(() => ({
  cash: t('order.paymentCash'),
  transfer: t('order.paymentTransfer'),
  card: t('order.paymentCard'),
  qr: t('order.paymentQr'),
  debt: t('order.paymentDebt'),
}))

function formatPaymentMethod(method: OrderPaymentMethod): string {
  return paymentLabelMap.value[method] || method
}

async function loadData() {
  try {
    const res = await orderStore.fetchOrders({
      search: filters.search ? filters.search.trim() : undefined,
      order_type: filters.order_type || undefined,
      payment_method: filters.payment_method || undefined,
      start_date: selectedStartDate.value,
      end_date: selectedEndDate.value,
      page: pagination.current,
      per_page: pagination.pageSize,
    })
    pagination.total = res.total
    pagination.current = res.current_page
    pagination.pageSize = res.per_page || pagination.pageSize
  } catch (err: any) {
    toast.error(err.message || t('order.loadError'))
  }
}

function handleSearchInput() {
  if (debounceTimer) {
    clearTimeout(debounceTimer)
  }
  debounceTimer = setTimeout(() => {
    pagination.current = 1
    loadData()
  }, 350)
}

function handleFilterChange() {
  pagination.current = 1
  loadData()
}

function handleDateRangeApply(payload: DateRangeSelection) {
  selectedStartDate.value = payload.startDate
  selectedEndDate.value = payload.endDate
  selectedPresetKey.value = payload.presetKey
  pagination.current = 1
  loadData()
}

function handlePageChange(page: number, pageSize: number) {
  pagination.current = page
  pagination.pageSize = pageSize
  loadData()
}

function openDetailModal(record: Order) {
  selectedOrder.value = record
  isDetailVisible.value = true
}

function goToPos() {
  router.push('/admin/pos')
}

async function openDetailFromQuery() {
  const rawId = route.query.order_id
  if (!rawId) return

  const targetId = Number(rawId)
  if (!Number.isFinite(targetId) || targetId <= 0) return

  let target = orders.value.find((o) => o.id === targetId) || null
  if (!target) {
    try {
      target = await orderService.getOrder(targetId)
    } catch {
      target = null
    }
  }

  if (target) {
    openDetailModal(target)
  }

  const nextQuery = { ...route.query }
  delete nextQuery.order_id
  router.replace({ query: nextQuery })
}

onMounted(async () => {
  await loadData()
  await openDetailFromQuery()
})
</script>

<template>
  <div class="w-full space-y-3 sm:space-y-4">
    <!-- Unified Responsive Toolbar (Search + Filters + POS Button) -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3.5 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-2 sm:gap-3">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-2.5 flex-1 min-w-0">
        <!-- Mobile Row 1: Search + Create POS Order Button inline -->
        <div class="flex items-center gap-2 flex-1 min-w-0 sm:max-w-xs md:max-w-sm">
          <a-input
            v-model:value="filters.search"
            :placeholder="t('order.searchPlaceholder')"
            allow-clear
            size="middle"
            class="flex-1 min-w-0 !rounded-lg !text-sm !bg-slate-50/70 hover:!bg-white focus:!bg-white transition-colors"
            @input="handleSearchInput"
            @change="handleSearchInput"
          >
            <template #prefix><SearchOutlined class="text-slate-400 text-sm" /></template>
          </a-input>

          <button
            type="button"
            @click="goToPos"
            class="md:hidden inline-flex items-center justify-center gap-1 px-3 h-8 rounded-lg bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0"
          >
            <PlusOutlined class="text-xs text-white" />
            <span class="text-white leading-none">{{ t('order.createPosShort') }}</span>
          </button>
        </div>

        <!-- Mobile Row 2 / Tablet+ Inline: 2 Selects + Date Picker -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0 flex-wrap">
          <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
            <a-select
              v-model:value="filters.order_type"
              :placeholder="t('order.filterType')"
              class="w-full sm:w-36 !rounded-lg !text-sm"
              allow-clear
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('order.allTypes') }}</a-select-option>
              <a-select-option value="pos">{{ t('order.typePos') }}</a-select-option>
              <a-select-option value="online">{{ t('order.typeOnline') }}</a-select-option>
            </a-select>

            <a-select
              v-model:value="filters.payment_method"
              :placeholder="t('order.filterPayment')"
              class="w-full sm:w-44 !rounded-lg !text-sm"
              allow-clear
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('order.allPayments') }}</a-select-option>
              <a-select-option value="cash">{{ t('order.paymentCash') }}</a-select-option>
              <a-select-option value="transfer">{{ t('order.paymentTransfer') }}</a-select-option>
              <a-select-option value="card">{{ t('order.paymentCard') }}</a-select-option>
              <a-select-option value="qr">{{ t('order.paymentQr') }}</a-select-option>
              <a-select-option value="debt">{{ t('order.paymentDebt') }}</a-select-option>
            </a-select>
          </div>

          <a-button
            v-if="!authStore.isStaff"
            :loading="isLoading"
            @click="isDateModalOpen = true"
            class="!flex !items-center !justify-center sm:!justify-start !gap-1.5 sm:!gap-2 !rounded-lg !h-8 sm:!h-8 !px-2.5 sm:!px-3 !border-slate-200 hover:!border-sky-400 hover:!text-sky-600 text-xs sm:text-sm font-medium text-slate-700 bg-slate-50/70 w-full sm:w-auto"
          >
            <template #icon><CalendarOutlined class="text-sky-500" /></template>
            <span class="truncate">{{ dateRangeButtonLabel }}</span>
          </a-button>
          <span
            v-else
            class="inline-flex items-center justify-center gap-1.5 rounded-lg h-8 px-3 border border-sky-200 bg-sky-50 text-sky-700 text-xs sm:text-sm font-medium w-full sm:w-auto"
          >
            <CalendarOutlined class="text-sky-500" />
            <span>Hôm nay</span>
          </span>
        </div>
      </div>

      <!-- Desktop / Tablet Create POS Order Button -->
      <button
        type="button"
        @click="goToPos"
        class="hidden md:inline-flex items-center justify-center gap-1.5 px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0"
      >
        <PlusOutlined class="text-xs text-white" />
        <span class="text-white leading-none">{{ t('order.createPosBtn') }}</span>
      </button>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="orders.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty :description="t('order.emptyText')" />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="md:bg-white md:rounded-xl md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <!-- Desktop & Tablet Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">{{ t('order.colSTT') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colCode') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[160px]">{{ t('order.colCustomer') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colChannelCashier') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colItems') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colPayment') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colTotal') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('order.colCreatedAt') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-20">{{ t('order.colActions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(order, index) in orders"
              :key="order.id"
              class="hover:bg-slate-50/70 transition-colors cursor-pointer"
              @click="openDetailModal(order)"
            >
              <td class="px-4 py-3.5 text-slate-400 font-mono text-xs">
                {{ (pagination.current - 1) * pagination.pageSize + index + 1 }}
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ order.code }}
                </span>
              </td>

              <td class="px-4 py-3.5">
                <div class="font-semibold text-slate-800">
                  {{ order.customer_name || t('order.walkInCustomer') }}
                </div>
                <div v-if="order.customer_phone" class="text-xs text-slate-400 mt-0.5 flex items-center gap-1">
                  <PhoneOutlined class="text-[10px]" />
                  <span>{{ order.customer_phone }}</span>
                </div>
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <div class="flex items-center gap-1.5">
                  <a-tag :color="getOrderTypeColor(order.order_type)" class="!mr-0 !text-[11px] uppercase font-semibold">
                    {{ order.order_type === 'pos' ? t('order.typePos') : t('order.typeOnline') }}
                  </a-tag>
                  <span v-if="order.cashier_name" class="text-xs text-slate-600 font-medium truncate max-w-[130px]">
                    {{ order.cashier_name }}
                  </span>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap tabular-nums">
                <span class="text-xs font-semibold text-slate-700">
                  {{ order.total_items_formatted ?? '' }}
                </span>
                <span class="text-xs text-slate-400 ml-0.5">{{ t('order.itemsUnit') }}</span>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-tag :color="getPaymentMethodColor(order.payment_method)" class="!mr-0 !text-xs font-medium">
                  {{ formatPaymentMethod(order.payment_method) }}
                </a-tag>
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap tabular-nums">
                <div class="font-bold text-slate-800">{{ order.total_amount_formatted ?? '' }}</div>
                <div v-if="order.discount_amount > 0" class="text-[11px] text-rose-500">
                  -{{ order.discount_amount_formatted ?? '' }}
                </div>
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-500 tabular-nums">
                {{ order.created_at_formatted ?? '' }}
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                <a-tooltip :title="t('order.viewAction')">
                  <button
                    type="button"
                    @click="openDetailModal(order)"
                    class="w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                  >
                    <EyeOutlined />
                  </button>
                </a-tooltip>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Compact Card List -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="order in orders"
          :key="order.id"
          class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 hover:border-sky-300/80 transition-colors space-y-1.5 cursor-pointer"
          @click="openDetailModal(order)"
        >
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 min-w-0 flex-1">
              <span class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded shrink-0">
                {{ order.code }}
              </span>
              <a-tag :color="getOrderTypeColor(order.order_type)" class="!mr-0 !text-[10px] uppercase font-semibold shrink-0 !leading-tight !py-0">
                {{ order.order_type === 'pos' ? t('order.typePos') : t('order.typeOnline') }}
              </a-tag>
            </div>

            <a-tag :color="getPaymentMethodColor(order.payment_method)" class="!mr-0 !text-[10px] font-medium shrink-0 !leading-tight !py-0">
              {{ formatPaymentMethod(order.payment_method) }}
            </a-tag>
          </div>

          <div class="flex items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-1.5 min-w-0 truncate">
              <UserOutlined class="text-[11px] text-slate-400 shrink-0" />
              <span class="font-bold text-slate-800 truncate">
                {{ order.customer_name || t('order.walkInCustomer') }}
              </span>
              <span v-if="order.customer_phone" class="text-[11px] text-slate-500 shrink-0">
                • {{ order.customer_phone }}
              </span>
            </div>
            <span v-if="order.cashier_name" class="text-[11px] text-slate-400 truncate max-w-[100px] shrink-0">
              {{ order.cashier_name }}
            </span>
          </div>

          <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
            <div class="flex items-center gap-2 min-w-0 truncate">
              <span class="inline-flex items-center gap-1 text-slate-400 shrink-0">
                <ClockCircleOutlined class="text-[10px]" />
                {{ order.created_at_formatted ?? '' }}
              </span>
              <span class="text-slate-500 shrink-0">
                • {{ order.total_items_formatted ?? '' }} {{ t('order.itemsUnit') }}
              </span>
            </div>
            <strong class="text-xs text-sky-600 font-bold tabular-nums shrink-0">
              {{ order.total_amount_formatted ?? '' }}
            </strong>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-2.5 md:mt-0 bg-white rounded-xl border border-slate-200/90 md:border-0 md:border-t md:border-slate-100 md:rounded-none px-3 sm:px-4 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-2 md:bg-slate-50/50">
        <span class="text-xs text-slate-500">
          {{ t('order.totalCount', { count: pagination.total }) }}
        </span>
        <a-pagination
          v-model:current="pagination.current"
          v-model:pageSize="pagination.pageSize"
          :total="pagination.total"
          :show-size-changer="true"
          :page-size-options="['10', '20', '50']"
          size="small"
          @change="handlePageChange"
        />
      </div>
    </div>

    <!-- Order Detail Modal / Mobile Bottom Sheet -->
    <OrderDetailModal
      v-model:visible="isDetailVisible"
      :order="selectedOrder"
    />

    <!-- Date Range Picker Modal -->
    <DateRangePickerModal
      v-model:open="isDateModalOpen"
      :start-date="selectedStartDate"
      :end-date="selectedEndDate"
      :preset-key="selectedPresetKey"
      @apply="handleDateRangeApply"
    />
  </div>
</template>
