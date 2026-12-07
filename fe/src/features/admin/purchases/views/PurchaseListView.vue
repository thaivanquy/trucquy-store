<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import {
  CalendarOutlined,
  ClockCircleOutlined,
  EyeOutlined,
  PlusOutlined,
  SearchOutlined,
  ShopOutlined,
} from '@ant-design/icons-vue'
import DateRangePickerModal, { type DateRangeSelection } from '@/components/common/DateRangePickerModal.vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import PurchaseDetailModal from '../components/PurchaseDetailModal.vue'
import { purchaseService } from '../services/purchaseService'
import { usePurchaseStore } from '../stores/purchaseStore'
import type { Purchase, PurchasePaymentMethod, PurchaseStatus } from '../types'
import {
  getPurchasePaymentLabel,
  getPurchaseStatusColor,
  getPurchaseStatusLabel,
} from '../utils'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { t } = useI18n()

const purchaseStore = usePurchaseStore()
const { isLoading, suppliers } = storeToRefs(purchaseStore)

const items = ref<Purchase[]>([])
const filters = reactive<{
  search: string
  status: PurchaseStatus | ''
  payment_method: PurchasePaymentMethod | ''
  supplier_id: number | undefined
}>({
  search: '',
  status: '',
  payment_method: '',
  supplier_id: undefined,
})

const pagination = reactive({
  current: 1,
  pageSize: 15,
  total: 0,
})

