<script setup lang="ts">
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { ref, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  UserOutlined,
  UserAddOutlined,
  DeleteOutlined,
  PlusOutlined,
  MinusOutlined,
  ShoppingCartOutlined,
  DownOutlined,
  CheckOutlined,
  CloseCircleOutlined,
  CrownOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'
import { formatPrice, priceInputFormatter, priceInputParser } from '@/utils/format'
import { optimizeImageUrl } from '@/utils/image'

const { t } = useI18n()
const posStore = usePosStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

// Discount popover state
const isDiscountPopoverOpen = ref<boolean>(false)
const isDiscountInputFocused = ref<boolean>(false)
const tempDiscountType = ref<'amount' | 'percent'>('amount')
const tempDiscountValue = ref<number>(0)

function setDiscountType(type: 'amount' | 'percent') {
  tempDiscountType.value = type
  if (type === 'percent' && Number(tempDiscountValue.value) > 100) {
    tempDiscountValue.value = 100
  }
}

watch(
  () => tempDiscountValue.value,
  (val) => {
    if (tempDiscountType.value === 'percent' && val !== null && val !== undefined) {
      if (Number(val) > 100) {
        tempDiscountValue.value = 100
      }
    }
  }
)

function parseDiscountInput(val: string): string {
  if (!val) return ''
  if (tempDiscountType.value === 'percent') {
    const num = Number(val.replace(/\D/g, ''))
    return num > 100 ? '100' : `${num}`
  }
  return priceInputParser(val)
}

function openDiscountPopover() {
  isDiscountInputFocused.value = false
  if (posStore.currentOrder) {
    tempDiscountType.value = posStore.currentOrder.discount_type
    tempDiscountValue.value = posStore.currentOrder.discount_value
  }
  isDiscountPopoverOpen.value = true
}

function applyDiscount() {
  if (isDiscountInputFocused.value) return
  if (posStore.currentOrder) {
    posStore.currentOrder.discount_type = tempDiscountType.value
    let val = Math.max(0, Number(tempDiscountValue.value) || 0)
    if (tempDiscountType.value === 'percent') {
      if (val > 100) val = 100
    } else {
      if (val > posStore.subtotal) val = posStore.subtotal
    }
    posStore.currentOrder.discount_value = val
  }
  isDiscountPopoverOpen.value = false
}

// Quantity input handlers - disallow values < 0 or negative numbers
function handleQuantityKeydown(e: KeyboardEvent) {
  // Prevent minus (-), plus (+), exponential notation (e, E), decimal point (.)
  if (['-', '+', 'e', 'E', '.'].includes(e.key)) {
    e.preventDefault()
  }
}

function handleQuantityInput(e: Event) {
  const target = e.target as HTMLInputElement
  const clean = target.value.replace(/\D/g, '')
  if (target.value !== clean) {
    target.value = clean
  }
}

function handleQuantityChange(e: Event, itemId: string) {
  const target = e.target as HTMLInputElement
  let num = parseInt(target.value.replace(/\D/g, ''), 10)
  if (isNaN(num) || num < 1) {
    num = 1
  }
  target.value = String(num)
  posStore.updateItemQuantity(itemId, num)
}

// VAT popover state
const isVatPopoverOpen = ref<boolean>(false)
const tempVatPercent = ref<number>(0)

function openVatPopover() {
  if (posStore.currentOrder) {
    tempVatPercent.value = posStore.currentOrder.vat_percent || 0
  }
  isVatPopoverOpen.value = true
}

function applyVat(rate: number) {
  if (posStore.currentOrder) {
    posStore.currentOrder.vat_percent = rate
  }
  isVatPopoverOpen.value = false
}

function removeCustomer() {
  posStore.setCustomer(null)
}
</script>

<template>
  <div class="flex flex-col h-full bg-white select-none">
    <!-- Customer Bar (Căn giữa hoàn hảo trên dưới) -->
    <div class="px-4 py-3 bg-slate-50/90 border-b border-slate-200/80 shrink-0 flex items-center min-h-[64px]">
      <div class="flex items-center justify-between gap-3 w-full">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <div
            class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 border transition-all"
            :class="
              posStore.currentOrder.customer
                ? 'bg-sky-500 text-white border-sky-400 shadow-2xs'
                : 'bg-slate-200 text-slate-500 border-slate-300'
            "
          >
            <CrownOutlined v-if="posStore.currentOrder.customer" class="text-sm" />
            <UserOutlined v-else class="text-sm" />
          </div>

          <div class="min-w-0 flex-1 flex flex-col justify-center leading-normal">
            <div class="flex items-center gap-1.5">
              <span class="text-sm sm:text-base font-bold text-slate-800 truncate leading-snug">
                {{ posStore.currentOrder.customer ? posStore.currentOrder.customer.name : t('pos.walkInCustomer') }}
              </span>
              <button
                v-if="posStore.currentOrder.customer"
                type="button"
                @click="removeCustomer"
                class="text-slate-400 hover:text-rose-500 text-xs transition-colors cursor-pointer"
                :title="t('pos.removeCustomerTitle')"
              >
                <CloseCircleOutlined />
              </button>
            </div>
            <div
              v-if="posStore.currentOrder.customer"
              class="text-xs text-slate-500 truncate mt-0.5 leading-tight !mb-0 !m-0"
              style="margin: 0 !important; margin-top: 2px !important;"
            >
              {{ posStore.currentOrder.customer.phone }} •
              <span class="text-sky-600 font-bold">{{ t('pos.pointsCount', { count: posStore.currentOrder.customer.points || 0 }) }}</span>
              <span v-if="(posStore.currentOrder.customer.debt || 0) > 0" class="text-rose-600 font-bold ml-1">
                • Nợ: {{ formatPrice(posStore.currentOrder.customer.debt) }}
              </span>
            </div>
            <div
              v-else
              class="text-xs text-slate-400 truncate mt-0.5 leading-tight !mb-0 !m-0"
              style="margin: 0 !important; margin-top: 2px !important;"
            >
              {{ t('pos.selectCustomerHint') }}
            </div>
          </div>
        </div>

        <button
          type="button"
          @click="posStore.isCustomerModalOpen = true"
          class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 hover:text-sky-600 border border-slate-200 text-xs sm:text-sm font-semibold shadow-2xs transition-all cursor-pointer shrink-0"
          :title="t('pos.selectCustomerTitle')"
        >
          <UserAddOutlined class="text-sky-500 text-xs sm:text-sm" />
          <span>{{ t('pos.customerBtn') }}</span>
          <span class="text-xs text-slate-400 font-mono hidden sm:inline">F8</span>
        </button>
      </div>
    </div>

    <!-- Cart Items List (Bigger & Friendly Text) -->
    <div class="flex-1 overflow-y-auto px-3.5 py-2.5 divide-y divide-slate-100 admin-main-scroll">
      <!-- Empty Cart State -->
      <div
        v-if="posStore.cartItems.length === 0"
        class="flex flex-col items-center justify-center h-full min-h-[220px] text-slate-400 py-10"
      >
        <div class="w-16 h-16 rounded-2xl bg-slate-100 flex items-center justify-center mb-3 text-slate-300">
          <ShoppingCartOutlined class="text-3xl" />
        </div>
        <p class="font-bold text-slate-700 text-sm sm:text-base">{{ t('pos.emptyCartTitle') }}</p>
        <p class="text-xs text-slate-400 mt-1 text-center max-w-xs">
          {{ t('pos.emptyCartDesc') }}
        </p>
      </div>

      <!-- Item Row -->
      <div
        v-for="item in posStore.cartItems"
        :key="item.id"
        class="py-3 flex items-stretch gap-3 group hover:bg-slate-50/80 -mx-1 px-2 rounded-xl transition-colors"
      >
        <!-- Item Thumbnail -->
        <div
          class="relative w-20 sm:w-24 rounded-xl bg-slate-50 shrink-0 overflow-hidden border border-slate-200/80 flex items-center justify-center"
        >
          <img
            v-if="item.image"
            :src="optimizeImageUrl(item.image, 200)"
            :alt="item.name"
            loading="lazy"
            decoding="async"
            class="absolute inset-0 w-full h-full object-cover"
            @error="(e: any) => (e.target.style.display = 'none')"
          />
          <ShoppingCartOutlined v-else class="text-2xl text-slate-300" />
        </div>

        <!-- Item Details -->
        <div class="flex-1 min-w-0">
          <div class="flex items-start justify-between gap-1.5">
            <h4 class="text-sm sm:text-base font-bold text-slate-800 leading-snug line-clamp-2" :title="item.name">
              {{ item.name }}
            </h4>
            <button
              type="button"
              @click="posStore.removeItem(item.id)"
              class="text-slate-300 hover:text-rose-500 p-0.5 transition-colors cursor-pointer shrink-0"
              :title="t('pos.removeItemTitle')"
            >
              <DeleteOutlined class="text-sm" />
            </button>
          </div>

          <!-- Unit Selector & Unit Price -->
          <div class="flex items-center gap-2 mt-1">
            <a-dropdown v-if="item.available_units.length > 1" trigger="click">
              <span
                class="inline-flex items-center gap-1 text-xs font-semibold text-sky-600 bg-sky-50 hover:bg-sky-100 px-2 py-0.5 rounded-md cursor-pointer border border-sky-200 transition-colors"
              >
                <span>{{ item.unit_name }}</span>
                <DownOutlined class="text-[9px]" />
              </span>
              <template #overlay>
                <a-menu class="!p-1 !rounded-lg text-xs">
                  <a-menu-item
                    v-for="u in item.available_units"
                    :key="u.unit_name"
                    :disabled="
                      u.conversion_rate >
                      posStore.getRemainingBaseStock(item.product_id, item.stock_quantity, item.id) +
                        1e-6
                    "
                    @click="posStore.updateItemUnit(item.id, u.unit_name)"
                    class="!py-2 !px-3"
                  >
                    <div class="flex items-center justify-between gap-4">
                      <div class="min-w-0">
                        <span class="font-medium text-slate-700 text-xs block">{{ u.unit_name }}</span>
                        <span
                          v-if="
                            u.conversion_rate >
                            posStore.getRemainingBaseStock(
                              item.product_id,
                              item.stock_quantity,
                              item.id
                            ) +
                              1e-6
                          "
                          class="text-[10px] text-rose-500 font-medium block leading-tight"
                        >
                          Không đủ tồn
                        </span>
                      </div>
                      <span class="font-bold text-sky-600 text-xs shrink-0">{{ formatPrice(u.selling_price) }}</span>
                    </div>
                  </a-menu-item>
                </a-menu>
              </template>
            </a-dropdown>
            <span
              v-else
              class="text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md font-medium"
            >
              {{ item.unit_name }}
            </span>

            <span class="text-xs text-slate-400">
              {{ formatPrice(item.price) }}
            </span>
          </div>

          <!-- Stepper & Line Total -->
          <div class="flex items-center justify-between mt-2 pt-0.5">
            <div class="flex items-center bg-slate-100 rounded-xl overflow-hidden border border-slate-200">
              <button
                type="button"
                @click="posStore.updateItemQuantity(item.id, item.quantity - 1)"
                class="w-7 h-7 sm:w-8 sm:h-8 flex items-center justify-center text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                :title="t('pos.decreaseOneTitle')"
              >
                <MinusOutlined class="text-xs" />
              </button>
              <input
                type="number"
                min="1"
                :value="item.quantity"
                @keydown="handleQuantityKeydown"
                @input="handleQuantityInput"
                @change="handleQuantityChange($event, item.id)"
                @blur="handleQuantityChange($event, item.id)"
                @wheel.prevent
                class="no-spinner w-10 sm:w-11 h-7 sm:h-8 text-center text-sm font-bold text-slate-800 bg-white border-x border-slate-200 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
              />
              <button
                type="button"
                @click="posStore.updateItemQuantity(item.id, item.quantity + 1)"
                class="w-7 h-7 sm:w-8 sm:h-8 flex items-center justify-center text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer"
                :title="t('pos.increaseOneTitle')"
              >
                <PlusOutlined class="text-xs" />
              </button>
            </div>

            <div class="text-right">
              <span class="text-sm sm:text-base font-black text-slate-900">
                {{ formatPrice(item.price * item.quantity - item.discount) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom: Summary & Bright High-Visibility Grand Total -->
    <div class="bg-slate-50/90 border-t border-slate-200/80 p-3.5 sm:p-4 shrink-0 space-y-3">
      <div class="space-y-1.5 text-xs sm:text-sm">
        <div class="flex items-center justify-between text-slate-600">
          <span>{{ t('pos.subtotalItems', { count: posStore.totalCartItemsCount }) }}</span>
          <span class="font-bold text-slate-800">{{ formatPrice(posStore.subtotal) }}</span>
        </div>

        <div class="flex items-center justify-between text-slate-600">
          <div class="flex items-center gap-1">
            <span>{{ t('pos.discountLabel') }}</span>
            <button
              v-if="isMobile"
              type="button"
              @click="openDiscountPopover"
              class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer"
            >
              {{ t('pos.editBtn') }}
            </button>
            <a-popover
              v-else
              v-model:open="isDiscountPopoverOpen"
              trigger="click"
              placement="top"
              :title="t('pos.discountSettingsTitle')"
            >
              <template #content>
                <div class="w-64 space-y-2.5 p-1">
                  <div class="flex rounded-lg bg-slate-100 p-0.5 border border-slate-200">
                    <button
                      type="button"
                      @click="setDiscountType('amount')"
                      class="flex-1 py-1 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                      :class="tempDiscountType === 'amount' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600'"
                    >
                      {{ t('pos.vndUnit') }}
                    </button>
                    <button
                      type="button"
                      @click="setDiscountType('percent')"
                      class="flex-1 py-1 text-xs font-semibold rounded-md transition-colors cursor-pointer"
                      :class="tempDiscountType === 'percent' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600'"
                    >
                      {{ t('pos.percentUnit') }}
                    </button>
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">
                      {{ tempDiscountType === 'amount' ? t('pos.discountAmountLabel') : t('pos.discountPercentLabel') }}
                    </label>
                    <a-input-number
                      v-model:value="tempDiscountValue"
                      :min="0"
                      :max="tempDiscountType === 'percent' ? 100 : posStore.subtotal"
                      class="!w-full"
                      :formatter="(val: any) => tempDiscountType === 'amount' ? priceInputFormatter(val) : val"
                      :parser="(val: any) => parseDiscountInput(val)"
                      @focus="isDiscountInputFocused = true"
                      @blur="isDiscountInputFocused = false"
                    />
                  </div>
                  <div class="flex justify-end gap-1.5 pt-1">
                    <button
                      type="button"
                      @click="isDiscountPopoverOpen = false"
                      class="px-2.5 py-1 text-xs font-medium rounded-lg text-slate-600 hover:bg-slate-100 cursor-pointer"
                    >
                      {{ t('pos.cancelBtn') }}
                    </button>
                    <button
                      type="button"
                      :disabled="isDiscountInputFocused"
                      @click="applyDiscount"
                      class="px-3 py-1 text-xs font-bold rounded-lg transition-all shadow-xs"
                      :class="
                        isDiscountInputFocused
                          ? 'bg-slate-200 text-slate-400 cursor-not-allowed opacity-60'
                          : 'bg-sky-500 hover:bg-sky-600 text-white cursor-pointer active:scale-95'
                      "
                    >
                      {{ t('pos.applyBtn') }}
                    </button>
                  </div>
                </div>
              </template>
              <button
                type="button"
                @click="openDiscountPopover"
                class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer"
              >
                {{ t('pos.editBtn') }}
              </button>
            </a-popover>
          </div>
          <span class="font-bold text-rose-500">
            -{{ formatPrice(posStore.discountAmount) }}
          </span>
        </div>

        <div class="flex items-center justify-between text-slate-600">
          <div class="flex items-center gap-1">
            <span>{{ t('pos.vatLabel') }}</span>
            <button
              v-if="isMobile"
              type="button"
              @click="openVatPopover"
              class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer"
            >
              ({{ posStore.currentOrder.vat_percent }}%)
            </button>
            <a-popover
              v-else
              v-model:open="isVatPopoverOpen"
              trigger="click"
              placement="top"
              :title="t('pos.vatSelectTitle')"
            >
              <template #content>
                <div class="flex flex-col gap-1 w-48 p-0.5">
                  <button
                    v-for="rate in [0, 8, 10]"
                    :key="rate"
                    type="button"
                    @click="applyVat(rate)"
                    class="w-full px-3 py-2 rounded-lg text-xs font-semibold text-left flex items-center justify-between hover:bg-slate-100 cursor-pointer transition-colors"
                    :class="posStore.currentOrder.vat_percent === rate ? 'text-sky-600 font-bold bg-sky-50' : 'text-slate-700'"
                  >
                    <span>{{ rate === 0 ? t('pos.vatZero') : `${rate}%` }}</span>
                    <CheckOutlined v-if="posStore.currentOrder.vat_percent === rate" class="text-xs" />
                  </button>
                </div>
              </template>
              <button
                type="button"
                @click="openVatPopover"
                class="text-sky-600 hover:text-sky-700 underline text-xs font-semibold cursor-pointer"
              >
                ({{ posStore.currentOrder.vat_percent }}%)
              </button>
            </a-popover>
          </div>
          <span class="font-bold text-slate-700">
            {{ formatPrice(posStore.vatAmount) }}
          </span>
        </div>
      </div>

      <!-- Mobile Discount Bottom Sheet -->
      <a-drawer
        v-if="isMobile"
        v-model:open="isDiscountPopoverOpen"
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
          <span class="text-sm font-bold text-slate-800">{{ t('pos.discountSettingsTitle') }}</span>
          <AppCloseButton @click="isDiscountPopoverOpen = false" />
        </div>

        <div class="p-3.5 space-y-3">
          <div class="grid grid-cols-2 rounded-2xl bg-slate-200/70 p-1 gap-1">
            <button
              type="button"
              @click="setDiscountType('amount')"
              class="py-2 text-xs font-semibold rounded-xl transition-all cursor-pointer"
              :class="tempDiscountType === 'amount' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600'"
            >
              {{ t('pos.vndUnit') }}
            </button>
            <button
              type="button"
              @click="setDiscountType('percent')"
              class="py-2 text-xs font-semibold rounded-xl transition-all cursor-pointer"
              :class="tempDiscountType === 'percent' ? 'bg-white shadow-xs text-sky-600' : 'text-slate-600'"
            >
              {{ t('pos.percentUnit') }}
            </button>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
              {{ tempDiscountType === 'amount' ? t('pos.discountAmountLabel') : t('pos.discountPercentLabel') }}
            </label>
            <a-input-number
              v-model:value="tempDiscountValue"
              size="large"
              :min="0"
              :max="tempDiscountType === 'percent' ? 100 : posStore.subtotal"
              class="!w-full"
              :formatter="(val: any) => tempDiscountType === 'amount' ? priceInputFormatter(val) : val"
              :parser="(val: any) => parseDiscountInput(val)"
              @focus="isDiscountInputFocused = true"
              @blur="isDiscountInputFocused = false"
            />
          </div>
        </div>

        <div class="px-4 py-3 bg-white border-t border-slate-200 grid grid-cols-2 gap-2.5 pb-safe">
          <button
            type="button"
            @click="isDiscountPopoverOpen = false"
            class="h-10 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs font-semibold cursor-pointer"
          >
            {{ t('pos.cancelBtn') }}
          </button>
          <button
            type="button"
            :disabled="isDiscountInputFocused"
            @click="applyDiscount"
            class="h-10 rounded-xl text-xs font-bold transition-all"
            :class="
              isDiscountInputFocused
                ? 'bg-slate-200 text-slate-400 cursor-not-allowed opacity-60'
                : 'bg-sky-600 hover:bg-sky-700 text-white cursor-pointer'
            "
          >
            {{ t('pos.applyBtn') }}
          </button>
        </div>
      </a-drawer>

      <!-- Mobile VAT Bottom Sheet -->
      <a-drawer
        v-if="isMobile"
        v-model:open="isVatPopoverOpen"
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
          <span class="text-sm font-bold text-slate-800">{{ t('pos.vatSelectTitle') }}</span>
          <AppCloseButton @click="isVatPopoverOpen = false" />
        </div>

        <div class="p-3.5 space-y-2 pb-safe">
          <button
            v-for="rate in [0, 8, 10]"
            :key="rate"
            type="button"
            @click="applyVat(rate)"
            class="w-full px-4 py-3 rounded-2xl border text-sm font-semibold text-left flex items-center justify-between transition-colors cursor-pointer"
            :class="
              posStore.currentOrder.vat_percent === rate
                ? 'bg-sky-50 border-sky-300 text-sky-700 font-bold'
                : 'bg-white border-slate-200/90 text-slate-700 hover:bg-slate-50'
            "
          >
            <span>{{ rate === 0 ? t('pos.vatZero') : `${rate}%` }}</span>
            <CheckOutlined v-if="posStore.currentOrder.vat_percent === rate" class="text-sky-600 text-sm" />
          </button>
        </div>
      </a-drawer>

      <!-- Bright High-Visibility Grand Total Card (Thiết kế lại sáng sủa, cực kỳ dễ nhìn) -->
      <div
        class="rounded-2xl p-3.5 sm:p-4 bg-sky-50/90 border-2 border-sky-400 shadow-xs flex items-center justify-between"
      >
        <div>
          <span class="text-xs sm:text-sm font-black tracking-wide uppercase text-sky-950 block">
            {{ t('pos.customerMustPay') }}
          </span>
          <span class="text-xs text-sky-700 mt-0.5 block font-medium">
            {{ t('pos.includedVatDiscount') }}
          </span>
        </div>
        <div class="text-right">
          <span class="text-2xl sm:text-3xl font-black text-sky-600 tracking-tight block">
            {{ formatPrice(posStore.totalAmount) }}
          </span>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-2.5 pt-0.5">
        <button
          type="button"
          @click="posStore.clearCart"
          :disabled="posStore.cartItems.length === 0"
          :title="t('pos.clearCartTitle')"
          class="w-12 h-12 rounded-xl border border-slate-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 hover:border-rose-300 flex items-center justify-center transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0"
        >
          <DeleteOutlined class="text-base" />
        </button>

        <button
          type="button"
          @click="posStore.processPayment(false, 'debt')"
          :disabled="!posStore.currentOrder.customer || posStore.cartItems.length === 0 || posStore.isProcessingPayment"
          class="h-12 px-3.5 sm:px-4 rounded-xl bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-white font-bold text-sm flex items-center justify-center shadow-md shadow-amber-500/20 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0"
          :title="posStore.currentOrder.customer ? 'Ghi nợ đơn hàng cho khách hàng' : 'Vui lòng chọn khách hàng để ghi nợ'"
        >
          Ghi nợ
        </button>

        <button
          type="button"
          @click="posStore.processPayment()"
          :disabled="posStore.cartItems.length === 0 || posStore.isProcessingPayment"
          class="flex-1 h-12 rounded-xl bg-sky-500 hover:bg-sky-600 active:bg-sky-700 text-white font-black text-base flex items-center justify-between px-4 sm:px-5 shadow-md shadow-sky-500/25 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
        >
          <span>{{ posStore.isProcessingPayment ? t('pos.savingOrder') : t('pos.checkoutBtn') }}</span>
          <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-lg bg-white/20 text-white text-xs font-mono font-bold">
              F9
            </span>
          </div>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.no-spinner::-webkit-inner-spin-button,
.no-spinner::-webkit-outer-spin-button,
input[type='number']::-webkit-inner-spin-button,
input[type='number']::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}
.no-spinner,
input[type='number'] {
  -moz-appearance: textfield;
}
</style>
