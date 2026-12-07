<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'
import {
  AlertOutlined,
  AppstoreAddOutlined,
  AppstoreOutlined,
  CloseCircleOutlined,
  DatabaseOutlined,
  DollarOutlined,
  EditOutlined,
  SearchOutlined,
  StopOutlined,
  WarningOutlined,
} from '@ant-design/icons-vue'
import { categoryService } from '@/features/admin/categories/services/categoryService'
import type { Category } from '@/features/admin/categories/types'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { optimizeImageUrl } from '@/utils/image'
import InventoryDetailDrawer from '../components/InventoryDetailDrawer.vue'
import InventoryThresholdModal from '../components/InventoryThresholdModal.vue'
import { inventoryService } from '../services/inventoryService'
import { useInventoryStore } from '../stores/inventoryStore'
import type { InventoryRecord, StockStatusFilter } from '../types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { t, locale } = useI18n()
const inventoryStore = useInventoryStore()
const { inventories, stats, isLoading } = storeToRefs(inventoryStore)

const categories = ref<Category[]>([])
const isThresholdModalOpen = ref(false)
const isDetailDrawerOpen = ref(false)
const selectedInventory = ref<InventoryRecord | null>(null)
const selectedDetailInventory = ref<InventoryRecord | null>(null)

const filters = reactive<{
  search: string
  category_id: number | undefined
  stock_status: StockStatusFilter
  is_active: '' | 'true' | 'false'
  sort_by: string
  sort_direction: 'asc' | 'desc'
}>({
  search: '',
  category_id: undefined,
  stock_status: '',
  is_active: '',
  sort_by: 'quantity',
  sort_direction: 'asc',
})

const pagination = reactive({
  current: 1,
  pageSize: 20,
  total: 0,
})

let searchDebounce: ReturnType<typeof setTimeout> | null = null

const categoryOptions = computed(() =>
  categories.value.map((c) => ({
    value: c.id,
    label: c.name,
  }))
)

const hasActiveFilters = computed(() => {
  return Boolean(
    filters.search.trim() ||
      filters.category_id !== undefined ||
      filters.stock_status !== '' ||
      filters.is_active !== '' ||
      filters.sort_by !== 'quantity' ||
      filters.sort_direction !== 'asc'
  )
})

function filterCategoryOption(input: string, option: { label?: string }) {
  return (option?.label || '').toLowerCase().includes(input.toLowerCase())
}

function getStockStatusInfo(record: InventoryRecord): {
  label: string
  color: string
  barClass: string
  key: StockStatusFilter
} {
  const qty = Number(record.quantity || 0)
  const min = Number(record.min_stock || 0)
  const max =
    record.max_stock !== null && record.max_stock !== undefined ? Number(record.max_stock) : null

  if (qty <= 0) {
    return { label: t('inventory.statusOutOfStock'), color: 'red', barClass: 'bg-rose-500', key: 'out_of_stock' }
  }
  if (qty <= min) {
    return { label: t('inventory.statusLowStock'), color: 'orange', barClass: 'bg-amber-500', key: 'low_stock' }
  }
  if (max !== null && qty > max) {
    return { label: t('inventory.statusOverStock'), color: 'purple', barClass: 'bg-purple-500', key: 'over_stock' }
  }
  return { label: t('inventory.statusInStock'), color: 'green', barClass: 'bg-emerald-500', key: 'in_stock' }
}

function getStockProgressPercent(record: InventoryRecord): number {
  const qty = Math.max(0, Number(record.quantity || 0))
  if (qty <= 0) return 0
  const max =
    record.max_stock !== null && record.max_stock !== undefined && Number(record.max_stock) > 0
      ? Number(record.max_stock)
      : Math.max(Number(record.min_stock || 5) * 3, qty)
  return Math.min(100, Math.round((qty / max) * 100))
}

