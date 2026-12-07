<script setup lang="ts">
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { computed, reactive, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { priceInputFormatter, priceInputParser, toMysqlInt } from '@/utils/common'
import { useInventoryStore } from '../stores/inventoryStore'
import type { InventoryRecord } from '../types'

const props = defineProps<{
  open: boolean
  inventory: InventoryRecord | null
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'updated'): void
}>()

const toast = useToast()
const { t } = useI18n()
const inventoryStore = useInventoryStore()

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const drawerWidth = computed(() => {
  if (isMobile.value) return '100%'
  if (breakpoints.smaller('lg').value) return '75%'
  return 480
})

const form = reactive<{
  min_stock: number
  max_stock: number | null
}>({
  min_stock: 5,
  max_stock: null,
})

const baseUnitName = computed(
  () => props.inventory?.product?.base_unit?.unit?.name || ''
)

const previewStatus = computed(() => {
  if (!props.inventory) return null
  const qty = Number(props.inventory.quantity || 0)
  const min = Math.round(Number(form.min_stock || 0))
  const max =
    form.max_stock !== null && form.max_stock !== undefined
      ? Math.round(Number(form.max_stock))
      : null

  if (qty <= 0) return { label: t('inventory.statusOutOfStock'), color: 'red' }
  if (qty <= min) return { label: t('inventory.statusLowStockFull'), color: 'orange' }
  if (max !== null && qty > max) return { label: t('inventory.statusOverStock'), color: 'purple' }
  return { label: t('inventory.statusInStock'), color: 'green' }
})

watch(
  () => [props.open, props.inventory] as const,
  ([isOpen, inv]) => {
    if (isOpen && inv) {
      form.min_stock = Math.round(Number(inv.min_stock ?? 5))
      form.max_stock =
        inv.max_stock !== null && inv.max_stock !== undefined
          ? Math.round(Number(inv.max_stock))
          : null
    }
  },
  { immediate: true }
)

function handleCancel() {
  emit('update:open', false)
}

async function handleSubmit() {
  if (!props.inventory) return

  const minVal = toMysqlInt(form.min_stock, -1)
  if (minVal < 0) {
    toast.error(t('inventory.minStockInvalid'))
    return
  }

  const maxVal =
    form.max_stock !== null && form.max_stock !== undefined
      ? toMysqlInt(form.max_stock, -1)
      : null

  if (maxVal !== null && maxVal < minVal) {
    toast.error(t('inventory.maxStockInvalid'))
    return
  }

  try {
    await inventoryStore.updateThresholds(props.inventory.id, {
      min_stock: minVal,
      max_stock: maxVal,
    })
    toast.success(t('inventory.thresholdUpdateSuccess'))
    emit('updated')
    emit('update:open', false)
  } catch (error: any) {
    const msg = error?.response?.data?.message || t('inventory.thresholdUpdateError')
    toast.error(msg)
  }
}
</script>

<template>
  <a-drawer
    :open="open"
    :placement="isMobile ? 'bottom' : 'right'"
    :width="isMobile ? undefined : drawerWidth"
    :height="isMobile ? '85vh' : undefined"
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
    @close="handleCancel"
  >
    <div class="bg-slate-50 flex flex-col h-full">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <!-- Header -->
      <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-white shrink-0">
        <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate !mb-0">
          {{ t('inventory.thresholdModalTitle') }}
        </h3>
        <AppCloseButton @click="handleCancel" />
      </div>

      <!-- Form Body -->
      <form
        id="inventory-threshold-form"
        @submit.prevent="handleSubmit"
        class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4"
      >
        <div v-if="inventory" class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3">
          <div class="font-semibold text-slate-800 text-sm">
            {{ inventory.product?.name || '' }}
          </div>
          <div class="text-xs text-slate-500 flex flex-wrap items-center gap-x-3 gap-y-1">
            <span
              v-if="inventory.product?.code"
              class="font-mono text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded font-semibold"
            >
              {{ inventory.product.code }}
            </span>
            <span>
              {{ t('inventory.currentStockLabel') }}
              <strong class="text-slate-800">
                {{ inventory.quantity_formatted ?? '' }} {{ baseUnitName }}
              </strong>
            </span>
          </div>

          <div
            v-if="previewStatus"
            class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs"
          >
            <span class="text-slate-500 font-medium">{{ t('inventory.statusLabel') }}</span>
            <a-tag :color="previewStatus.color" class="!m-0">{{ previewStatus.label }}</a-tag>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
              {{ t('inventory.minStockLabel') }} <span class="text-rose-500">*</span>
            </label>
            <a-input-number
              v-model:value="form.min_stock"
              :min="0"
              :step="1"
              :precision="0"
              :formatter="priceInputFormatter"
              :parser="priceInputParser"
              :size="isMobile ? 'large' : 'middle'"
              class="!w-full"
              :placeholder="t('inventory.minStockPlaceholder')"
            >
              <template v-if="baseUnitName" #addonAfter>{{ baseUnitName }}</template>
            </a-input-number>
            <p class="text-[11px] text-slate-400 mt-1 mb-0">
              {{ t('inventory.minStockHelp') }}
            </p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
              {{ t('inventory.maxStockLabel') }}
            </label>
            <a-input-number
              v-model:value="form.max_stock"
              :min="0"
              :step="1"
              :precision="0"
              :formatter="priceInputFormatter"
              :parser="priceInputParser"
              :size="isMobile ? 'large' : 'middle'"
              class="!w-full"
              :placeholder="t('inventory.maxStockPlaceholder')"
            >
              <template v-if="baseUnitName" #addonAfter>{{ baseUnitName }}</template>
            </a-input-number>
            <p class="text-[11px] text-slate-400 mt-1 mb-0">
              {{ t('inventory.maxStockHelp') }}
            </p>
          </div>
        </div>
      </form>

      <!-- Footer -->
      <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 shrink-0 pb-safe">
        <button
          type="button"
          @click="handleCancel"
          class="px-4 h-10 sm:h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
        >
          {{ t('inventory.closeBtn') }}
        </button>

        <button
          type="submit"
          form="inventory-threshold-form"
          :disabled="inventoryStore.isSaving"
          class="inline-flex items-center justify-center gap-2 px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed select-none border-0"
        >
          <span
            v-if="inventoryStore.isSaving"
            class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"
          ></span>
          <span>{{ t('inventory.saveBtn') }}</span>
        </button>
      </div>
    </div>
  </a-drawer>
</template>
