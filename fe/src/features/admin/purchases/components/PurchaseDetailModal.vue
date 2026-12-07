<script setup lang="ts">
import { ref, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  CheckCircleOutlined,
  CloseCircleOutlined,
  DollarOutlined,
  HistoryOutlined,
  PhoneOutlined,
  ShopOutlined,
  UserOutlined,
} from '@ant-design/icons-vue'
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { priceInputFormatter, priceInputParser, stripNumberCommas } from '@/utils/common'
import { useToast } from '@/composables/useToast'
import { purchaseService } from '../services/purchaseService'
import type { Purchase } from '../types'
import {
  getPurchasePaymentLabel,
  getPurchaseStatusColor,
  getPurchaseStatusLabel,
} from '../utils'

const props = defineProps<{
  visible: boolean
  purchase: Purchase | null
}>()

const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void
  (e: 'updated', purchase: Purchase): void
}>()

const toast = useToast()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const isActionLoading = ref(false)
const isPayFormOpen = ref(false)
const payAmount = ref<number>(0)
const payMethod = ref<'cash' | 'transfer' | 'card'>('cash')
function nowDateTimeStr(): string {
  const d = new Date()
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

const payDate = ref<string>(nowDateTimeStr())
const payNote = ref<string>('')
const isPaying = ref(false)

watch(
  () => [props.visible, props.purchase?.id] as const,
  ([vis]) => {
    if (vis) {
      isPayFormOpen.value = false
    }
  }
)

function openPayForm() {
  if (!props.purchase) return
  payAmount.value = props.purchase.debt_amount
  payMethod.value = 'cash'
  payDate.value = nowDateTimeStr()
  payNote.value = ''
  isPayFormOpen.value = true
}

async function handleConfirmPay() {
  if (!props.purchase) return
  const cleanAmount = stripNumberCommas(payAmount.value, 0)
  if (!cleanAmount || cleanAmount <= 0) {
    toast.warning('Vui lòng nhập số tiền thanh toán lớn hơn 0')
    return
  }

  isPaying.value = true
  try {
    const updated = await purchaseService.payPurchase(props.purchase.id, {
      amount: cleanAmount,
      payment_method: payMethod.value,
      payment_date: payDate.value,
      note: payNote.value.trim() || undefined,
    })
    isPayFormOpen.value = false
    toast.success('Thanh toán công nợ nhà cung cấp thành công')
    emit('updated', updated)
  } catch (err: unknown) {
    const msg =
      (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
      'Có lỗi xảy ra khi thanh toán công nợ'
    toast.error(msg)
  } finally {
    isPaying.value = false
  }
}

function handleClose() {
  emit('update:visible', false)
}

async function handleComplete() {
  if (!props.purchase) return
  isActionLoading.value = true
  try {
    const updated = await purchaseService.completePurchase(props.purchase.id)
    toast.success(`Đã hoàn thành nhập kho phiếu ${updated.code}`)
    emit('updated', updated)
  } catch (err: unknown) {
    const msg =
      (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
      'Không thể hoàn thành phiếu nhập'
    toast.error(msg)
  } finally {
    isActionLoading.value = false
  }
}

async function handleCancel() {
  if (!props.purchase) return
  isActionLoading.value = true
  try {
    const updated = await purchaseService.cancelPurchase(props.purchase.id)
    toast.success(`Đã hủy phiếu nhập ${updated.code}`)
    emit('updated', updated)
  } catch (err: unknown) {
    const msg =
      (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
      'Không thể hủy phiếu nhập'
    toast.error(msg)
  } finally {
    isActionLoading.value = false
  }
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
            closable: false,
            centered: true,
            width: 620,
          }
    "
    class="!rounded-2xl"
    @close="handleClose"
    @cancel="handleClose"
  >
    <template v-if="!isMobile" #title>
      <div class="flex items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2 min-w-0">
          <span class="font-bold text-slate-800">Chi tiết phiếu nhập kho</span>
          <span
            v-if="purchase"
            class="font-mono text-xs font-semibold px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200"
          >
            {{ purchase.code }}
          </span>
          <a-tag v-if="purchase" :color="getPurchaseStatusColor(purchase.status)" class="!m-0">
            {{ getPurchaseStatusLabel(purchase.status) }}
          </a-tag>
          <span v-if="purchase?.purchased_at_formatted || purchase?.created_at_formatted" class="text-xs font-normal text-slate-400">
            • {{ purchase.purchased_at_formatted ?? purchase.created_at_formatted ?? '' }}
          </span>
        </div>
        <AppCloseButton @click="handleClose" />
      </div>
    </template>

    <div v-if="purchase" class="flex flex-col h-full" :class="isMobile ? 'bg-slate-50' : 'gap-4 pt-2'">
      <!-- Mobile Handle + Header -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>
      <div
        v-if="isMobile"
        class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between gap-2 shrink-0"
      >
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <span class="font-bold text-sm text-slate-800 truncate">Chi tiết phiếu nhập</span>
            <span class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 shrink-0">
              {{ purchase.code }}
            </span>
            <a-tag :color="getPurchaseStatusColor(purchase.status)" class="!m-0 !text-[10px]">
              {{ getPurchaseStatusLabel(purchase.status) }}
            </a-tag>
          </div>
          <p v-if="purchase.purchased_at_formatted || purchase.created_at_formatted" class="text-[11px] text-slate-400 mt-0.5 mb-0">
            {{ purchase.purchased_at_formatted ?? purchase.created_at_formatted ?? '' }}
          </p>
        </div>
        <AppCloseButton @click="handleClose" />
      </div>

      <!-- Body -->
      <div :class="isMobile ? 'flex-1 overflow-y-auto p-3.5 space-y-3' : 'space-y-4'">
        <!-- Meta Grid -->
        <div class="bg-white rounded-xl border border-slate-200/80 p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
          <div class="flex items-start gap-2.5">
            <ShopOutlined class="text-sky-500 mt-0.5 shrink-0" />
            <div class="min-w-0">
              <div class="text-[11px] text-slate-400">Nhà cung cấp</div>
              <div class="font-semibold text-slate-800 truncate">{{ purchase.supplier_name || '' }}</div>
              <div v-if="purchase.supplier_phone" class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                <PhoneOutlined class="text-[10px]" /> {{ purchase.supplier_phone }}
              </div>
            </div>
          </div>

          <div class="flex items-start gap-2.5">
            <UserOutlined class="text-sky-500 mt-0.5 shrink-0" />
            <div class="min-w-0">
              <div class="text-[11px] text-slate-400">Người nhập & Thanh toán</div>
              <div class="font-semibold text-slate-800 truncate">{{ purchase.staff_name || '' }}</div>
              <div class="text-xs text-slate-500 mt-0.5">
                {{ getPurchasePaymentLabel(purchase.payment_method) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Items List -->
        <div class="bg-white rounded-xl border border-slate-200/80 overflow-hidden">
          <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between text-xs font-semibold text-slate-600">
            <span>Danh sách sản phẩm ({{ purchase.items?.length || 0 }} dòng)</span>
            <span>Tổng SL: {{ purchase.total_items_formatted ?? '' }}</span>
          </div>

          <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
            <div
              v-for="(item, idx) in purchase.items || []"
              :key="item.id"
              class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm"
            >
              <div class="min-w-0 flex-1">
                <div class="font-semibold text-slate-800 truncate">
                  <span class="text-slate-400 font-normal mr-1">#{{ idx + 1 }}</span>
                  {{ item.product_name }}
                </div>
                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap gap-x-2">
                  <span v-if="item.product_code" class="font-mono">{{ item.product_code }}</span>
                  <span>
                    {{ item.quantity_formatted ?? '' }} {{ item.unit_name || '' }} × {{ item.unit_price_formatted ?? '' }}
                  </span>
                </div>
              </div>
              <div class="font-bold text-slate-800 shrink-0">
                {{ item.total_price_formatted ?? '' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Totals Summary -->
        <div class="bg-white rounded-xl border border-slate-200/80 p-3.5 space-y-1.5 text-xs sm:text-sm">
          <div class="flex justify-between text-slate-600">
            <span>Tổng tiền hàng</span>
            <span class="font-semibold text-slate-800">{{ purchase.subtotal_formatted ?? '' }}</span>
          </div>
          <div v-if="purchase.discount_amount > 0" class="flex justify-between text-slate-600">
            <span>Giảm giá</span>
            <span class="font-semibold text-rose-500">-{{ purchase.discount_amount_formatted ?? '' }}</span>
          </div>
          <div v-if="purchase.other_fee > 0" class="flex justify-between text-slate-600">
            <span>Chi phí khác</span>
            <span class="font-semibold text-slate-800">{{ purchase.other_fee_formatted ?? '' }}</span>
          </div>
          <div class="border-t border-slate-100 pt-2 flex justify-between items-center">
            <span class="font-bold text-slate-800">Tổng thanh toán</span>
            <span class="text-base sm:text-lg font-black text-sky-600">{{ purchase.total_amount_formatted ?? '' }}</span>
          </div>
          <div class="flex justify-between text-xs text-slate-500">
            <span>Đã trả NCC</span>
            <span class="font-semibold text-emerald-600">{{ purchase.paid_amount_formatted ?? '' }}</span>
          </div>
          <div v-if="purchase.debt_amount > 0" class="flex justify-between text-xs text-amber-600 font-semibold">
            <span>Còn nợ NCC</span>
            <span>{{ purchase.debt_amount_formatted ?? '' }}</span>
          </div>
          <div v-if="purchase.note" class="pt-2 border-t border-slate-100 text-xs text-slate-500">
            <span class="font-semibold text-slate-700">Ghi chú:</span> {{ purchase.note }}
          </div>
        </div>

        <!-- Inline Debt Payment Form -->
        <div v-if="isPayFormOpen && purchase.debt_amount > 0" class="bg-sky-50/80 rounded-xl border border-sky-200 p-3.5 space-y-3">
          <div class="flex items-center justify-between">
            <span class="text-xs sm:text-sm font-bold text-slate-800">Thanh toán công nợ NCC</span>
            <AppCloseButton @click="isPayFormOpen = false" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Số tiền trả</label>
              <a-input-number
                v-model:value="payAmount"
                :min="1"
                :max="purchase.debt_amount"
                class="!w-full"
                :formatter="priceInputFormatter"
                :parser="priceInputParser"
              />
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Phương thức</label>
              <a-select v-model:value="payMethod" class="w-full">
                <a-select-option value="cash">Tiền mặt</a-select-option>
                <a-select-option value="transfer">Chuyển khoản</a-select-option>
                <a-select-option value="card">Thẻ</a-select-option>
              </a-select>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ngày thanh toán</label>
              <a-date-picker
                v-model:value="payDate"
                show-time
                value-format="YYYY-MM-DD HH:mm:ss"
                format="DD-MM-YYYY HH:mm"
                :allow-clear="false"
                class="!w-full"
              />
            </div>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center gap-2">
            <a-input v-model:value="payNote" placeholder="Ghi chú thanh toán..." class="flex-1" />
            <div class="flex items-center justify-end gap-2 shrink-0">
              <a-button @click="isPayFormOpen = false">Hủy</a-button>
              <a-button type="primary" :loading="isPaying" @click="handleConfirmPay">
                Xác nhận trả
              </a-button>
            </div>
          </div>
        </div>

        <!-- Payment History -->
        <div
          v-if="purchase.payments && purchase.payments.length > 0"
          class="bg-white rounded-xl border border-slate-200/80 overflow-hidden"
        >
          <div class="px-3.5 py-2.5 bg-slate-50/80 border-b border-slate-100 flex items-center gap-1.5 text-xs font-semibold text-slate-600">
            <HistoryOutlined class="text-sky-500" />
            <span>Lịch sử thanh toán nợ ({{ purchase.payments.length }} lần)</span>
          </div>
          <div class="divide-y divide-slate-100 max-h-40 overflow-y-auto">
            <div
              v-for="pay in purchase.payments"
              :key="pay.id"
              class="px-3.5 py-2 flex items-center justify-between gap-2 text-xs"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-semibold text-slate-800">{{ pay.payment_date_formatted ?? '' }}</span>
                  <span class="text-slate-500">{{ getPurchasePaymentLabel(pay.payment_method) }}</span>
                  <span v-if="pay.staff_name" class="text-slate-400">• {{ pay.staff_name }}</span>
                </div>
                <div v-if="pay.note" class="text-[11px] text-slate-500 italic mt-0.5 truncate">{{ pay.note }}</div>
              </div>
              <span class="font-bold text-emerald-600 shrink-0">-{{ pay.amount_formatted ?? '' }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Actions -->
      <div
        :class="
          isMobile
            ? 'px-4 py-3 bg-white border-t border-slate-200 pb-safe shrink-0 grid grid-cols-2 gap-2'
            : 'pt-1 flex items-center justify-end gap-2'
        "
      >
        <a-button
          :size="isMobile ? 'large' : 'middle'"
          class="!rounded-lg !inline-flex !items-center !justify-center"
          :class="isMobile && purchase.status !== 'draft' ? 'col-span-2' : ''"
          @click="handleClose"
        >
          <span class="leading-none">Đóng</span>
        </a-button>

        <a-popconfirm
          v-if="purchase.status === 'draft'"
          title="Xác nhận hủy phiếu nhập này?"
          ok-text="Hủy phiếu"
          cancel-text="Đóng"
          @confirm="handleCancel"
        >
          <a-button
            danger
            :size="isMobile ? 'large' : 'middle'"
            :loading="isActionLoading"
            class="!rounded-lg !inline-flex !items-center !justify-center !gap-1.5"
            :class="isMobile ? '!w-full' : ''"
          >
            <CloseCircleOutlined v-if="!isActionLoading" />
            <span class="leading-none !ms-0">Hủy phiếu</span>
          </a-button>
        </a-popconfirm>

        <a-button
          v-if="purchase.status === 'completed' && purchase.debt_amount > 0 && purchase.supplier_id && !isPayFormOpen"
          type="primary"
          :size="isMobile ? 'large' : 'middle'"
          class="!rounded-lg !font-semibold !inline-flex !items-center !justify-center !gap-1.5"
          :class="isMobile ? 'col-span-2' : ''"
          @click="openPayForm"
        >
          <DollarOutlined />
          <span class="leading-none !ms-0">Thanh toán nợ NCC</span>
        </a-button>

        <a-button
          v-if="purchase.status === 'draft'"
          type="primary"
          :size="isMobile ? 'large' : 'middle'"
          :loading="isActionLoading"
          class="!rounded-lg !font-semibold !inline-flex !items-center !justify-center !gap-1.5"
          :class="isMobile ? 'col-span-2' : ''"
          @click="handleComplete"
        >
          <CheckCircleOutlined v-if="!isActionLoading" />
          <span class="leading-none !ms-0">Hoàn thành nhập kho</span>
        </a-button>
      </div>
    </div>
  </component>
</template>