function getTodayYmd(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

function getMonthStartYmd(): string {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`
}

function formatShortDate(ymd: string): string {
  const parts = ymd.split('-')
  if (parts.length !== 3) return ymd
  return `${parts[2]}-${parts[1]}-${parts[0]}`
}

const selectedStartDate = ref<string>(getMonthStartYmd())
const selectedEndDate = ref<string>(getTodayYmd())
const selectedPresetKey = ref<string | undefined>('this_month')
const isDateModalOpen = ref(false)

const isDetailVisible = ref(false)
const selectedPurchase = ref<Purchase | null>(null)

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
  const rangeText =
    selectedStartDate.value === selectedEndDate.value ? startLabel : `${startLabel} - ${endLabel}`

  if (selectedPresetKey.value && presetLabels.value[selectedPresetKey.value]) {
    return `${presetLabels.value[selectedPresetKey.value]} (${rangeText})`
  }
  return rangeText
})

const supplierOptions = computed(() =>
  suppliers.value.map((s) => ({
    value: s.id,
    label: s.name,
  }))
)

function filterSupplierOption(input: string, option: { label?: string }) {
  return (option?.label || '').toLowerCase().includes(input.toLowerCase())
}

async function loadData() {
  try {
    const res = await purchaseStore.fetchPurchases({
      search: filters.search ? filters.search.trim() : undefined,
      status: filters.status || undefined,
      payment_method: filters.payment_method || undefined,
      supplier_id: filters.supplier_id || undefined,
      start_date: selectedStartDate.value,
      end_date: selectedEndDate.value,
      page: pagination.current,
      per_page: pagination.pageSize,
    })
    items.value = res.data
    pagination.total = res.total
    pagination.current = res.current_page
    pagination.pageSize = res.per_page || pagination.pageSize
  } catch {
    toast.error('Không thể tải danh sách phiếu nhập kho')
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

function openDetailModal(record: Purchase) {
  selectedPurchase.value = record
  isDetailVisible.value = true
}

function handlePurchaseUpdated(updated: Purchase) {
  selectedPurchase.value = updated
  loadData()
}

function goToCreate() {
  router.push('/admin/purchases/create')
}

async function openDetailFromQuery() {
  const rawId = route.query.purchase_id
  if (!rawId) return

  const targetId = Number(rawId)
  if (!Number.isFinite(targetId) || targetId <= 0) return

  let target = items.value.find((p) => p.id === targetId) || null
  if (!target) {
    try {
      target = await purchaseService.getPurchase(targetId)
    } catch {
      target = null
    }
  }

  if (target) {
    openDetailModal(target)
  }

  const nextQuery = { ...route.query }
  delete nextQuery.purchase_id
  router.replace({ query: nextQuery })
}

onMounted(async () => {
  purchaseStore.fetchSuppliers().catch(() => {})
  await loadData()
  await openDetailFromQuery()
})
</script>

<template>
  <div class="w-full space-y-3 sm:space-y-4">
    <!-- Unified Responsive Toolbar -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3.5 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 sm:gap-3">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-2.5 flex-1 min-w-0 flex-wrap">
        <!-- Mobile Row 1: Search + Create Button inline -->
        <div class="flex items-center gap-2 flex-1 min-w-[200px] sm:max-w-xs">
          <a-input
            v-model:value="filters.search"
            :placeholder="t('purchase.searchPlaceholder')"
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
            @click="goToCreate"
            class="lg:hidden inline-flex items-center justify-center gap-1 px-3 h-8 rounded-lg bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0 border-0"
          >
            <PlusOutlined class="text-xs text-white" />
            <span class="text-white leading-none">{{ t('purchase.createQuickBtn') }}</span>
          </button>
        </div>

        <!-- Filters -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0 flex-wrap">
          <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
            <a-select
              v-model:value="filters.status"
              :placeholder="t('purchase.statusPlaceholder')"
              class="w-full sm:w-36 !rounded-lg !text-sm"
              allow-clear
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('purchase.allStatuses') }}</a-select-option>
              <a-select-option value="completed">{{ t('purchase.statusCompleted') }}</a-select-option>
              <a-select-option value="draft">{{ t('purchase.statusDraft') }}</a-select-option>
              <a-select-option value="cancelled">{{ t('purchase.statusCancelled') }}</a-select-option>
            </a-select>

            <a-select
              v-model:value="filters.payment_method"
              :placeholder="t('purchase.paymentPlaceholder')"
              class="w-full sm:w-40 !rounded-lg !text-sm"
              allow-clear
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('purchase.allPayments') }}</a-select-option>
              <a-select-option value="cash">{{ t('purchase.paymentCash') }}</a-select-option>
              <a-select-option value="transfer">{{ t('purchase.paymentTransfer') }}</a-select-option>
              <a-select-option value="card">{{ t('purchase.paymentCard') }}</a-select-option>
              <a-select-option value="debt">{{ t('purchase.paymentDebt') }}</a-select-option>
            </a-select>
          </div>

          <a-select
            v-model:value="filters.supplier_id"
            show-search
            allow-clear
            :placeholder="t('purchase.supplierPlaceholder')"
            :options="supplierOptions"
            :filter-option="filterSupplierOption"
            class="w-full sm:w-44 !rounded-lg !text-sm"
            size="middle"
            @change="handleFilterChange"
          />

          <a-button
            :loading="isLoading"
            @click="isDateModalOpen = true"
            class="!flex !items-center !justify-center sm:!justify-start !gap-1.5 sm:!gap-2 !rounded-lg !h-8 !px-2.5 sm:!px-3 !border-slate-200 hover:!border-sky-400 hover:!text-sky-600 text-xs sm:text-sm font-medium text-slate-700 bg-slate-50/70 w-full sm:w-auto"
          >
            <template #icon><CalendarOutlined class="text-sky-500" /></template>
            <span class="truncate">{{ dateRangeButtonLabel }}</span>
          </a-button>
        </div>
      </div>

      <!-- Desktop Create Button -->
      <button
        type="button"
        @click="goToCreate"
        class="hidden lg:inline-flex items-center justify-center gap-1.5 px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0 border-0"
      >
        <PlusOutlined class="text-xs text-white" />
        <span class="text-white leading-none">{{ t('purchase.createBtn') }}</span>
      </button>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="items.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty :description="t('purchase.emptyHistory')" />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="md:bg-white md:rounded-xl md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <!-- Desktop & Tablet Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">#</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colCode') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[160px]">{{ t('purchase.colSupplier') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colStatus') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colQty') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colPayment') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colTotal') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('purchase.colDate') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-20">{{ t('purchase.colDetail') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(row, index) in items"
              :key="row.id"
              class="hover:bg-slate-50/70 transition-colors cursor-pointer"
              @click="openDetailModal(row)"
            >
              <td class="px-4 py-3.5 text-slate-400 font-mono text-xs">
                {{ (pagination.current - 1) * pagination.pageSize + index + 1 }}
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ row.code }}
                </span>
              </td>

              <td class="px-4 py-3.5">
                <div class="font-medium text-slate-800 truncate max-w-[200px]">{{ row.supplier_name || '' }}</div>
                <div v-if="row.supplier_phone" class="text-xs text-slate-400">{{ row.supplier_phone }}</div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-tag :color="getPurchaseStatusColor(row.status)" class="!m-0">
                  {{ getPurchaseStatusLabel(row.status) }}
                </a-tag>
              </td>

              <td class="px-4 py-3.5 text-center font-semibold text-slate-700 whitespace-nowrap">
                {{ row.total_items_formatted ?? '' }}
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <span class="text-xs font-medium text-slate-600">{{ getPurchasePaymentLabel(row.payment_method) }}</span>
                <div v-if="row.debt_amount > 0" class="text-[11px] text-amber-600 font-semibold">
                  {{ t('purchase.debtPrefix') }} {{ row.debt_amount_formatted ?? '' }}
                </div>
              </td>

              <td class="px-4 py-3.5 text-right font-bold text-sky-600 whitespace-nowrap">
                {{ row.total_amount_formatted ?? '' }}
              </td>

              <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                {{ row.purchased_at_formatted ?? row.created_at_formatted ?? '' }}
              </td>

              <td class="px-4 py-3.5 text-center" @click.stop="openDetailModal(row)">
                <a-button type="text" size="small" class="!text-sky-600 hover:!bg-sky-50">
                  <template #icon><EyeOutlined /></template>
                </a-button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List (< md) -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="row in items"
          :key="row.id"
          class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 hover:border-sky-300/80 active:bg-slate-50 transition-colors cursor-pointer"
          @click="openDetailModal(row)"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ row.code }}
                </span>
                <a-tag :color="getPurchaseStatusColor(row.status)" class="!m-0 !text-[11px]">
                  {{ getPurchaseStatusLabel(row.status) }}
                </a-tag>
              </div>

              <div v-if="row.supplier_name" class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 mt-1.5">
                <ShopOutlined class="text-slate-400" />
                <span class="truncate">{{ row.supplier_name }}</span>
              </div>
              <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-1">
                <span class="flex items-center gap-1">
                  <ClockCircleOutlined />
                  {{ row.purchased_at_formatted ?? row.created_at_formatted ?? '' }}
                </span>
                <span>• {{ row.total_items_formatted ?? '' }} SL</span>
              </div>
            </div>

            <div class="text-right shrink-0">
              <div class="text-sm font-bold text-sky-600">{{ row.total_amount_formatted ?? '' }}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">{{ getPurchasePaymentLabel(row.payment_method) }}</div>
              <div v-if="row.debt_amount > 0" class="text-[11px] text-amber-600 font-semibold">
                {{ t('purchase.debtPrefix') }} {{ row.debt_amount_formatted ?? '' }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div
        v-if="pagination.total > pagination.pageSize"
        class="mt-2.5 md:mt-0 bg-white rounded-xl border border-slate-200/90 md:border-0 md:border-t md:border-slate-100 md:rounded-none px-4 py-3 flex justify-end md:bg-slate-50/40"
      >
        <a-pagination
          v-model:current="pagination.current"
          v-model:pageSize="pagination.pageSize"
          :total="pagination.total"
          show-size-changer
          size="small"
          @change="handlePageChange"
        />
      </div>
    </div>

    <!-- Date Range Picker Modal -->
    <DateRangePickerModal
      v-model:open="isDateModalOpen"
      :start-date="selectedStartDate"
      :end-date="selectedEndDate"
      :preset-key="selectedPresetKey"
      @apply="handleDateRangeApply"
    />

    <!-- Purchase Detail Modal -->
    <PurchaseDetailModal
      v-model:visible="isDetailVisible"
      :purchase="selectedPurchase"
      @updated="handlePurchaseUpdated"
    />
  </div>
</template>