const displayRows = computed(() => {
  // Depend on locale so formatted labels update when switching language
  void locale.value
  const offset = (pagination.current - 1) * pagination.pageSize

  return inventories.value.map((row, index) => {
    const statusInfo = getStockStatusInfo(row)
    const needRestock = statusInfo.key === 'low_stock' || statusInfo.key === 'out_of_stock'
    const qty = Number(row.quantity || 0)
    const min = Number(row.min_stock || 0)

    return {
      id: row.id,
      record: row,
      rowNumber: offset + index + 1,
      imageUrl: row.product?.image ? optimizeImageUrl(row.product.image, 120) : '',
      statusInfo,
      needRestock,
      progressPercent: getStockProgressPercent(row),
      secondaryUnitHint: row.secondary_unit_hint ?? null,
      quantityClass:
        qty <= 0 ? 'text-rose-600' : qty <= min ? 'text-amber-600' : 'text-slate-800',
      quantityFormatted: row.quantity_formatted ?? '',
      minStockFormatted: row.min_stock_formatted ?? '',
      maxStockFormatted: row.max_stock_formatted ?? '',
      costPriceFormatted: row.cost_price_formatted ?? '',
      sellingPriceFormatted: row.selling_price_formatted ?? '',
      stockValueFormatted: row.stock_value_formatted ?? '',
    }
  })
})

async function loadCategories() {
  try {
    const res = await categoryService.getCategories({ all: true })
    categories.value = res.data || []
  } catch {
    // Non-blocking
  }
}

async function loadData() {
  try {
    const res = await inventoryStore.fetchInventories({
      search: filters.search.trim() || undefined,
      category_id: filters.category_id ?? undefined,
      stock_status: filters.stock_status || undefined,
      is_active: filters.is_active === '' ? undefined : filters.is_active === 'true',
      sort_by: filters.sort_by,
      sort_direction: filters.sort_direction,
      page: pagination.current,
      per_page: pagination.pageSize,
    })
    pagination.total = res.total
    pagination.current = res.current_page
  } catch (error: any) {
    toast.error(error?.response?.data?.message || t('inventory.loadError'))
  }
}

function handleSearchInput() {
  if (searchDebounce) clearTimeout(searchDebounce)
  searchDebounce = setTimeout(() => {
    pagination.current = 1
    loadData()
  }, 300)
}

function handleFilterChange() {
  pagination.current = 1
  loadData()
}

function toggleStatusCardFilter(status: StockStatusFilter) {
  filters.stock_status = filters.stock_status === status ? '' : status
  pagination.current = 1
  loadData()
}

function handleSortChange(val: string) {
  const [by, dir] = val.split(':')
  filters.sort_by = by || 'quantity'
  filters.sort_direction = dir === 'desc' ? 'desc' : 'asc'
  pagination.current = 1
  loadData()
}

function resetFilters() {
  filters.search = ''
  filters.category_id = undefined
  filters.stock_status = ''
  filters.is_active = ''
  filters.sort_by = 'quantity'
  filters.sort_direction = 'asc'
  pagination.current = 1
  loadData()
}

function handlePageChange(page: number, pageSize: number) {
  pagination.current = page
  pagination.pageSize = pageSize
  loadData()
}

function openThresholdModal(record: InventoryRecord) {
  selectedInventory.value = record
  isThresholdModalOpen.value = true
}

function openDetailDrawer(record: InventoryRecord) {
  selectedDetailInventory.value = record
  isDetailDrawerOpen.value = true
}

function handleEditThresholdFromDrawer(record: InventoryRecord) {
  isDetailDrawerOpen.value = false
  openThresholdModal(record)
}

function isNeedRestock(record: InventoryRecord): boolean {
  const key = getStockStatusInfo(record).key
  return key === 'low_stock' || key === 'out_of_stock'
}

function goToQuickPurchase(record: InventoryRecord) {
  const productId = record.product_id || record.product?.id
  router.push({
    path: '/admin/purchases/create',
    query: productId ? { product_id: String(productId) } : undefined,
  })
}

function goToEditProduct(record: InventoryRecord) {
  const productId = record.product_id || record.product?.id
  router.push({
    path: '/admin/products',
    query: productId ? { edit_product_id: String(productId) } : undefined,
  })
}

