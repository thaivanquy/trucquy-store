<script setup lang="ts">
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  AppstoreAddOutlined,
  DatabaseOutlined,
  EditOutlined,
  PhoneOutlined,
  ShopOutlined,
  ShoppingCartOutlined,
  SwapOutlined,
} from '@ant-design/icons-vue'
import { formatNumber, formatPrice } from '@/utils/format'
import { inventoryService } from '../services/inventoryService'
import type { InventoryDetailResponse, InventoryRecord } from '../types'

const props = defineProps<{
  open: boolean
  inventory: InventoryRecord | null
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'edit-threshold', inventory: InventoryRecord): void
}>()

const router = useRouter()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const drawerWidth = computed(() => {
  if (isMobile.value) return '100%'
  if (breakpoints.smaller('lg').value) return '80%'
  return 600
})

const isLoading = ref(false)
const detail = ref<InventoryDetailResponse | null>(null)

const currentInventory = computed(() => detail.value?.inventory || props.inventory)
const product = computed(() => currentInventory.value?.product || null)
const baseUnitName = computed(() => product.value?.base_unit?.unit?.name || '')

const sortedUnits = computed(() => {
  const units = product.value?.product_units || []
  return [...units].sort((a, b) => {
    if (a.is_base_unit && !b.is_base_unit) return -1
    if (!a.is_base_unit && b.is_base_unit) return 1
    return Number(a.conversion_rate) - Number(b.conversion_rate)
  })
})

const suppliers = computed(() => {
  const list = product.value?.product_suppliers || []
  return [...list].sort((a, b) => (a.is_default === b.is_default ? 0 : a.is_default ? -1 : 1))
})

const stockStatus = computed(() => {
  const inv = currentInventory.value
  if (!inv) return { label: '', color: 'default' }
  const qty = Number(inv.quantity || 0)
  const min = Number(inv.min_stock || 0)
  const max = inv.max_stock !== null && inv.max_stock !== undefined ? Number(inv.max_stock) : null

  if (qty <= 0) return { label: 'Hết hàng', color: 'red' }
  if (qty <= min) return { label: 'Sắp hết', color: 'orange' }
  if (max !== null && qty > max) return { label: 'Vượt định mức', color: 'purple' }
  return { label: 'Còn hàng', color: 'green' }
})

function formatDateTime(val?: string | null): string {
  if (!val) return ''
  const d = new Date(val)
  if (Number.isNaN(d.getTime())) return val
  const hh = String(d.getHours()).padStart(2, '0')
  const mm = String(d.getMinutes()).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  const mo = String(d.getMonth() + 1).padStart(2, '0')
  const yyyy = d.getFullYear()
  return `${hh}:${mm} ${dd}-${mo}-${yyyy}`
}

function getConvertedStockText(rate: number, unitName = ''): string {
  const qty = Number(currentInventory.value?.quantity || 0)
  if (qty <= 0 || rate <= 0) return '0'
  if (rate <= 1) return `${formatNumber(qty)} ${baseUnitName.value}`.trim()

  const whole = Math.floor(qty / rate)
  const remainder = Math.round((qty - whole * rate) * 100) / 100

  if (whole <= 0) {
    return `0 ${unitName}`.trim()
  }
  if (remainder > 0) {
    return `${formatNumber(whole)} ${unitName} + ${formatNumber(remainder)} ${baseUnitName.value}`.trim()
  }
  return `${formatNumber(whole)} ${unitName}`.trim()
}

async function fetchDetail(id: number) {
  isLoading.value = true
  try {
    detail.value = await inventoryService.getInventoryDetail(id)
  } catch {
    detail.value = null
  } finally {
    isLoading.value = false
  }
}

watch(
  () => [props.open, props.inventory?.id] as const,
  ([isOpen, id]) => {
    if (isOpen && id) {
      fetchDetail(id)
    } else if (!isOpen) {
      detail.value = null
    }
  },
  { immediate: true }
)

function handleClose() {
  emit('update:open', false)
}

