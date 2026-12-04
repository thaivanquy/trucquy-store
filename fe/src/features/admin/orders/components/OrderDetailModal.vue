<script setup lang="ts">
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { computed } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { PhoneOutlined, UserOutlined } from '@ant-design/icons-vue'
import type { Order, OrderPaymentMethod } from '../types'
import { useI18n } from '@/i18n'
import { formatPrice, formatNumber } from '@/utils/format'
import { formatOrderDateTime, getOrderTypeColor, getPaymentMethodColor } from '../utils'

const { t } = useI18n()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

interface Props {
  visible: boolean
  order: Order | null
}

const props = defineProps<Props>()

interface Emits {
  (e: 'update:visible', val: boolean): void
}

const emit = defineEmits<Emits>()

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

function handleClose() {
  emit('update:visible', false)
}
</script>

<template>
  <component
    :is="isMobile ? 'a-drawer' : 'a-modal'"
    :open="visible"
    v-bind="
      isMobile
        ? {
            placement: 'bottom',
            height: '90vh',
            closable: false,
            bodyStyle: { padding: 0, display: 'flex', flexDirection: 'column', height: '100%' },
            contentWrapperStyle: { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' },
          }
        : {
            footer: null,
            centered: true,
            width: 580,
          }
    "
    class="!rounded-2xl"
    @close="handleClose"
    @cancel="handleClose"
  >
    <template v-if="!isMobile" #title>
      <div class="flex flex-wrap items-center gap-2 pr-6">
        <span class="font-bold text-slate-800">{{ t('order.detailTitle') }}</span>
        <span
          v-if="order"
          class="font-mono text-xs font-semibold px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200"
        >
          {{ order.code }}
        </span>
        <span v-if="order?.created_at" class="text-xs font-normal text-slate-400">
          • {{ formatOrderDateTime(order.created_at) }}
        </span>
      </div>
    </template>

    <div v-if="order" class="flex flex-col h-full" :class="isMobile ? 'bg-slate-50' : 'gap-4 pt-2'">
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <div
        v-if="isMobile"
        class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0"
      >
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="font-bold text-sm text-slate-800 truncate">{{ t('order.detailTitle') }}</span>
            <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 shrink-0">
              {{ order.code }}
            </span>
          </div>
          <p v-if="order.created_at" class="text-[11px] text-slate-400 mt-0.5">
            {{ formatOrderDateTime(order.created_at) }}
          </p>
        </div>
        <AppCloseButton @click="handleClose" />
      </div>

      <div :class="isMobile ? 'flex-1 overflow-y-auto p-3.5 flex flex-col gap-3.5' : 'flex flex-col gap-4'">
        <!-- Customer & Channel/Cashier Info -->
        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
          <div class="p-2.5 sm:p-3 rounded-xl bg-white sm:bg-slate-50 border border-slate-200/70 flex flex-col gap-0.5 min-w-0">
            <span class="text-[10px] sm:text-[11px] font-medium text-slate-400 uppercase tracking-wider truncate">
              {{ t('order.customerLabel') }}
            </span>
            <span class="font-bold text-slate-800 text-xs sm:text-sm truncate inline-flex items-center gap-1">
              <UserOutlined class="text-slate-400 text-[11px] shrink-0" />
              <span class="truncate">{{ order.customer_name || t('order.walkInCustomer') }}</span>
            </span>
            <span v-if="order.customer_phone" class="text-[11px] sm:text-xs text-slate-500 truncate inline-flex items-center gap-1">
              <PhoneOutlined class="text-slate-400 text-[10px] shrink-0" />
              {{ order.customer_phone }}
            </span>
          </div>

          <div class="p-2.5 sm:p-3 rounded-xl bg-white sm:bg-slate-50 border border-slate-200/70 flex flex-col gap-1 items-end text-right min-w-0">
            <span class="text-[10px] sm:text-[11px] font-medium text-slate-400 uppercase tracking-wider truncate max-w-full">
              {{ t('order.channelCashierLabel') }}
            </span>
            <div class="flex items-center justify-end gap-1.5 min-w-0 max-w-full">
              <a-tag :color="getOrderTypeColor(order.order_type)" class="!mr-0 !text-[10px] sm:!text-xs uppercase font-semibold shrink-0">
                {{ order.order_type === 'pos' ? t('order.typePos') : t('order.typeOnline') }}
              </a-tag>
              <span v-if="order.cashier_name" class="text-xs font-semibold text-slate-700 truncate">
                {{ order.cashier_name }}
              </span>
            </div>
            <span class="text-[11px] text-slate-400">
              {{ t('order.totalItemsCount', { count: order.total_items }) }}
            </span>
          </div>
        </div>

        <!-- Order Items -->
        <div class="rounded-xl border border-slate-200/80 overflow-hidden bg-white">
          <div class="bg-slate-50 px-3.5 py-2 flex items-center justify-between text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
            <span>{{ t('order.itemsHeader', { count: order.items?.length || 0 }) }}</span>
            <span>{{ t('order.lineTotalHeader') }}</span>
          </div>
          <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto">
            <div
              v-for="(item, idx) in order.items"
              :key="item.id"
              class="flex items-center justify-between gap-3 px-3.5 py-2.5 text-xs bg-white"
            >
              <div class="flex items-start gap-2.5 min-w-0">
                <span class="w-5 h-5 rounded-md bg-slate-100 text-slate-500 text-[11px] font-semibold flex items-center justify-center shrink-0 mt-0.5">
                  {{ idx + 1 }}
                </span>
                <div class="min-w-0">
                  <div class="font-semibold text-slate-800 leading-snug">
                    {{ item.product_name }}
                  </div>
                  <div class="text-[11px] text-slate-400 mt-0.5 flex flex-wrap items-center gap-x-1.5">
                    <span v-if="item.product_code" class="font-mono text-slate-500">{{ item.product_code }} •</span>
                    <span>{{ formatNumber(item.quantity) }} {{ item.unit_name || '' }} × {{ formatPrice(item.unit_price) }}</span>
                    <span v-if="item.discount_amount > 0" class="text-rose-500 font-medium">
                      (-{{ formatPrice(item.discount_amount) }})
                    </span>
                  </div>
                </div>
              </div>
              <div class="font-bold text-slate-800 shrink-0 tabular-nums">
                {{ formatPrice(item.total_price) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Payment Summary -->
        <div class="rounded-xl bg-white sm:bg-slate-50 border border-slate-200/70 p-3.5 flex flex-col gap-2 text-xs">
          <div class="flex items-center justify-between text-slate-500">
            <span>{{ t('order.subtotalLabel') }}</span>
            <span class="font-medium text-slate-700 tabular-nums">{{ formatPrice(order.subtotal) }}</span>
          </div>
          <div v-if="order.discount_amount > 0" class="flex items-center justify-between text-rose-500">
            <span>
              {{ t('order.discountLabel') }}
              <span v-if="order.discount_type === 'percent' && order.discount_value > 0" class="text-[11px]">
                ({{ order.discount_value }}%)
              </span>
            </span>
            <span class="font-medium tabular-nums">-{{ formatPrice(order.discount_amount) }}</span>
          </div>
          <div v-if="order.vat_amount > 0" class="flex items-center justify-between text-slate-500">
            <span>
              {{ t('order.vatLabel') }}
              <span v-if="order.vat_percent > 0" class="text-[11px]">({{ order.vat_percent }}%)</span>
            </span>
            <span class="font-medium text-slate-700 tabular-nums">{{ formatPrice(order.vat_amount) }}</span>
          </div>
          <div class="flex items-center justify-between text-slate-500">
            <span>{{ t('order.paymentMethodLabel') }}</span>
            <a-tag :color="getPaymentMethodColor(order.payment_method)" class="!mr-0 !text-[11px] font-medium">
              {{ formatPaymentMethod(order.payment_method) }}
            </a-tag>
          </div>
          <div v-if="order.note" class="flex items-start justify-between gap-4 text-slate-500">
            <span class="shrink-0">{{ t('order.noteLabel') }}</span>
            <span class="text-right text-slate-700">{{ order.note }}</span>
          </div>

          <div class="flex items-center justify-between pt-2.5 mt-0.5 border-t border-dashed border-slate-200">
            <span class="text-sm font-bold text-slate-800">{{ t('order.grandTotalLabel') }}</span>
            <span class="text-lg font-black text-sky-600 tabular-nums">{{ formatPrice(order.total_amount) }}</span>
          </div>
        </div>
      </div>

      <div :class="isMobile ? 'px-4 py-3 bg-white border-t border-slate-200 shrink-0 pb-safe' : 'flex justify-end'">
        <button
          type="button"
          @click="handleClose"
          class="h-10 sm:h-9 px-5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
          :class="isMobile ? 'w-full' : ''"
        >
          {{ t('order.closeBtn') }}
        </button>
      </div>
    </div>
  </component>
</template>