async function openModalFromQuery() {
  const rawProductId = route.query.product_id
  if (!rawProductId) return

  const targetProductId = Number(rawProductId)
  if (!Number.isFinite(targetProductId) || targetProductId <= 0) return

  let target = inventories.value.find((item) => item.product_id === targetProductId) || null
  if (!target) {
    try {
      const res = await inventoryService.getInventories({ product_id: targetProductId, per_page: 1 })
      target = res.data[0] || null
    } catch {
      target = null
    }
  }

  if (target) {
    openThresholdModal(target)
  }

  const nextQuery = { ...route.query }
  delete nextQuery.product_id
  router.replace({ query: nextQuery })
}

onMounted(async () => {
  loadCategories()
  inventoryStore.fetchStats()
  await loadData()
  await openModalFromQuery()
})
</script>

<template>
  <div class="w-full space-y-3 sm:space-y-4">
    <!-- Quick Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2.5 sm:gap-3.5">
      <div
        @click="toggleStatusCardFilter('')"
        class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-shadow cursor-pointer flex flex-col justify-between"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              {{ t('inventory.totalSkus') }}
            </p>
            <div class="text-lg sm:text-2xl font-black text-slate-800 leading-none tabular-nums">
              {{ stats.total_skus_formatted ?? '' }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-sky-50 flex items-center justify-center text-sky-600 text-base sm:text-xl shadow-2xs shrink-0">
            <AppstoreOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span>{{ t('inventory.totalQuantityLabel') }}</span>
          <strong class="text-slate-700 tabular-nums">{{ stats.total_quantity_formatted ?? '' }}</strong>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-shadow flex flex-col justify-between">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              {{ t('inventory.stockValue') }}
            </p>
            <div class="text-lg sm:text-2xl font-black text-emerald-600 leading-none tabular-nums truncate">
              {{ stats.total_stock_value_formatted ?? '' }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 text-base sm:text-xl shadow-2xs shrink-0">
            <DollarOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">{{ t('inventory.costBasisHint') }}</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('low_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-shadow cursor-pointer flex flex-col justify-between"
        :class="
          filters.stock_status === 'low_stock'
            ? 'border-amber-400 ring-1 ring-amber-300 bg-amber-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              {{ t('inventory.lowStock') }}
            </p>
            <div class="text-lg sm:text-2xl font-black text-amber-600 leading-none tabular-nums">
              {{ stats.low_stock_count_formatted ?? '' }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 text-base sm:text-xl shadow-2xs shrink-0">
            <WarningOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">{{ t('inventory.lowStockHint') }}</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('out_of_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-shadow cursor-pointer flex flex-col justify-between"
        :class="
          filters.stock_status === 'out_of_stock'
            ? 'border-rose-400 ring-1 ring-rose-300 bg-rose-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              {{ t('inventory.outOfStock') }}
            </p>
            <div class="text-lg sm:text-2xl font-black text-rose-600 leading-none tabular-nums">
              {{ stats.out_of_stock_count_formatted ?? '' }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-rose-50 flex items-center justify-center text-rose-600 text-base sm:text-xl shadow-2xs shrink-0">
            <StopOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">{{ t('inventory.outOfStockHint') }}</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('over_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-shadow cursor-pointer flex flex-col justify-between col-span-2 lg:col-span-1"
        :class="
          filters.stock_status === 'over_stock'
            ? 'border-purple-400 ring-1 ring-purple-300 bg-purple-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              {{ t('inventory.overStock') }}
            </p>
            <div class="text-lg sm:text-2xl font-black text-purple-600 leading-none tabular-nums">
              {{ stats.over_stock_count_formatted ?? '' }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-purple-50 flex items-center justify-center text-purple-600 text-base sm:text-xl shadow-2xs shrink-0">
            <AlertOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">{{ t('inventory.overStockHint') }}</span>
        </div>
      </div>
    </div>

    <!-- Unified Responsive Toolbar -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3.5 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 sm:gap-3">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-2.5 flex-1 min-w-0 flex-wrap">
        <div class="flex items-center gap-2 flex-1 min-w-[200px] sm:max-w-xs">
          <a-input
            v-model:value="filters.search"
            :placeholder="t('inventory.searchPlaceholder')"
            allow-clear
            size="middle"
            class="flex-1 min-w-0 !rounded-lg !text-sm !bg-slate-50/70 hover:!bg-white focus:!bg-white transition-colors"
            @input="handleSearchInput"
            @change="handleSearchInput"
          >
            <template #prefix><SearchOutlined class="text-slate-400 text-sm" /></template>
          </a-input>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2 shrink-0 flex-wrap">
          <a-select
            v-model:value="filters.category_id"
            show-search
            allow-clear
            :placeholder="t('inventory.allCategories')"
            :options="categoryOptions"
            :filter-option="filterCategoryOption"
            class="w-full sm:w-44 !rounded-lg !text-sm"
            size="middle"
            @change="handleFilterChange"
          />

          <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
            <a-select
              v-model:value="filters.stock_status"
              :placeholder="t('inventory.stockStatusPlaceholder')"
              class="w-full sm:w-36 !rounded-lg !text-sm"
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('inventory.allStock') }}</a-select-option>
              <a-select-option value="in_stock">{{ t('inventory.statusInStock') }}</a-select-option>
              <a-select-option value="low_stock">{{ t('inventory.statusLowStockFull') }}</a-select-option>
              <a-select-option value="out_of_stock">{{ t('inventory.statusOutOfStock') }}</a-select-option>
              <a-select-option value="over_stock">{{ t('inventory.statusOverStock') }}</a-select-option>
            </a-select>

            <a-select
              v-model:value="filters.is_active"
              :placeholder="t('inventory.businessPlaceholder')"
              class="w-full sm:w-32 !rounded-lg !text-sm"
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">{{ t('inventory.allProducts') }}</a-select-option>
              <a-select-option value="true">{{ t('inventory.activeSelling') }}</a-select-option>
              <a-select-option value="false">{{ t('inventory.inactiveSelling') }}</a-select-option>
            </a-select>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <button
          v-if="hasActiveFilters"
          type="button"
          @click="resetFilters"
          class="inline-flex items-center gap-1 px-2.5 h-8 rounded-lg text-xs font-medium text-slate-600 hover:text-rose-600 bg-slate-100 hover:bg-rose-50 transition-colors cursor-pointer border-0 shrink-0"
        >
          <CloseCircleOutlined />
          <span>{{ t('inventory.clearFilter') }}</span>
        </button>

        <a-select
          :value="`${filters.sort_by}:${filters.sort_direction}`"
          class="w-full lg:w-44 !rounded-lg !text-sm"
          size="middle"
          @change="handleSortChange"
        >
          <a-select-option value="quantity:asc">{{ t('inventory.sortQtyAsc') }}</a-select-option>
          <a-select-option value="quantity:desc">{{ t('inventory.sortQtyDesc') }}</a-select-option>
          <a-select-option value="stock_value:desc">{{ t('inventory.sortValueDesc') }}</a-select-option>
          <a-select-option value="product_name:asc">{{ t('inventory.sortNameAsc') }}</a-select-option>
          <a-select-option value="updated_at:desc">{{ t('inventory.sortUpdatedDesc') }}</a-select-option>
        </a-select>
      </div>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="inventories.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty :description="t('inventory.emptyText')" />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="md:bg-white md:rounded-xl md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <!-- Desktop & Tablet Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">#</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[230px]">{{ t('inventory.colProduct') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colCategory') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap min-w-[155px]">{{ t('inventory.colStock') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colThresholds') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colCostPrice') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colSellingPrice') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colStockValue') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">{{ t('inventory.colStatus') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-28">{{ t('inventory.colActions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="item in displayRows"
              :key="item.id"
              v-memo="[item.id, item.quantityFormatted, item.minStockFormatted, item.maxStockFormatted, item.costPriceFormatted, item.sellingPriceFormatted, item.statusInfo.key, item.record.product?.is_active]"
              @click="openDetailDrawer(item.record)"
              class="hover:bg-slate-50/70 cursor-pointer"
              :class="item.record.product && !item.record.product.is_active ? 'opacity-70' : ''"
            >
              <td class="px-4 py-3.5 text-slate-400 font-mono text-xs">
                {{ item.rowNumber }}
              </td>

              <td class="px-4 py-3.5">
                <div class="flex items-center gap-3">
                  <img
                    v-if="item.imageUrl"
                    :src="item.imageUrl"
                    :alt="item.record.product?.name"
                    loading="lazy"
                    decoding="async"
                    class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0"
                  />
                  <div
                    v-else
                    class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0"
                  >
                    <DatabaseOutlined />
                  </div>
                  <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate max-w-[250px]" :title="item.record.product?.name || ''">
                      {{ item.record.product?.name || '' }}
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                      <span class="font-mono text-[11px] font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-1.5 py-0 rounded">
                        {{ item.record.product?.code }}
                      </span>
                      <span v-if="item.record.product?.base_unit?.barcode" class="text-[11px] text-slate-400 font-mono">
                        {{ item.record.product.base_unit.barcode }}
                      </span>
                      <a-tag
                        v-if="item.record.product && !item.record.product.is_active"
                        color="default"
                        class="!m-0 !text-[10px] !leading-4"
                      >
                        {{ t('inventory.inactiveSelling') }}
                      </a-tag>
                    </div>
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">
                {{ item.record.product?.category?.name || '' }}
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap">
                <div class="inline-flex flex-col items-end min-w-[110px]">
                  <div class="flex items-baseline gap-1">
                    <span class="font-bold text-sm" :class="item.quantityClass">
                      {{ item.quantityFormatted }}
                    </span>
                    <span class="text-xs text-slate-500">
                      {{ item.record.product?.base_unit?.unit?.name || '' }}
                    </span>
                  </div>
                  <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1">
                    <div
                      class="h-full rounded-full"
                      :class="item.statusInfo.barClass"
                      :style="{ width: `${item.progressPercent}%` }"
                    ></div>
                  </div>
                  <div v-if="item.secondaryUnitHint" class="text-[11px] text-slate-400 mt-1">
                    = {{ item.secondaryUnitHint }}
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                <button
                  type="button"
                  @click="openThresholdModal(item.record)"
                  class="inline-flex items-center gap-1.5 text-xs text-slate-600 hover:text-sky-600 bg-slate-50 hover:bg-sky-50 border border-slate-200/80 hover:border-sky-200 px-2.5 py-1 rounded-lg cursor-pointer"
                  :title="t('inventory.editThresholdTooltip')"
                >
                  <span>Min <strong>{{ item.minStockFormatted }}</strong></span>
                  <span class="text-slate-300">|</span>
                  <span>Max <strong>{{ item.maxStockFormatted }}</strong></span>
                </button>
              </td>

              <td class="px-4 py-3.5 text-right text-slate-700 whitespace-nowrap">
                {{ item.costPriceFormatted }}
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap" @click.stop>
                <button
                  type="button"
                  @click="goToEditProduct(item.record)"
                  class="font-semibold text-emerald-600 hover:text-emerald-700 underline bg-transparent border-0 p-0 cursor-pointer"
                  :title="t('inventory.editProductTooltip')"
                >
                  {{ item.sellingPriceFormatted }}
                </button>
              </td>

              <td class="px-4 py-3.5 text-right font-semibold text-sky-600 whitespace-nowrap">
                {{ item.stockValueFormatted }}
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-tag :color="item.statusInfo.color" class="!m-0">
                  {{ item.statusInfo.label }}
                </a-tag>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                <button
                  v-if="item.needRestock"
                  type="button"
                  @click="goToQuickPurchase(item.record)"
                  class="inline-flex items-center gap-1 px-2.5 h-7 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 hover:border-sky-600 text-xs font-semibold cursor-pointer"
                >
                  <AppstoreAddOutlined class="text-xs" />
                  <span>{{ t('inventory.quickPurchaseBtn') }}</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List (< md) -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="item in displayRows"
          :key="item.id"
          v-memo="[item.id, item.quantityFormatted, item.minStockFormatted, item.maxStockFormatted, item.costPriceFormatted, item.sellingPriceFormatted, item.statusInfo.key, item.record.product?.is_active]"
          class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 hover:border-sky-300/80 cursor-pointer space-y-2"
          :class="item.record.product && !item.record.product.is_active ? 'opacity-70' : ''"
          @click="openDetailDrawer(item.record)"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ item.record.product?.code }}
                </span>
                <a-tag :color="item.statusInfo.color" class="!m-0 !text-[11px]">
                  {{ item.statusInfo.label }}
                </a-tag>
              </div>
              <div class="font-semibold text-slate-800 truncate mt-1">
                {{ item.record.product?.name || '' }}
              </div>
              <div class="text-[11px] text-slate-400 mt-0.5">
                {{ item.record.product?.category?.name || '' }}
              </div>
            </div>

            <div class="text-right shrink-0">
              <div class="text-sm font-bold" :class="item.quantityClass">
                {{ item.quantityFormatted }} {{ item.record.product?.base_unit?.unit?.name || '' }}
              </div>
              <button
                type="button"
                @click.stop="goToEditProduct(item.record)"
                class="text-xs font-semibold text-emerald-600 underline mt-0.5 bg-transparent border-0 p-0 cursor-pointer block ml-auto"
              >
                {{ t('inventory.sellPrefix') }} {{ item.sellingPriceFormatted }}
              </button>
              <div class="text-[11px] text-slate-400">
                {{ t('inventory.costPrefix') }} {{ item.costPriceFormatted }}
              </div>
            </div>
          </div>

          <div class="space-y-1.5">
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
              <div
                class="h-full rounded-full"
                :class="item.statusInfo.barClass"
                :style="{ width: `${item.progressPercent}%` }"
              ></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 gap-2" @click.stop>
              <button
                type="button"
                @click="openThresholdModal(item.record)"
                class="text-slate-500 hover:text-sky-600 bg-transparent border-0 p-0 cursor-pointer text-[11px]"
              >
                Min: <strong>{{ item.minStockFormatted }}</strong> ·
                Max: <strong>{{ item.maxStockFormatted }}</strong>
              </button>
              <div class="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  @click="goToEditProduct(item.record)"
                  class="text-slate-600 hover:text-sky-600 font-medium inline-flex items-center gap-1 bg-transparent border-0 p-0 cursor-pointer"
                >
                  <EditOutlined /> {{ t('inventory.editProductShort') }}
                </button>
                <button
                  v-if="item.needRestock"
                  type="button"
                  @click="goToQuickPurchase(item.record)"
                  class="text-sky-600 font-semibold inline-flex items-center gap-1 bg-sky-50 px-2 py-0.5 rounded border border-sky-200 cursor-pointer"
                >
                  <AppstoreAddOutlined /> {{ t('inventory.quickPurchaseBtn') }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-2.5 md:mt-0 bg-white rounded-xl border border-slate-200/90 md:border-0 md:border-t md:border-slate-100 md:rounded-none px-3 sm:px-4 py-2.5 sm:py-3 flex flex-col sm:flex-row items-center justify-between gap-2.5 md:bg-slate-50/50">
        <span class="text-xs text-slate-500 text-center sm:text-left">
          {{ t('inventory.showingCount', { count: inventories.length, total: pagination.total }) }}
        </span>
        <a-pagination
          v-model:current="pagination.current"
          v-model:pageSize="pagination.pageSize"
          :total="pagination.total"
          :show-size-changer="true"
          :page-size-options="['10', '20', '50', '100']"
          size="small"
          class="!flex !flex-wrap !justify-center"
          @change="handlePageChange"
        />
      </div>
    </div>

    <!-- Detail Drawer -->
    <InventoryDetailDrawer
      v-model:open="isDetailDrawerOpen"
      :inventory="selectedDetailInventory"
      @edit-threshold="handleEditThresholdFromDrawer"
    />

    <!-- Threshold Modal -->
    <InventoryThresholdModal
      v-model:open="isThresholdModalOpen"
      :inventory="selectedInventory"
    />
  </div>
</template>
