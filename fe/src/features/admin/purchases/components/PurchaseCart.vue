<script setup lang="ts">
import { ref, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  ShopOutlined,
  DeleteOutlined,
  PlusOutlined,
  MinusOutlined,
  ShoppingCartOutlined,
  DownOutlined,
  CloseCircleOutlined,
  SettingOutlined,
  SaveOutlined,
  SyncOutlined,
} from '@ant-design/icons-vue'
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { useI18n } from '@/i18n'
import { usePurchaseStore } from '../stores/purchaseStore'
import { formatNumber, formatPrice, priceInputFormatter, priceInputParser } from '@/utils/format'
import { optimizeImageUrl } from '@/utils/image'
import type { PurchaseDiscountType, PurchasePaymentMethod } from '../types'

const emit = defineEmits<{
  submit: [status: 'draft' | 'completed']
}>()

const purchaseStore = usePurchaseStore()
const { t } = useI18n()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

// Discount popover/drawer
const isDiscountOpen = ref(false)
const tempDiscountType = ref<PurchaseDiscountType>('amount')
const tempDiscountValue = ref<number>(0)

// Other fee popover/drawer
const isOtherFeeOpen = ref(false)
const tempOtherFee = ref<number>(0)

// Receipt meta modal (code, date, note, update_cost_price)
const isMetaOpen = ref(false)

const paymentOptions: Array<{ value: PurchasePaymentMethod; labelKey: string }> = [
  { value: 'cash', labelKey: 'purchase.paymentCash' },
  { value: 'transfer', labelKey: 'purchase.paymentTransfer' },
  { value: 'card', labelKey: 'purchase.paymentCard' },
  { value: 'debt', labelKey: 'purchase.paymentDebt' },
]

watch(
  () => purchaseStore.paymentMethod,
  (method) => {
    purchaseStore.paidAmount = method === 'debt' ? 0 : purchaseStore.totalAmount
  }
)

watch(
  () => purchaseStore.totalAmount,
  (newTotal) => {
    if (purchaseStore.paymentMethod !== 'debt') {
      purchaseStore.paidAmount = newTotal
    }
  }
)

function handleSelectPaymentMethod(method: PurchasePaymentMethod) {
  if (method === 'debt' && !purchaseStore.selectedSupplierId) {
    purchaseStore.isSupplierModalOpen = true
  }
  purchaseStore.paymentMethod = method
}

function openDiscount() {
  tempDiscountType.value = purchaseStore.discountType
  tempDiscountValue.value = purchaseStore.discountValue
  isDiscountOpen.value = true
}

function applyDiscount() {
  purchaseStore.discountType = tempDiscountType.value
  let val = Math.max(0, Number(tempDiscountValue.value) || 0)
  if (tempDiscountType.value === 'percent') {
    val = Math.min(100, val)
  } else {
    val = Math.min(purchaseStore.subtotal, val)
  }
  purchaseStore.discountValue = val
  isDiscountOpen.value = false
}

function openOtherFee() {
  tempOtherFee.value = purchaseStore.otherFee
  isOtherFeeOpen.value = true
}

function applyOtherFee() {
  purchaseStore.otherFee = Math.max(0, Number(tempOtherFee.value) || 0)
  isOtherFeeOpen.value = false
}

function stepQty(key: string, delta: number) {
  const item = purchaseStore.cartItems.find((i) => i.key === key)
  if (!item) return
  item.quantity = Math.max(0.01, Math.round((Number(item.quantity || 0) + delta) * 100) / 100)
}
</script>

