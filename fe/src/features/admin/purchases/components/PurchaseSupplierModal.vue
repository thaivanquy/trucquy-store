<script setup lang="ts">
import { computed, ref } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { CheckOutlined, PhoneOutlined, SearchOutlined, ShopOutlined } from '@ant-design/icons-vue'
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { useI18n } from '@/i18n'
import { usePurchaseStore } from '../stores/purchaseStore'
import type { PurchaseSupplier } from '../types'

const { t } = useI18n()
const purchaseStore = usePurchaseStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

const search = ref('')

const filteredSuppliers = computed(() => {
  const q = search.value.trim().toLowerCase()
  if (!q) return purchaseStore.suppliers
  return purchaseStore.suppliers.filter(
    (s) =>
      s.name.toLowerCase().includes(q) ||
      s.code.toLowerCase().includes(q) ||
      (s.phone && s.phone.toLowerCase().includes(q))
  )
})

function selectSupplier(supplier: PurchaseSupplier | null) {
  purchaseStore.setSupplier(supplier)
  purchaseStore.isSupplierModalOpen = false
}
</script>

<template>
  <!-- Desktop / Tablet Modal -->
  <a-modal
    v-if="!isMobile"
    v-model:open="purchaseStore.isSupplierModalOpen"
    :footer="null"
    :width="520"
    :title="t('purchase.selectSupplierModalTitle')"
    centered
  >
    <div class="space-y-3 pt-1">
      <a-input
        v-model:value="search"
        allow-clear
        size="large"
        :placeholder="t('purchase.supplierSearchPlaceholder')"
        class="!rounded-xl"
      >
        <template #prefix><SearchOutlined class="text-slate-400" /></template>
      </a-input>

      <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 border border-slate-200/80 rounded-xl">
        <button
          type="button"
          @click="selectSupplier(null)"
          class="w-full px-3.5 py-2.5 text-left hover:bg-slate-50 flex items-center justify-between transition-colors cursor-pointer bg-transparent border-0"
        >
          <span class="text-sm font-semibold text-slate-600">{{ t('purchase.noSupplierOption') }}</span>
          <CheckOutlined v-if="!purchaseStore.selectedSupplierId" class="text-sky-500" />
        </button>

        <button
          v-for="s in filteredSuppliers"
          :key="s.id"
          type="button"
          @click="selectSupplier(s)"
          class="w-full px-3.5 py-2.5 text-left hover:bg-sky-50/70 flex items-center justify-between gap-3 transition-colors cursor-pointer bg-transparent border-0"
          :class="purchaseStore.selectedSupplierId === s.id ? 'bg-sky-50/80' : ''"
        >
          <div class="min-w-0">
            <div class="font-bold text-slate-800 text-sm truncate">{{ s.name }}</div>
            <div class="text-xs text-slate-500 flex items-center gap-2 mt-0.5">
              <span class="font-mono">{{ s.code }}</span>
              <span v-if="s.phone" class="flex items-center gap-1">
                <PhoneOutlined class="text-[10px]" /> {{ s.phone }}
              </span>
            </div>
          </div>
          <CheckOutlined v-if="purchaseStore.selectedSupplierId === s.id" class="text-sky-500 shrink-0" />
        </button>

        <div v-if="filteredSuppliers.length === 0" class="p-6 text-center text-sm text-slate-400">
          {{ t('purchase.noSupplierFound') }}
        </div>
      </div>
    </div>
  </a-modal>

  <!-- Mobile Bottom Drawer -->
  <a-drawer
    v-else
    v-model:open="purchaseStore.isSupplierModalOpen"
    placement="bottom"
    :closable="false"
    height="80vh"
    :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
    :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
  >
    <div class="flex flex-col h-full">
      <div class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>
      <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2">
          <ShopOutlined class="text-sky-500" />
          <span class="text-sm font-bold text-slate-800">{{ t('purchase.selectSupplierModalTitle') }}</span>
        </div>
        <AppCloseButton @click="purchaseStore.isSupplierModalOpen = false" />
      </div>

      <div class="p-3 bg-white border-b border-slate-100 shrink-0">
        <a-input
          v-model:value="search"
          allow-clear
          size="large"
          :placeholder="t('purchase.supplierSearchShortPlaceholder')"
          class="!rounded-xl"
        >
          <template #prefix><SearchOutlined class="text-slate-400" /></template>
        </a-input>
      </div>

      <div class="flex-1 overflow-y-auto p-3 space-y-2 pb-safe">
        <button
          type="button"
          @click="selectSupplier(null)"
          class="w-full px-3.5 py-3 rounded-xl bg-white border border-slate-200/80 text-left flex items-center justify-between cursor-pointer"
        >
          <span class="text-sm font-semibold text-slate-600">Không chọn nhà cung cấp</span>
          <CheckOutlined v-if="!purchaseStore.selectedSupplierId" class="text-sky-500" />
        </button>

        <button
          v-for="s in filteredSuppliers"
          :key="s.id"
          type="button"
          @click="selectSupplier(s)"
          class="w-full px-3.5 py-3 rounded-xl border text-left flex items-center justify-between gap-3 cursor-pointer"
          :class="
            purchaseStore.selectedSupplierId === s.id
              ? 'bg-sky-50 border-sky-300'
              : 'bg-white border-slate-200/80'
          "
        >
          <div class="min-w-0">
            <div class="font-bold text-slate-800 text-sm truncate">{{ s.name }}</div>
            <div class="text-xs text-slate-500 mt-0.5">
              {{ s.code }} <span v-if="s.phone">• {{ s.phone }}</span>
            </div>
          </div>
          <CheckOutlined v-if="purchaseStore.selectedSupplierId === s.id" class="text-sky-500 shrink-0" />
        </button>
      </div>
    </div>
  </a-drawer>
</template>
