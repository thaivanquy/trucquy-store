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
import { formatNumber, formatPrice } from '@/utils/format'
import InventoryDetailDrawer from '../components/InventoryDetailDrawer.vue'
import InventoryThresholdModal from '../components/InventoryThresholdModal.vue'
import { inventoryService } from '../services/inventoryService'
import { useInventoryStore } from '../stores/inventoryStore'
import type { InventoryRecord, StockStatusFilter } from '../types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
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
    return { label: 'Hết hàng', color: 'red', barClass: 'bg-rose-500', key: 'out_of_stock' }
  }
  if (qty <= min) {
    return { label: 'Sắp hết', color: 'orange', barClass: 'bg-amber-500', key: 'low_stock' }
  }
  if (max !== null && qty > max) {
    return { label: 'Vượt định mức', color: 'purple', barClass: 'bg-purple-500', key: 'over_stock' }
  }
  return { label: 'Còn hàng', color: 'green', barClass: 'bg-emerald-500', key: 'in_stock' }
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

function getSecondaryUnitHint(record: InventoryRecord): string | null {
  const qty = Number(record.quantity || 0)
  const units = record.product?.product_units || []
  const secondaryUnits = units
    .filter((u) => !u.is_base_unit && Number(u.conversion_rate) > 1)
    .sort((a, b) => Number(b.conversion_rate) - Number(a.conversion_rate))

  if (secondaryUnits.length === 0 || qty <= 0) return null

  let remaining = qty
  const parts: string[] = []
  let hasSecondary = false

  for (const u of secondaryUnits) {
    const rate = Number(u.conversion_rate)
    const count = Math.floor(remaining / rate)
    if (count > 0) {
      hasSecondary = true
      parts.push(`${formatNumber(count)} ${u.unit?.name || ''}`.trim())
      remaining = Math.round((remaining - count * rate) * 100) / 100
    }
  }

  if (!hasSecondary) return null

  if (remaining > 0) {
    const baseName = record.product?.base_unit?.unit?.name || ''
    parts.push(`${formatNumber(remaining)} ${baseName}`.trim())
  }

  return parts.join(', ')
}