function goToPurchase() {
  const productId = product.value?.id
  handleClose()
  router.push({
    path: '/admin/purchases/create',
    query: productId ? { product_id: String(productId) } : undefined,
  })
}

function goToEditProduct() {
  const productId = product.value?.id
  handleClose()
  router.push({
    path: '/admin/products',
    query: productId ? { edit_product_id: String(productId) } : undefined,
  })
}

function handleOpenThreshold() {
  if (!currentInventory.value) return
  emit('edit-threshold', currentInventory.value)
}

function goToPurchaseDetail(purchaseId: number) {
  handleClose()
  router.push({
    path: '/admin/purchases',
    query: { purchase_id: String(purchaseId) },
  })
}

function goToOrderDetail(orderId: number) {
  handleClose()
  router.push({
    path: '/admin/orders',
    query: { order_id: String(orderId) },
  })
}
</script>

<template>
  <a-drawer
    :open="open"
    :placement="isMobile ? 'bottom' : 'right'"
    :width="isMobile ? undefined : drawerWidth"
    :height="isMobile ? '88vh' : undefined"
    :closable="false"
    :mask-closable="true"
    destroy-on-close
    :z-index="1050"
    :body-style="{ padding: 0, height: '100%', display: 'flex', flexDirection: 'column' }"
    :content-wrapper-style="
      isMobile
        ? { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }
        : undefined
    "
    :header-style="{ display: 'none' }"
    :footer-style="{ display: 'none' }"
    @close="handleClose"
  >
    <div class="bg-slate-50 flex flex-col h-full">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <!-- Header -->
      <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-white shrink-0">
        <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate !mb-0">
          Chi tiết tồn kho
        </h3>
        <AppCloseButton @click="handleClose" />
      </div>

      <!-- Body -->
      <div class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4">
        <div v-if="isLoading" class="py-12 flex justify-center bg-white rounded-2xl border border-slate-200/90">
          <a-spin />
        </div>

        <template v-else-if="currentInventory">
          <!-- Product Summary Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-3">
            <div class="flex items-start gap-3">
              <img
                v-if="product?.image"
                :src="product.image"
                :alt="product.name"
                class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0"
              />
              <div
                v-else
                class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0"
              >
                <DatabaseOutlined class="text-xl" />
              </div>

              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                  <div class="font-bold text-slate-900 text-sm sm:text-base leading-snug">
                    {{ product?.name || '' }}
                  </div>
                  <a-tag :color="stockStatus.color" class="!m-0 shrink-0">{{ stockStatus.label }}</a-tag>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 mt-1 text-xs text-slate-500">
                  <span
                    v-if="product?.code"
                    class="font-mono font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-1.5 py-0.5 rounded"
                  >
                    {{ product.code }}
                  </span>
                  <span v-if="product?.category?.name">{{ product.category.name }}</span>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-3 border-t border-slate-100 text-xs">
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">Tồn hiện tại</div>
                <div class="font-black text-sm text-slate-800 mt-0.5">
                  {{ formatNumber(currentInventory.quantity) }} {{ baseUnitName }}
                </div>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">Định mức</div>
                <button
                  type="button"
                  @click="handleOpenThreshold"
                  class="font-bold text-sm text-sky-600 underline hover:text-sky-700 mt-0.5 bg-transparent border-0 p-0 cursor-pointer"
                >
                  {{ formatNumber(currentInventory.min_stock) }} /
                  {{
                    currentInventory.max_stock !== null && currentInventory.max_stock !== undefined
                      ? formatNumber(currentInventory.max_stock)
                      : '∞'
                  }}
                </button>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">Giá vốn</div>
                <div class="font-bold text-sm text-slate-700 mt-0.5">
                  {{ formatPrice(currentInventory.cost_price) }}
                </div>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">Giá bán</div>
                <div class="font-bold text-sm text-emerald-600 mt-0.5">
                  {{ formatPrice(product?.base_unit?.selling_price ?? 0) }}
                </div>
              </div>
            </div>
          </div>

          <!-- Units Conversion Table -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
              <SwapOutlined class="text-sky-500" />
              <span>Quy đổi theo đơn vị tính</span>
            </div>

            <div v-if="sortedUnits.length === 0" class="text-xs text-slate-400 py-2">
              Chưa có thông tin đơn vị quy đổi
            </div>

            <div v-else class="overflow-x-auto border border-slate-100 rounded-xl">
              <table class="w-full text-xs">
                <thead>
                  <tr class="bg-slate-50 border-b border-slate-100 text-slate-500">
                    <th class="px-3 py-2 text-left font-semibold">Đơn vị</th>
                    <th class="px-3 py-2 text-left font-semibold">Mã vạch</th>
                    <th class="px-3 py-2 text-right font-semibold">Giá vốn</th>
                    <th class="px-3 py-2 text-right font-semibold">Giá bán</th>
                    <th class="px-3 py-2 text-right font-semibold">Tồn quy đổi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr v-for="u in sortedUnits" :key="u.id">
                    <td class="px-3 py-2 whitespace-nowrap">
                      <span class="font-semibold text-slate-800">{{ u.unit?.name || '' }}</span>
                      <span
                        v-if="u.is_base_unit"
                        class="ml-1 text-[10px] font-semibold text-sky-700 bg-sky-50 px-1.5 py-0.5 rounded"
                      >
                        Cơ bản
                      </span>
                      <span v-else class="ml-1 text-[11px] text-slate-400">
                        (x{{ formatNumber(u.conversion_rate) }} {{ baseUnitName }})
                      </span>
                    </td>
                    <td class="px-3 py-2 font-mono text-slate-500 whitespace-nowrap">
                      {{ u.barcode || '' }}
                    </td>
                    <td class="px-3 py-2 text-right text-slate-700 whitespace-nowrap">
                      {{ formatPrice(u.cost_price) }}
                    </td>
                    <td class="px-3 py-2 text-right font-semibold text-emerald-600 whitespace-nowrap">
                      {{ formatPrice(u.selling_price) }}
                    </td>
                    <td class="px-3 py-2 text-right font-bold text-slate-800 whitespace-nowrap">
                      {{ getConvertedStockText(Number(u.conversion_rate || 1), u.unit?.name || '') }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Purchase & Sales History Summary -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <!-- Last Purchase -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2">
              <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
                <AppstoreAddOutlined class="text-sky-500" />
                <span>Nhập hàng gần nhất</span>
              </div>

              <div v-if="detail?.last_purchase" class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Mã phiếu:</span>
                  <button
                    type="button"
                    @click="goToPurchaseDetail(detail.last_purchase.purchase_id)"
                    class="font-mono font-bold text-sky-600 hover:text-sky-700 underline bg-transparent border-0 p-0 cursor-pointer"
                  >
                    {{ detail.last_purchase.purchase_code }}
                  </button>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Ngày nhập:</span>
                  <span class="text-slate-700 font-medium">{{ formatDateTime(detail.last_purchase.purchased_at) }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Số lượng:</span>
                  <span class="font-bold text-slate-800">
                    {{ formatNumber(detail.last_purchase.quantity) }} {{ detail.last_purchase.unit_name || '' }}
                  </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Giá nhập:</span>
                  <span class="font-semibold text-slate-800">
                    {{ formatPrice(detail.last_purchase.unit_price) }}
                  </span>
                </div>
                <div v-if="detail.last_purchase.supplier_name" class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Nhà CC:</span>
                  <span class="text-slate-700 truncate max-w-[160px]">{{ detail.last_purchase.supplier_name }}</span>
                </div>
              </div>
              <div v-else class="text-xs text-slate-400 py-2">
                Chưa có lịch sử nhập kho
              </div>
            </div>

            <!-- Last Sale & Consumption -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2">
              <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
                <ShoppingCartOutlined class="text-emerald-500" />
                <span>Bán hàng &amp; Tiêu thụ</span>
              </div>

              <div class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Bán 7 ngày qua:</span>
                  <span class="font-bold text-slate-800">
                    {{ formatNumber(detail?.sales_summary?.sold_7_days ?? 0) }} {{ baseUnitName }}
                  </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">Bán 30 ngày qua:</span>
                  <span class="font-bold text-emerald-600">
                    {{ formatNumber(detail?.sales_summary?.sold_30_days ?? 0) }} {{ baseUnitName }}
                  </span>
                </div>
                <div class="pt-1.5 border-t border-slate-100">
                  <template v-if="detail?.sales_summary?.last_sale">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-slate-400">Đơn gần nhất:</span>
                      <button
                        type="button"
                        @click="goToOrderDetail(detail.sales_summary.last_sale.order_id)"
                        class="font-mono font-semibold text-sky-600 hover:text-sky-700 underline bg-transparent border-0 p-0 cursor-pointer"
                      >
                        {{ detail.sales_summary.last_sale.order_code }}
                      </button>
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-1">
                      <span class="text-slate-400">Ngày bán:</span>
                      <span class="text-slate-600">
                        {{ formatDateTime(detail.sales_summary.last_sale.sold_at) }}
                      </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-1">
                      <span class="text-slate-400">Số lượng:</span>
                      <span class="font-semibold text-slate-800">
                        {{ formatNumber(detail.sales_summary.last_sale.quantity) }}
                        {{ detail.sales_summary.last_sale.unit_name || '' }}
                      </span>
                    </div>
                  </template>
                  <div v-else class="text-slate-400">Chưa có đơn bán nào</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Suppliers Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
              <ShopOutlined class="text-amber-500" />
              <span>Nhà cung cấp</span>
            </div>

            <div v-if="suppliers.length === 0" class="text-xs text-slate-400 py-1">
              Chưa liên kết nhà cung cấp
            </div>

            <div v-else class="space-y-2">
              <div
                v-for="ps in suppliers"
                :key="ps.id"
                class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 space-y-2 text-xs"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-800 text-sm leading-snug">
                      {{ ps.supplier?.name || '' }}
                    </div>
                    <span
                      v-if="ps.is_default"
                      class="inline-block mt-1 text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded"
                    >
                      Mặc định
                    </span>
                  </div>

                  <div v-if="ps.purchase_price > 0" class="text-right shrink-0">
                    <div class="text-[11px] text-slate-400">Giá nhập</div>
                    <div class="font-bold text-sm text-slate-800 tabular-nums">
                      {{ formatPrice(ps.purchase_price) }}
                    </div>
                  </div>
                </div>

                <div
                  v-if="ps.supplier?.contact_person || ps.supplier?.phone || ps.supplier?.contact_phone"
                  class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-slate-500"
                >
                  <span v-if="ps.supplier?.contact_person">
                    Liên hệ: <strong class="text-slate-700">{{ ps.supplier.contact_person }}</strong>
                  </span>
                  <a
                    v-if="ps.supplier?.phone || ps.supplier?.contact_phone"
                    :href="`tel:${ps.supplier?.phone || ps.supplier?.contact_phone}`"
                    class="inline-flex items-center gap-1 text-sky-600 font-semibold underline hover:text-sky-700 ml-auto"
                  >
                    <PhoneOutlined class="text-[11px]" />
                    {{ ps.supplier?.phone || ps.supplier?.contact_phone }}
                  </a>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Footer -->
      <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-t border-slate-200 bg-white flex flex-wrap items-center justify-between gap-2 shrink-0 pb-safe">
        <button
          type="button"
          @click="goToEditProduct"
          class="inline-flex items-center gap-1.5 px-3.5 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
        >
          <EditOutlined />
          <span>Chỉnh sửa SP</span>
        </button>

        <div class="flex items-center gap-2 ml-auto">
          <button
            type="button"
            @click="handleClose"
            class="px-4 h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
          >
            Đóng
          </button>
          <button
            type="button"
            @click="goToPurchase"
            class="inline-flex items-center gap-1.5 px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer border-0 select-none"
          >
            <AppstoreAddOutlined />
            <span>Nhập hàng</span>
          </button>
        </div>
      </div>
    </div>
  </a-drawer>
</template>
