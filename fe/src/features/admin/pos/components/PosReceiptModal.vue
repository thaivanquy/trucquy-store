<script setup lang="ts">
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { PrinterOutlined } from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'
import { formatPrice } from '@/utils/format'

const { t } = useI18n()
const posStore = usePosStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

function handlePrint() {
  window.print()
}

function handleClose() {
  posStore.isReceiptModalOpen = false
}
</script>

<template>
  <component
    :is="isMobile ? 'a-drawer' : 'a-modal'"
    v-model:open="posStore.isReceiptModalOpen"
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
            title: null,
            footer: null,
            width: 420,
            centered: true,
            destroyOnClose: true,
          }
    "
    class="pos-receipt-modal"
  >
    <div v-if="posStore.currentReceipt" class="flex flex-col h-full" :class="isMobile ? 'bg-slate-50' : 'py-2'">
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <div :class="isMobile ? 'flex-1 overflow-y-auto p-3.5' : ''">
      <!-- Receipt Preview Sheet (K80 Standard 80mm format) -->
      <div
        id="pos-printable-receipt"
        class="bg-white p-5 rounded-xl border border-slate-200 text-slate-800 font-mono text-[12px] leading-relaxed shadow-xs"
      >
        <!-- Store Header -->
        <div class="text-center pb-3 border-b border-dashed border-slate-300">
          <h2 class="text-base font-black tracking-tight uppercase text-slate-900 font-sans">
            {{ posStore.currentReceipt.store_info.name }}
          </h2>
          <p class="text-[11px] text-slate-600 mt-0.5">
            {{ posStore.currentReceipt.store_info.address }}
          </p>
          <p class="text-[11px] text-slate-600">
            {{ t('pos.receiptPhonePrefix') }} {{ posStore.currentReceipt.store_info.phone }} • {{ t('pos.receiptHotlinePrefix') }} {{ posStore.currentReceipt.store_info.hotline }}
          </p>
          <div class="mt-2 text-center">
            <span class="text-sm font-bold tracking-wider uppercase font-sans border-y border-slate-800 py-0.5 px-3 inline-block">
              {{ t('pos.receiptTitle') }}
            </span>
          </div>
        </div>

        <!-- Order Meta -->
        <div class="py-2.5 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div class="flex justify-between">
            <span>{{ t('pos.receiptOrderCode') }}</span>
            <strong class="text-slate-900">{{ posStore.currentReceipt.order_code }}</strong>
          </div>
          <div class="flex justify-between">
            <span>{{ t('pos.receiptTime') }}</span>
            <span>{{ posStore.currentReceipt.created_at }}</span>
          </div>
          <div class="flex justify-between">
            <span>{{ t('pos.receiptCashier') }}</span>
            <span>{{ posStore.currentReceipt.cashier_name }}</span>
          </div>
          <div class="flex justify-between">
            <span>{{ t('pos.receiptCustomer') }}</span>
            <span>
              {{ posStore.currentReceipt.customer_name }}
              {{ posStore.currentReceipt.customer_phone ? `(${posStore.currentReceipt.customer_phone})` : '' }}
            </span>
          </div>
        </div>

        <!-- Items Table -->
        <div class="py-2.5 border-b border-dashed border-slate-300">
          <div class="grid grid-cols-12 font-bold text-slate-900 pb-1.5 border-b border-slate-200 text-[11px]">
            <span class="col-span-6">{{ t('pos.receiptItemName') }}</span>
            <span class="col-span-2 text-center">{{ t('pos.receiptQty') }}</span>
            <span class="col-span-4 text-right">{{ t('pos.receiptAmount') }}</span>
          </div>

          <div class="divide-y divide-slate-100 py-1">
            <div
              v-for="(item, idx) in posStore.currentReceipt.items"
              :key="idx"
              class="py-1.5 text-[11px]"
            >
              <div class="font-bold text-slate-900 font-sans">
                {{ item.name }}
              </div>
              <div class="grid grid-cols-12 text-slate-600 text-[10px] mt-0.5">
                <span class="col-span-6">
                  {{ item.unit_name }} • {{ formatPrice(item.price) }}
                  <span v-if="item.discount > 0" class="text-rose-500 font-semibold">
                    (-{{ formatPrice(item.discount) }})
                  </span>
                </span>
                <span class="col-span-2 text-center font-bold text-slate-800">
                  x{{ item.quantity }}
                </span>
                <span class="col-span-4 text-right font-bold text-slate-900">
                  {{ formatPrice(item.total) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Calculations -->
        <div class="py-2.5 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div class="flex justify-between">
            <span>{{ t('pos.receiptTotalItems', { count: posStore.currentReceipt.total_items }) }}</span>
            <span>{{ formatPrice(posStore.currentReceipt.subtotal) }}</span>
          </div>
          <div v-if="posStore.currentReceipt.discount_amount > 0" class="flex justify-between text-rose-600">
            <span>{{ t('pos.receiptDiscount') }}</span>
            <span>-{{ formatPrice(posStore.currentReceipt.discount_amount) }}</span>
          </div>
          <div v-if="posStore.currentReceipt.vat_amount > 0" class="flex justify-between">
            <span>{{ t('pos.receiptVat') }}</span>
            <span>{{ formatPrice(posStore.currentReceipt.vat_amount) }}</span>
          </div>
          <div class="flex justify-between text-sm font-black pt-1 border-t border-slate-800 text-slate-900 font-sans">
            <span>{{ t('pos.receiptGrandTotal') }}</span>
            <span>{{ formatPrice(posStore.currentReceipt.final_total) }}</span>
          </div>
        </div>

        <!-- Payment details -->
        <div class="py-2 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div class="flex justify-between">
            <span>{{ t('pos.receiptPaymentMethod') }}</span>
            <span class="font-bold">{{ posStore.currentReceipt.payment_method_label }}</span>
          </div>
          <div class="flex justify-between">
            <span>{{ t('pos.receiptCustomerPaid') }}</span>
            <span>{{ formatPrice(posStore.currentReceipt.customer_paid) }}</span>
          </div>
          <div class="flex justify-between font-bold text-slate-900">
            <span>{{ t('pos.receiptChange') }}</span>
            <span>{{ formatPrice(posStore.currentReceipt.change_amount) }}</span>
          </div>
        </div>

        <!-- Note if any -->
        <div v-if="posStore.currentReceipt.note" class="py-1 text-[11px] text-slate-500 italic">
          {{ t('pos.receiptNote', { note: posStore.currentReceipt.note }) }}
        </div>

        <!-- Footer Thank you -->
        <div class="text-center pt-3 text-[11px] space-y-1">
          <p class="font-bold font-sans">{{ t('pos.receiptThankYou') }}</p>
          <p class="text-[10px] text-slate-400">{{ t('pos.receiptCheckBeforeLeave') }}</p>
          <div class="pt-1 flex justify-center">
            <span class="text-[10px] tracking-widest font-mono text-slate-400">
              * * * {{ posStore.currentReceipt.order_code }} * * *
            </span>
          </div>
        </div>
      </div>
      </div>

      <!-- Action buttons -->
      <div
        class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 shrink-0"
        :class="isMobile ? 'px-4 py-3 bg-white border-t border-slate-200 pb-safe' : 'mt-4'"
      >
        <button
          type="button"
          @click="handleClose"
          class="px-4 h-10 sm:h-9 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition-colors cursor-pointer"
        >
          {{ t('pos.closeBtn') }}
        </button>
        <button
          type="button"
          @click="handlePrint"
          class="px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs flex items-center justify-center gap-2 shadow-xs transition-all cursor-pointer"
        >
          <PrinterOutlined class="text-sm" />
          <span>{{ t('pos.printBtn') }}</span>
        </button>
      </div>
    </div>
  </component>
</template>

<style>
@media print {
  body * {
    visibility: hidden;
  }
  #pos-printable-receipt,
  #pos-printable-receipt * {
    visibility: visible;
  }
  #pos-printable-receipt {
    position: absolute;
    left: 0;
    top: 0;
    width: 80mm !important;
    margin: 0;
    padding: 10px;
    box-shadow: none;
    border: none;
  }
}
</style>