<template>
  <div class="flex flex-col h-full bg-white select-none">
    <!-- Supplier Header Bar (Matching POS Customer Bar) -->
    <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200/80 shrink-0 flex items-center min-h-[64px]">
      <div class="flex items-center justify-between gap-2 w-full">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <div
            class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 border transition-all"
            :class="
              purchaseStore.selectedSupplier
                ? 'bg-sky-500 text-white border-sky-400 shadow-2xs'
                : 'bg-slate-200 text-slate-500 border-slate-300'
            "
          >
            <ShopOutlined class="text-sm" />
          </div>

          <div class="min-w-0 flex-1 flex flex-col justify-center leading-normal">
            <div class="flex items-center gap-1.5">
              <span class="text-sm sm:text-base font-bold text-slate-800 truncate leading-snug">
                {{ purchaseStore.selectedSupplier?.name || '' }}
              </span>
              <button
                v-if="purchaseStore.selectedSupplier"
                type="button"
                @click="purchaseStore.setSupplier(null)"
                class="text-slate-400 hover:text-rose-500 text-xs transition-colors cursor-pointer bg-transparent border-0 p-0"
                title="Bỏ chọn nhà cung cấp"
              >
                <CloseCircleOutlined />
              </button>
            </div>
            <div
              v-if="purchaseStore.selectedSupplier"
              class="text-xs text-slate-500 truncate mt-0.5 leading-tight"
            >
              {{ purchaseStore.selectedSupplier.code }}
              <span v-if="purchaseStore.selectedSupplier.phone">
                • {{ purchaseStore.selectedSupplier.phone }}
              </span>
            </div>
            <div v-else class="text-xs text-slate-400 truncate mt-0.5 leading-tight">
              {{ t('purchase.selectSupplierHint') }}
            </div>
          </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
          <button
            type="button"
            @click="isMetaOpen = true"
            class="w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-600 hover:text-sky-600 border border-slate-200 flex items-center justify-center shadow-2xs transition-all cursor-pointer"
            title="Cài đặt phiếu nhập (Mã phiếu, ngày nhập, ghi chú)"
          >
            <SettingOutlined class="text-sm" />
          </button>

          <button
            type="button"
            @click="purchaseStore.isSupplierModalOpen = true"
            class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 hover:text-sky-600 border border-slate-200 text-xs sm:text-sm font-semibold shadow-2xs transition-all cursor-pointer"
            title="Chọn nhà cung cấp"
          >
            <ShopOutlined class="text-sky-500 text-xs sm:text-sm" />
            <span>{{ t('purchase.selectSupplierBtn') }}</span>
            <span class="text-xs text-slate-400 font-mono hidden sm:inline">F8</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Cart Items List -->
    <div class="flex-1 overflow-y-auto px-3.5 py-2.5 divide-y divide-slate-100 admin-main-scroll">
      <div
        v-if="purchaseStore.cartItems.length === 0"
        class="flex flex-col items-center justify-center h-full min-h-[220px] text-slate-400 py-10"
      >
        <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-3 text-slate-300">
          <ShoppingCartOutlined class="text-3xl" />
        </div>
        <p class="font-bold text-slate-700 text-sm sm:text-base m-0">{{ t('purchase.emptyCartTitle') }}</p>
        <p class="text-xs text-slate-400 mt-1 text-center max-w-xs m-0">
          {{ t('purchase.emptyCartHint') }}
        </p>
      </div>

      <div
        v-for="item in purchaseStore.cartItems"
        :key="item.key"
        class="py-3 flex items-stretch gap-3 group hover:bg-slate-50/80 -mx-1 px-2 rounded-xl transition-colors"
      >
        <!-- Thumbnail -->
        <div class="relative w-16 sm:w-20 rounded-xl bg-slate-50 shrink-0 overflow-hidden border border-slate-200/80 flex items-center justify-center">
          <img
            v-if="item.image"
            :src="optimizeImageUrl(item.image, 200)"
            :alt="item.name"
            loading="lazy"
            decoding="async"
            class="absolute inset-0 w-full h-full object-cover"
            @error="(e: Event) => { const target = e.target as HTMLImageElement | null; if (target) target.style.display = 'none' }"
          />
          <ShoppingCartOutlined v-else class="text-xl text-slate-300" />
        </div>

        <!-- Details -->
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-1.5">
            <h4 class="text-sm font-bold text-slate-800 leading-snug line-clamp-2 m-0" :title="item.name">
              {{ item.name }}
            </h4>
            <button
              type="button"
              @click="purchaseStore.removeCartItem(item.key)"
              class="text-slate-300 hover:text-rose-500 p-0.5 transition-colors cursor-pointer shrink-0 bg-transparent border-0"
              title="Xóa khỏi phiếu"
            >
              <DeleteOutlined class="text-sm" />
            </button>
          </div>

          <!-- Unit Selector & Stock Preview -->
          <div class="flex flex-wrap items-center gap-1.5 mt-1">
            <a-dropdown v-if="item.available_units.length > 1" trigger="click">
              <span class="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 bg-sky-50 hover:bg-sky-100 px-2 py-0.5 rounded-md cursor-pointer border border-sky-200 transition-colors">
                <span>{{ item.unit_name }}</span>
                <DownOutlined class="text-[9px]" />
              </span>
              <template #overlay>
                <a-menu class="!p-1 !rounded-lg text-xs">
                  <a-menu-item
                    v-for="u in item.available_units"
                    :key="u.unit_id ?? u.unit_name"
                    @click="purchaseStore.changeItemUnit(item.key, u.unit_id)"
                    class="!py-2 !px-3"
                  >
                    <div class="flex items-center justify-between gap-4">
                      <span class="font-medium text-slate-700 text-xs">{{ u.unit_name }}</span>
                      <span class="font-bold text-sky-600 text-xs">{{ formatPrice(u.cost_price) }}</span>
                    </div>
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
            <span v-else class="text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md font-medium">
              {{ item.unit_name }}
            </span>

            <span class="text-[11px] text-emerald-600 font-semibold">
              Tồn: {{ formatNumber(item.stock_quantity) }} → {{ formatNumber(item.stock_quantity + item.quantity * item.conversion_rate) }}
            </span>
          </div>

          <!-- Editable Unit Price + Qty Stepper + Line Total -->
          <div class="flex items-center justify-between gap-2 mt-2 pt-0.5">
            <div class="flex items-center gap-1.5">
              <div class="flex items-center bg-slate-100 rounded-xl overflow-hidden border border-slate-200">
                <button
                  type="button"
                  @click="stepQty(item.key, -1)"
                  class="w-7 h-7 flex items-center justify-center text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer border-0 bg-transparent"
                >
                  <MinusOutlined class="text-xs" />
                </button>
                <input
                  v-model.number="item.quantity"
                  type="number"
                  min="0.01"
                  step="any"
                  @wheel.prevent
                  class="no-spinner w-10 h-7 text-center text-xs sm:text-sm font-bold text-slate-800 bg-white border-x border-slate-200 focus:outline-none"
                />
                <button
                  type="button"
                  @click="stepQty(item.key, 1)"
                  class="w-7 h-7 flex items-center justify-center text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer border-0 bg-transparent"
                >
                  <PlusOutlined class="text-xs" />
                </button>
              </div>

              <a-input-number
                v-model:value="item.unit_price"
                :min="0"
                :step="1000"
                size="small"
                class="!w-24 sm:!w-26 text-right"
                :formatter="priceInputFormatter"
                :parser="priceInputParser"
                :controls="false"
                title="Đơn giá nhập"
              />
            </div>

            <div class="text-right shrink-0">
              <span class="text-sm font-black text-slate-900">
                {{ formatPrice(Math.max(0, item.unit_price * item.quantity - (item.discount_amount || 0))) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Summary & Submit Footer -->
    <div class="bg-slate-50/90 border-t border-slate-200/80 p-3.5 sm:p-4 shrink-0 space-y-2.5">
      <div class="space-y-1.5 text-xs sm:text-sm">
        <div class="flex items-center justify-between text-slate-600">
          <span>Tổng tiền hàng ({{ formatNumber(purchaseStore.totalCartItemsCount) }} SL)</span>
          <span class="font-bold text-slate-800">{{ formatPrice(purchaseStore.subtotal) }}</span>
        </div>

        <div class="flex items-center justify-between text-slate-600">
          <div class="flex items-center gap-1">
            <span>Giảm giá phiếu</span>
            <button
              v-if="isMobile"
              type="button"
              @click="openDiscount"
              class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer bg-transparent border-0 p-0"
            >
              Sửa
            </button>
            <a-popover v-else v-model:open="isDiscountOpen" trigger="click" placement="top" title="Giảm giá phiếu nhập">
              <template #content>
                <div class="w-64 flex flex-col gap-3 pt-1">
                  <div class="flex rounded-lg bg-slate-100 p-0.5 border border-slate-200">
                    <button
                      type="button"
                      @click="tempDiscountType = 'amount'"
                      class="flex-1 py-1 text-xs font-semibold rounded-md cursor-pointer border-0"
                      :class="tempDiscountType === 'amount' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600 bg-transparent'"
                    >
                      VNĐ
                    </button>
                    <button
                      type="button"
                      @click="tempDiscountType = 'percent'"
                      class="flex-1 py-1 text-xs font-semibold rounded-md cursor-pointer border-0"
                      :class="tempDiscountType === 'percent' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600 bg-transparent'"
                    >
                      %
                    </button>
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">
                      {{ tempDiscountType === 'amount' ? 'Số tiền giảm (VNĐ)' : 'Phần trăm giảm (%)' }}
                    </label>
                    <a-input-number
                      v-model:value="tempDiscountValue"
                      :min="0"
                      :max="tempDiscountType === 'percent' ? 100 : purchaseStore.subtotal"
                      class="!w-full"
                      :formatter="tempDiscountType === 'amount' ? priceInputFormatter : undefined"
                      :parser="tempDiscountType === 'amount' ? priceInputParser : undefined"
                    />
                  </div>
                  <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <a-button size="small" @click="isDiscountOpen = false">Hủy</a-button>
                    <a-button size="small" type="primary" @click="applyDiscount">Áp dụng</a-button>
                  </div>
                </div>
              </template>
              <button
                type="button"
                @click="openDiscount"
                class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer bg-transparent border-0 p-0"
              >
                Sửa
              </button>
            </a-popover>
          </div>
          <span class="font-bold text-rose-500">-{{ formatPrice(purchaseStore.discountAmount) }}</span>
        </div>

        <div class="flex items-center justify-between text-slate-600">
          <div class="flex items-center gap-1">
            <span>Chi phí khác</span>
            <button
              v-if="isMobile"
              type="button"
              @click="openOtherFee"
              class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer bg-transparent border-0 p-0"
            >
              Sửa
            </button>
            <a-popover v-else v-model:open="isOtherFeeOpen" trigger="click" placement="top" title="Chi phí vận chuyển / khác">
              <template #content>
                <div class="w-60 flex flex-col gap-3 pt-1">
                  <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Số tiền chi phí (VNĐ)</label>
                    <a-input-number
                      v-model:value="tempOtherFee"
                      :min="0"
                      :step="1000"
                      class="!w-full"
                      :formatter="priceInputFormatter"
                      :parser="priceInputParser"
                    />
                  </div>
                  <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <a-button size="small" @click="isOtherFeeOpen = false">Hủy</a-button>
                    <a-button size="small" type="primary" @click="applyOtherFee">Áp dụng</a-button>
                  </div>
                </div>
              </template>
              <button
                type="button"
                @click="openOtherFee"
                class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer bg-transparent border-0 p-0"
              >
                Sửa
              </button>
            </a-popover>
          </div>
          <span class="font-bold text-slate-700">{{ formatPrice(purchaseStore.otherFee) }}</span>
        </div>
      </div>

      <!-- Payment Method Compact Row -->
      <div class="grid grid-cols-4 gap-1">
        <button
          v-for="opt in paymentOptions"
          :key="opt.value"
          type="button"
          @click="handleSelectPaymentMethod(opt.value)"
          class="py-1.5 px-1 rounded-lg text-[11px] font-semibold border transition-all cursor-pointer truncate"
          :class="
            purchaseStore.paymentMethod === opt.value
              ? 'bg-sky-50 border-sky-500 text-sky-700'
              : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'
          "
        >
          {{ t(opt.labelKey) }}
        </button>
      </div>

      <!-- Paid Amount when partial / debt -->
      <div v-if="purchaseStore.paymentMethod === 'debt' || purchaseStore.debtAmount > 0" class="space-y-1">
        <div class="flex items-center justify-between gap-2 text-xs">
          <span class="text-slate-600">Đã trả NCC (Còn nợ: <strong class="text-amber-600">{{ formatPrice(purchaseStore.debtAmount) }}</strong>)</span>
          <a-input-number
            v-model:value="purchaseStore.paidAmount"
            :min="0"
            :max="purchaseStore.totalAmount"
            :step="1000"
            size="small"
            class="!w-28 text-right"
            :formatter="priceInputFormatter"
            :parser="priceInputParser"
            :controls="false"
          />
        </div>
        <p v-if="!purchaseStore.selectedSupplierId" class="text-[11px] text-rose-500 font-medium m-0">
          Vui lòng chọn nhà cung cấp để ghi nợ
        </p>
      </div>

      <!-- High-Visibility Grand Total Card (Matching POS) -->
      <div class="rounded-2xl p-3 sm:p-3.5 bg-sky-50/90 border-2 border-sky-400 shadow-xs flex items-center justify-between">
        <div>
          <span class="text-xs sm:text-sm font-black tracking-wide uppercase text-sky-950 block">
            Cần trả NCC
          </span>
          <span class="text-[11px] text-sky-700 mt-0.5 block font-medium">
            Đã gồm giảm giá & chi phí
          </span>
        </div>
        <div class="text-right">
          <span class="text-xl sm:text-2xl font-black text-sky-600 tracking-tight block">
            {{ formatPrice(purchaseStore.totalAmount) }}
          </span>
        </div>
      </div>

      <!-- Action Buttons (Matching POS) -->
      <div class="flex items-center gap-2 pt-0.5">
        <button
          type="button"
          @click="purchaseStore.resetDraft()"
          :disabled="purchaseStore.cartItems.length === 0"
          title="Xóa trắng phiếu"
          class="w-11 h-12 rounded-xl border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0 bg-white"
        >
          <DeleteOutlined class="text-base" />
        </button>

        <button
          type="button"
          @click="emit('submit', 'draft')"
          :disabled="purchaseStore.cartItems.length === 0 || purchaseStore.isSubmitting"
          class="h-12 px-3 rounded-xl bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white font-bold text-xs sm:text-sm flex items-center gap-1 justify-center shadow-md shadow-amber-500/20 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0 border-0"
          title="Lưu nháp chưa cộng tồn kho"
        >
          <SaveOutlined />
          <span>{{ t('purchase.saveDraftBtn') }}</span>
        </button>

        <button
          type="button"
          @click="emit('submit', 'completed')"
          :disabled="purchaseStore.cartItems.length === 0 || purchaseStore.isSubmitting"
          class="flex-1 h-12 rounded-xl bg-sky-500 hover:bg-sky-600 active:bg-sky-700 text-white font-black text-sm sm:text-base flex items-center justify-between px-3.5 sm:px-4 shadow-md shadow-sky-500/25 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed border-0"
        >
          <span>{{ purchaseStore.isSubmitting ? 'Đang lưu...' : 'Nhập kho' }}</span>
          <span class="px-2 py-0.5 rounded-lg bg-white/20 text-white text-xs font-mono font-bold hidden sm:inline">
            F9
          </span>
        </button>
      </div>
    </div>

    <!-- Mobile Discount Drawer -->
    <a-drawer
      v-if="isMobile"
      v-model:open="isDiscountOpen"
      placement="bottom"
      :closable="false"
      height="auto"
      :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
      :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
    >
      <div class="bg-white pt-2 pb-1 flex justify-center"><div class="w-10 h-1 rounded-full bg-slate-300" /></div>
      <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between">
        <span class="text-sm font-bold text-slate-800">Giảm giá phiếu nhập</span>
        <AppCloseButton @click="isDiscountOpen = false" />
      </div>
      <div class="p-3.5 space-y-3">
        <div class="grid grid-cols-2 rounded-2xl bg-slate-200/70 p-1 gap-1">
          <button
            type="button"
            @click="tempDiscountType = 'amount'"
            class="py-2 text-xs font-semibold rounded-xl cursor-pointer border-0"
            :class="tempDiscountType === 'amount' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600 bg-transparent'"
          >
            VNĐ
          </button>
          <button
            type="button"
            @click="tempDiscountType = 'percent'"
            class="py-2 text-xs font-semibold rounded-xl cursor-pointer border-0"
            :class="tempDiscountType === 'percent' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600 bg-transparent'"
          >
            %
          </button>
        </div>
        <a-input-number
          v-model:value="tempDiscountValue"
          size="large"
          :min="0"
          :max="tempDiscountType === 'percent' ? 100 : purchaseStore.subtotal"
          class="!w-full"
          :formatter="tempDiscountType === 'amount' ? priceInputFormatter : undefined"
          :parser="tempDiscountType === 'amount' ? priceInputParser : undefined"
        />
      </div>
      <div class="px-4 py-3 bg-white border-t border-slate-200 grid grid-cols-2 gap-2.5 pb-safe">
        <a-button size="large" class="!rounded-xl" @click="isDiscountOpen = false">Hủy</a-button>
        <a-button size="large" type="primary" class="!rounded-xl" @click="applyDiscount">Áp dụng</a-button>
      </div>
    </a-drawer>

    <!-- Mobile Other Fee Drawer -->
    <a-drawer
      v-if="isMobile"
      v-model:open="isOtherFeeOpen"
      placement="bottom"
      :closable="false"
      height="auto"
      :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
      :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
    >
      <div class="bg-white pt-2 pb-1 flex justify-center"><div class="w-10 h-1 rounded-full bg-slate-300" /></div>
      <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between">
        <span class="text-sm font-bold text-slate-800">Chi phí vận chuyển / khác</span>
        <AppCloseButton @click="isOtherFeeOpen = false" />
      </div>
      <div class="p-3.5">
        <a-input-number
          v-model:value="tempOtherFee"
          size="large"
          :min="0"
          :step="1000"
          class="!w-full"
          :formatter="priceInputFormatter"
          :parser="priceInputParser"
        />
      </div>
      <div class="px-4 py-3 bg-white border-t border-slate-200 grid grid-cols-2 gap-2.5 pb-safe">
        <a-button size="large" class="!rounded-xl" @click="isOtherFeeOpen = false">Hủy</a-button>
        <a-button size="large" type="primary" class="!rounded-xl" @click="applyOtherFee">Áp dụng</a-button>
      </div>
    </a-drawer>

    <!-- Receipt Meta Modal (Desktop / Tablet) -->
    <a-modal
      v-if="!isMobile"
      v-model:open="isMetaOpen"
      title="Thông tin phiếu nhập"
      :footer="null"
      centered
      :width="440"
    >
      <div class="space-y-3 pt-1">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Mã phiếu nhập <span class="text-rose-500">*</span>
          </label>
          <div class="flex items-center gap-2">
            <a-input
              v-model:value="purchaseStore.customCode"
              placeholder="PN-YYMMDDHHmmss"
              class="font-mono"
            />
            <a-button
              @click="purchaseStore.refreshCodeAndTime()"
              title="Sinh lại mã theo ngày giờ hiện tại"
              class="!flex !items-center !justify-center shrink-0"
            >
              <template #icon><SyncOutlined /></template>
            </a-button>
          </div>
          <p v-if="!purchaseStore.customCode.trim()" class="text-xs text-rose-500 mt-1 mb-0">
            Mã phiếu nhập không được để trống
          </p>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Ngày giờ nhập <span class="text-rose-500">*</span>
          </label>
          <a-date-picker
            v-model:value="purchaseStore.purchasedAt"
            show-time
            value-format="YYYY-MM-DD HH:mm:ss"
            format="DD-MM-YYYY HH:mm"
            placeholder="DD-MM-YYYY HH:mm"
            :allow-clear="false"
            class="!w-full"
          />
          <p v-if="!purchaseStore.purchasedAt" class="text-xs text-rose-500 mt-1 mb-0">
            Ngày giờ nhập không được để trống
          </p>
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-600 mb-1">Ghi chú</label>
          <a-textarea v-model:value="purchaseStore.note" :rows="3" placeholder="Ghi chú hóa đơn, người giao..." />
        </div>
        <div class="flex items-center justify-between pt-1">
          <span class="text-xs sm:text-sm text-slate-700">Cập nhật giá vốn SP theo giá nhập</span>
          <a-switch v-model:checked="purchaseStore.updateCostPrice" />
        </div>
        <div class="pt-2 flex justify-end">
          <a-button
            type="primary"
            class="!rounded-lg"
            :disabled="!purchaseStore.customCode.trim() || !purchaseStore.purchasedAt"
            @click="isMetaOpen = false"
          >
            Xong
          </a-button>
        </div>
      </div>
    </a-modal>

    <!-- Receipt Meta Mobile Bottom Drawer (Matching other mobile modals) -->
    <a-drawer
      v-else
      v-model:open="isMetaOpen"
      placement="bottom"
      :closable="false"
      height="auto"
      :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
      :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
    >
      <div class="bg-white pt-2 pb-1 flex justify-center">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>
      <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <SettingOutlined class="text-sky-500" />
          <span class="text-sm font-bold text-slate-800">Thông tin phiếu nhập</span>
        </div>
        <AppCloseButton @click="isMetaOpen = false" />
      </div>

      <div class="p-3.5 max-h-[75vh] overflow-y-auto">
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 space-y-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              Mã phiếu nhập <span class="text-rose-500">*</span>
            </label>
            <div class="flex items-center gap-2">
              <a-input
                v-model:value="purchaseStore.customCode"
                size="large"
                placeholder="PN-YYMMDDHHmmss"
                class="font-mono"
              />
              <a-button
                size="large"
                @click="purchaseStore.refreshCodeAndTime()"
                title="Sinh lại mã theo ngày giờ hiện tại"
                class="!flex !items-center !justify-center shrink-0"
              >
                <template #icon><SyncOutlined /></template>
              </a-button>
            </div>
            <p v-if="!purchaseStore.customCode.trim()" class="text-xs text-rose-500 mt-1 mb-0">
              Mã phiếu nhập không được để trống
            </p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              Ngày giờ nhập <span class="text-rose-500">*</span>
            </label>
            <a-date-picker
              v-model:value="purchaseStore.purchasedAt"
              size="large"
              show-time
              value-format="YYYY-MM-DD HH:mm:ss"
              format="DD-MM-YYYY HH:mm"
              placeholder="DD-MM-YYYY HH:mm"
              :allow-clear="false"
              class="!w-full"
            />
            <p v-if="!purchaseStore.purchasedAt" class="text-xs text-rose-500 mt-1 mb-0">
              Ngày giờ nhập không được để trống
            </p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú</label>
            <a-textarea v-model:value="purchaseStore.note" :rows="3" placeholder="Ghi chú hóa đơn, người giao..." />
          </div>

          <div class="flex items-center justify-between pt-1">
            <span class="text-xs font-medium text-slate-700">Cập nhật giá vốn SP theo giá nhập</span>
            <a-switch v-model:checked="purchaseStore.updateCostPrice" />
          </div>
        </div>
      </div>

      <div class="px-4 py-3 bg-white border-t border-slate-200 pb-safe">
        <a-button
          type="primary"
          size="large"
          block
          class="!rounded-xl !font-bold"
          :disabled="!purchaseStore.customCode.trim() || !purchaseStore.purchasedAt"
          @click="isMetaOpen = false"
        >
          Xong
        </a-button>
      </div>
    </a-drawer>
  </div>
</template>

<style scoped>
.no-spinner::-webkit-inner-spin-button,
.no-spinner::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}
.no-spinner {
  -moz-appearance: textfield;
}
</style>