function getStockValue(record: InventoryRecord): number {
  const qty = Math.max(0, Number(record.quantity || 0))
  const cost = Number(record.cost_price || 0)
  return qty * cost
}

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
    toast.error(error?.response?.data?.message || 'Không thể tải danh sách tồn kho.')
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
        class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-all cursor-pointer flex flex-col justify-between"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              Tổng mặt hàng
            </p>
            <div class="text-lg sm:text-2xl font-black text-slate-800 leading-none tabular-nums">
              {{ formatNumber(stats.total_skus) }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-sky-50 flex items-center justify-center text-sky-600 text-base sm:text-xl shadow-2xs shrink-0">
            <AppstoreOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span>Tổng số lượng:</span>
          <strong class="text-slate-700 tabular-nums">{{ formatNumber(stats.total_quantity) }}</strong>
        </div>
      </div>

      <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-all flex flex-col justify-between">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              Giá trị tồn kho
            </p>
            <div class="text-lg sm:text-2xl font-black text-emerald-600 leading-none tabular-nums truncate">
              {{ formatPrice(stats.total_stock_value) }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 text-base sm:text-xl shadow-2xs shrink-0">
            <DollarOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">Tính theo giá vốn</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('low_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-all cursor-pointer flex flex-col justify-between"
        :class="
          filters.stock_status === 'low_stock'
            ? 'border-amber-400 ring-1 ring-amber-300 bg-amber-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              Sắp hết hàng
            </p>
            <div class="text-lg sm:text-2xl font-black text-amber-600 leading-none tabular-nums">
              {{ formatNumber(stats.low_stock_count) }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-50 flex items-center justify-center text-amber-600 text-base sm:text-xl shadow-2xs shrink-0">
            <WarningOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">Tồn ≤ mức tối thiểu</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('out_of_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-all cursor-pointer flex flex-col justify-between"
        :class="
          filters.stock_status === 'out_of_stock'
            ? 'border-rose-400 ring-1 ring-rose-300 bg-rose-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              Hết hàng
            </p>
            <div class="text-lg sm:text-2xl font-black text-rose-600 leading-none tabular-nums">
              {{ formatNumber(stats.out_of_stock_count) }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-rose-50 flex items-center justify-center text-rose-600 text-base sm:text-xl shadow-2xs shrink-0">
            <StopOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">Số lượng tồn = 0</span>
        </div>
      </div>

      <div
        @click="toggleStatusCardFilter('over_stock')"
        class="bg-white rounded-2xl border p-3.5 sm:p-4 shadow-xs hover:shadow-md transition-all cursor-pointer flex flex-col justify-between col-span-2 lg:col-span-1"
        :class="
          filters.stock_status === 'over_stock'
            ? 'border-purple-400 ring-1 ring-purple-300 bg-purple-50/20'
            : 'border-slate-200/80'
        "
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1 truncate">
              Vượt định mức
            </p>
            <div class="text-lg sm:text-2xl font-black text-purple-600 leading-none tabular-nums">
              {{ formatNumber(stats.over_stock_count) }}
            </div>
          </div>
          <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-purple-50 flex items-center justify-center text-purple-600 text-base sm:text-xl shadow-2xs shrink-0">
            <AlertOutlined />
          </div>
        </div>
        <div class="flex items-center gap-1.5 mt-2.5 sm:mt-3 pt-2.5 border-t border-slate-100 text-[11px] sm:text-xs text-slate-500">
          <span class="truncate">Tồn &gt; mức tối đa</span>
        </div>
      </div>
    </div>

    <!-- Unified Responsive Toolbar -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3.5 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-2 sm:gap-3">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-2.5 flex-1 min-w-0 flex-wrap">
        <div class="flex items-center gap-2 flex-1 min-w-[200px] sm:max-w-xs">
          <a-input
            v-model:value="filters.search"
            placeholder="Tìm tên SP, mã SP, mã vạch..."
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
            placeholder="Tất cả danh mục"
            :options="categoryOptions"
            :filter-option="filterCategoryOption"
            class="w-full sm:w-44 !rounded-lg !text-sm"
            size="middle"
            @change="handleFilterChange"
          />

          <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
            <a-select
              v-model:value="filters.stock_status"
              placeholder="Trạng thái tồn"
              class="w-full sm:w-36 !rounded-lg !text-sm"
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">Tất cả tồn kho</a-select-option>
              <a-select-option value="in_stock">Còn hàng</a-select-option>
              <a-select-option value="low_stock">Sắp hết hàng</a-select-option>
              <a-select-option value="out_of_stock">Hết hàng</a-select-option>
              <a-select-option value="over_stock">Vượt định mức</a-select-option>
            </a-select>

            <a-select
              v-model:value="filters.is_active"
              placeholder="Kinh doanh"
              class="w-full sm:w-32 !rounded-lg !text-sm"
              size="middle"
              @change="handleFilterChange"
            >
              <a-select-option value="">Tất cả SP</a-select-option>
              <a-select-option value="true">Đang bán</a-select-option>
              <a-select-option value="false">Ngừng bán</a-select-option>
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
          <span>Xóa lọc</span>
        </button>

        <a-select
          :value="`${filters.sort_by}:${filters.sort_direction}`"
          class="w-full lg:w-44 !rounded-lg !text-sm"
          size="middle"
          @change="handleSortChange"
        >
          <a-select-option value="quantity:asc">Tồn tăng dần</a-select-option>
          <a-select-option value="quantity:desc">Tồn giảm dần</a-select-option>
          <a-select-option value="stock_value:desc">Giá trị cao nhất</a-select-option>
          <a-select-option value="product_name:asc">Tên A - Z</a-select-option>
          <a-select-option value="updated_at:desc">Mới cập nhật</a-select-option>
        </a-select>
      </div>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="inventories.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty description="Không có dữ liệu tồn kho phù hợp" />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
      <!-- Desktop & Tablet Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">#</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[230px]">Sản phẩm</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Danh mục</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap min-w-[155px]">Tồn kho</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Định mức (Min / Max)</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Giá vốn</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Giá bán</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Giá trị tồn</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap">Trạng thái</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-28">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(row, index) in inventories"
              :key="row.id"
              @click="openDetailDrawer(row)"
              class="hover:bg-slate-50/70 transition-colors cursor-pointer"
              :class="row.product && !row.product.is_active ? 'opacity-70' : ''"
            >
              <td class="px-4 py-3.5 text-slate-400 font-mono text-xs">
                {{ (pagination.current - 1) * pagination.pageSize + index + 1 }}
              </td>

              <td class="px-4 py-3.5">
                <div class="flex items-center gap-3">
                  <img
                    v-if="row.product?.image"
                    :src="row.product.image"
                    :alt="row.product?.name"
                    class="w-10 h-10 rounded-lg object-cover border border-slate-200 shrink-0"
                  />
                  <div
                    v-else
                    class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0"
                  >
                    <DatabaseOutlined />
                  </div>
                  <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate max-w-[250px]" :title="row.product?.name || ''">
                      {{ row.product?.name || '' }}
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                      <span class="font-mono text-[11px] font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-1.5 py-0 rounded">
                        {{ row.product?.code }}
                      </span>
                      <span v-if="row.product?.base_unit?.barcode" class="text-[11px] text-slate-400 font-mono">
                        {{ row.product.base_unit.barcode }}
                      </span>
                      <a-tag
                        v-if="row.product && !row.product.is_active"
                        color="default"
                        class="!m-0 !text-[10px] !leading-4"
                      >
                        Ngừng bán
                      </a-tag>
                    </div>
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">
                {{ row.product?.category?.name || '' }}
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap">
                <div class="inline-flex flex-col items-end min-w-[110px]">
                  <div class="flex items-baseline gap-1">
                    <span
                      class="font-bold text-sm"
                      :class="
                        row.quantity <= 0
                          ? 'text-rose-600'
                          : row.quantity <= row.min_stock
                            ? 'text-amber-600'
                            : 'text-slate-800'
                      "
                    >
                      {{ formatNumber(row.quantity) }}
                    </span>
                    <span class="text-xs text-slate-500">
                      {{ row.product?.base_unit?.unit?.name || '' }}
                    </span>
                  </div>
                  <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1">
                    <div
                      class="h-full rounded-full transition-all duration-300"
                      :class="getStockStatusInfo(row).barClass"
                      :style="{ width: `${getStockProgressPercent(row)}%` }"
                    ></div>
                  </div>
                  <div v-if="getSecondaryUnitHint(row)" class="text-[11px] text-slate-400 mt-1">
                    = {{ getSecondaryUnitHint(row) }}
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                <button
                  type="button"
                  @click="openThresholdModal(row)"
                  class="inline-flex items-center gap-1.5 text-xs text-slate-600 hover:text-sky-600 bg-slate-50 hover:bg-sky-50 border border-slate-200/80 hover:border-sky-200 px-2.5 py-1 rounded-lg transition-colors cursor-pointer"
                  title="Bấm để chỉnh định mức"
                >
                  <span>Min <strong>{{ formatNumber(row.min_stock) }}</strong></span>
                  <span class="text-slate-300">|</span>
                  <span>
                    Max
                    <strong>
                      {{ row.max_stock !== null && row.max_stock !== undefined ? formatNumber(row.max_stock) : '∞' }}
                    </strong>
                  </span>
                </button>
              </td>

              <td class="px-4 py-3.5 text-right text-slate-700 whitespace-nowrap">
                {{ formatPrice(row.cost_price) }}
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap" @click.stop>
                <button
                  type="button"
                  @click="goToEditProduct(row)"
                  class="font-semibold text-emerald-600 hover:text-emerald-700 underline bg-transparent border-0 p-0 cursor-pointer"
                  title="Chỉnh sửa sản phẩm"
                >
                  {{ formatPrice(row.product?.base_unit?.selling_price ?? 0) }}
                </button>
              </td>

              <td class="px-4 py-3.5 text-right font-semibold text-sky-600 whitespace-nowrap">
                {{ formatPrice(getStockValue(row)) }}
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-tag :color="getStockStatusInfo(row).color" class="!m-0">
                  {{ getStockStatusInfo(row).label }}
                </a-tag>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                <button
                  v-if="isNeedRestock(row)"
                  type="button"
                  @click="goToQuickPurchase(row)"
                  class="inline-flex items-center gap-1 px-2.5 h-7 rounded-lg bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 hover:border-sky-600 text-xs font-semibold transition-colors cursor-pointer"
                >
                  <AppstoreAddOutlined class="text-xs" />
                  <span>Nhập hàng</span>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card List (< md) -->
      <div class="md:hidden divide-y divide-slate-100">
        <div
          v-for="row in inventories"
          :key="row.id"
          class="p-3.5 hover:bg-slate-50/70 transition-colors cursor-pointer space-y-2"
          :class="row.product && !row.product.is_active ? 'opacity-70' : ''"
          @click="openDetailDrawer(row)"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ row.product?.code }}
                </span>
                <a-tag :color="getStockStatusInfo(row).color" class="!m-0 !text-[11px]">
                  {{ getStockStatusInfo(row).label }}
                </a-tag>
              </div>
              <div class="font-semibold text-slate-800 truncate mt-1">
                {{ row.product?.name || '' }}
              </div>
              <div class="text-[11px] text-slate-400 mt-0.5">
                {{ row.product?.category?.name || '' }}
              </div>
            </div>

            <div class="text-right shrink-0">
              <div
                class="text-sm font-bold"
                :class="
                  row.quantity <= 0
                    ? 'text-rose-600'
                    : row.quantity <= row.min_stock
                      ? 'text-amber-600'
                      : 'text-slate-800'
                "
              >
                {{ formatNumber(row.quantity) }} {{ row.product?.base_unit?.unit?.name || '' }}
              </div>
              <button
                type="button"
                @click.stop="goToEditProduct(row)"
                class="text-xs font-semibold text-emerald-600 underline mt-0.5 bg-transparent border-0 p-0 cursor-pointer block ml-auto"
              >
                Bán: {{ formatPrice(row.product?.base_unit?.selling_price ?? 0) }}
              </button>
              <div class="text-[11px] text-slate-400">
                Vốn: {{ formatPrice(row.cost_price) }}
              </div>
            </div>
          </div>

          <div class="space-y-1.5">
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
              <div
                class="h-full rounded-full transition-all duration-300"
                :class="getStockStatusInfo(row).barClass"
                :style="{ width: `${getStockProgressPercent(row)}%` }"
              ></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-slate-500 gap-2" @click.stop>
              <button
                type="button"
                @click="openThresholdModal(row)"
                class="text-slate-500 hover:text-sky-600 bg-transparent border-0 p-0 cursor-pointer text-[11px]"
              >
                Min: <strong>{{ formatNumber(row.min_stock) }}</strong> ·
                Max: <strong>{{ row.max_stock !== null && row.max_stock !== undefined ? formatNumber(row.max_stock) : '∞' }}</strong>
              </button>
              <div class="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  @click="goToEditProduct(row)"
                  class="text-slate-600 hover:text-sky-600 font-medium inline-flex items-center gap-1 bg-transparent border-0 p-0 cursor-pointer"
                >
                  <EditOutlined /> Sửa SP
                </button>
                <button
                  v-if="isNeedRestock(row)"
                  type="button"
                  @click="goToQuickPurchase(row)"
                  class="text-sky-600 font-semibold inline-flex items-center gap-1 bg-sky-50 px-2 py-0.5 rounded border border-sky-200 cursor-pointer"
                >
                  <AppstoreAddOutlined /> Nhập hàng
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="px-3 sm:px-4 py-2.5 sm:py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
        <span class="text-xs text-slate-500">
          Hiển thị {{ formatNumber(inventories.length) }} / {{ formatNumber(pagination.total) }} mặt hàng
        </span>
        <a-pagination
          v-model:current="pagination.current"
          v-model:pageSize="pagination.pageSize"
          :total="pagination.total"
          :show-size-changer="true"
          :page-size-options="['10', '20', '50', '100']"
          size="small"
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
