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
import { useI18n } from '@/i18n'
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
const { t } = useI18n()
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

  if (qty <= 0) return { label: t('inventory.statusOutOfStock'), color: 'red' }
  if (qty <= min) return { label: t('inventory.statusLowStock'), color: 'orange' }
  if (max !== null && qty > max) return { label: t('inventory.statusOverStock'), color: 'purple' }
  return { label: t('inventory.statusInStock'), color: 'green' }
})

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
          {{ t('inventory.detailTitle') }}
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
                <div class="text-slate-400">{{ t('inventory.currentStockLabel').replace(':', '') }}</div>
                <div class="font-black text-sm text-slate-800 mt-0.5">
                  {{ currentInventory.quantity_formatted ?? '' }} {{ baseUnitName }}
                </div>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">{{ t('inventory.thresholdsShort') }}</div>
                <button
                  type="button"
                  @click="handleOpenThreshold"
                  class="font-bold text-sm text-sky-600 underline hover:text-sky-700 mt-0.5 bg-transparent border-0 p-0 cursor-pointer"
                >
                  {{ currentInventory.min_stock_formatted ?? '' }} /
                  {{ currentInventory.max_stock_formatted ?? '' }}
                </button>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">{{ t('inventory.colCostPrice') }}</div>
                <div class="font-bold text-sm text-slate-700 mt-0.5">
                  {{ currentInventory.cost_price_formatted ?? '' }}
                </div>
              </div>
              <div class="bg-slate-50 rounded-xl p-2.5">
                <div class="text-slate-400">{{ t('inventory.colSellingPrice') }}</div>
                <div class="font-bold text-sm text-emerald-600 mt-0.5">
                  {{ currentInventory.selling_price_formatted ?? '' }}
                </div>
              </div>
            </div>
          </div>

          <!-- Units Conversion Table -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
              <SwapOutlined class="text-sky-500" />
              <span>{{ t('inventory.unitConversionTitle') }}</span>
            </div>

            <div v-if="sortedUnits.length === 0" class="text-xs text-slate-400 py-2">
              {{ t('inventory.noUnits') }}
            </div>

            <div v-else class="overflow-x-auto border border-slate-100 rounded-xl">
              <table class="w-full text-xs">
                <thead>
                  <tr class="bg-slate-50 border-b border-slate-100 text-slate-500">
                    <th class="px-3 py-2 text-left font-semibold">{{ t('inventory.colUnit') }}</th>
                    <th class="px-3 py-2 text-left font-semibold">{{ t('inventory.colBarcode') }}</th>
                    <th class="px-3 py-2 text-right font-semibold">{{ t('inventory.colCostPrice') }}</th>
                    <th class="px-3 py-2 text-right font-semibold">{{ t('inventory.colSellingPrice') }}</th>
                    <th class="px-3 py-2 text-right font-semibold">{{ t('inventory.colConvertedStock') }}</th>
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
                        {{ t('inventory.baseUnitBadge') }}
                      </span>
                      <span v-else class="ml-1 text-[11px] text-slate-400">
                        (x{{ u.conversion_rate_formatted ?? '' }} {{ baseUnitName }})
                      </span>
                    </td>
                    <td class="px-3 py-2 font-mono text-slate-500 whitespace-nowrap">
                      {{ u.barcode || '' }}
                    </td>
                    <td class="px-3 py-2 text-right text-slate-700 whitespace-nowrap">
                      {{ u.cost_price_formatted ?? '' }}
                    </td>
                    <td class="px-3 py-2 text-right font-semibold text-emerald-600 whitespace-nowrap">
                      {{ u.selling_price_formatted ?? '' }}
                    </td>
                    <td class="px-3 py-2 text-right font-bold text-slate-800 whitespace-nowrap">
                      {{ u.converted_stock_text ?? '' }}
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
                <span>{{ t('inventory.lastPurchaseTitle') }}</span>
              </div>

              <div v-if="detail?.last_purchase" class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.purchaseCodeLabel') }}</span>
                  <button
                    type="button"
                    @click="goToPurchaseDetail(detail.last_purchase.purchase_id)"
                    class="font-mono font-bold text-sky-600 hover:text-sky-700 underline bg-transparent border-0 p-0 cursor-pointer"
                  >
                    {{ detail.last_purchase.purchase_code }}
                  </button>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.purchaseDateLabel') }}</span>
                  <span class="text-slate-700 font-medium">{{ detail.last_purchase.purchased_at_formatted ?? '' }}</span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.quantityLabel') }}</span>
                  <span class="font-bold text-slate-800">
                    {{ detail.last_purchase.quantity_formatted ?? '' }} {{ detail.last_purchase.unit_name || '' }}
                  </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.importPriceLabel') }}</span>
                  <span class="font-semibold text-slate-800">
                    {{ detail.last_purchase.unit_price_formatted ?? '' }}
                  </span>
                </div>
                <div v-if="detail.last_purchase.supplier_name" class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.supplierLabel') }}</span>
                  <span class="text-slate-700 truncate max-w-[160px]">{{ detail.last_purchase.supplier_name }}</span>
                </div>
              </div>
              <div v-else class="text-xs text-slate-400 py-2">
                {{ t('inventory.noPurchaseHistory') }}
              </div>
            </div>

            <!-- Last Sale & Consumption -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2">
              <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
                <ShoppingCartOutlined class="text-emerald-500" />
                <span>{{ t('inventory.salesConsumptionTitle') }}</span>
              </div>

              <div class="space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.sold7DaysLabel') }}</span>
                  <span class="font-bold text-slate-800">
                    {{ detail?.sales_summary?.sold_7_days_formatted ?? '' }} {{ baseUnitName }}
                  </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                  <span class="text-slate-400">{{ t('inventory.sold30DaysLabel') }}</span>
                  <span class="font-bold text-emerald-600">
                    {{ detail?.sales_summary?.sold_30_days_formatted ?? '' }} {{ baseUnitName }}
                  </span>
                </div>
                <div class="pt-1.5 border-t border-slate-100">
                  <template v-if="detail?.sales_summary?.last_sale">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-slate-400">{{ t('inventory.lastOrderLabel') }}</span>
                      <button
                        type="button"
                        @click="goToOrderDetail(detail.sales_summary.last_sale.order_id)"
                        class="font-mono font-semibold text-sky-600 hover:text-sky-700 underline bg-transparent border-0 p-0 cursor-pointer"
                      >
                        {{ detail.sales_summary.last_sale.order_code }}
                      </button>
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-1">
                      <span class="text-slate-400">{{ t('inventory.saleDateLabel') }}</span>
                      <span class="text-slate-600">
                        {{ detail.sales_summary.last_sale.sold_at_formatted ?? '' }}
                      </span>
                    </div>
                    <div class="flex items-center justify-between gap-2 mt-1">
                      <span class="text-slate-400">{{ t('inventory.quantityLabel') }}</span>
                      <span class="font-semibold text-slate-800">
                        {{ detail.sales_summary.last_sale.quantity_formatted ?? '' }}
                        {{ detail.sales_summary.last_sale.unit_name || '' }}
                      </span>
                    </div>
                  </template>
                  <div v-else class="text-slate-400">{{ t('inventory.noSalesHistory') }}</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Suppliers Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs space-y-2.5">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700 uppercase tracking-wide">
              <ShopOutlined class="text-amber-500" />
              <span>{{ t('inventory.suppliersTitle') }}</span>
            </div>

            <div v-if="suppliers.length === 0" class="text-xs text-slate-400 py-1">
              {{ t('inventory.noSuppliers') }}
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
                      {{ t('inventory.defaultBadge') }}
                    </span>
                  </div>

                  <div v-if="ps.purchase_price > 0" class="text-right shrink-0">
                    <div class="text-[11px] text-slate-400">{{ t('inventory.importPriceLabel').replace(':', '') }}</div>
                    <div class="font-bold text-sm text-slate-800 tabular-nums">
                      {{ ps.purchase_price_formatted ?? '' }}
                    </div>
                  </div>
                </div>

                <div
                  v-if="ps.supplier?.contact_person || ps.supplier?.phone || ps.supplier?.contact_phone"
                  class="pt-2 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-slate-500"
                >
                  <span v-if="ps.supplier?.contact_person">
                    {{ t('inventory.contactLabel') }} <strong class="text-slate-700">{{ ps.supplier.contact_person }}</strong>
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
          <span>{{ t('inventory.editProductBtn') }}</span>
        </button>

        <div class="flex items-center gap-2 ml-auto">
          <button
            type="button"
            @click="handleClose"
            class="px-4 h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
          >
            {{ t('inventory.closeBtn') }}
          </button>
          <button
            type="button"
            @click="goToPurchase"
            class="inline-flex items-center gap-1.5 px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer border-0 select-none"
          >
            <AppstoreAddOutlined />
            <span>{{ t('inventory.quickPurchaseBtn') }}</span>
          </button>
        </div>
      </div>
    </div>
  </a-drawer>
</template>
