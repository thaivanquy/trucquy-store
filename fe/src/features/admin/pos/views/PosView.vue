<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'
import PosProductCatalog from '../components/PosProductCatalog.vue'
import PosCart from '../components/PosCart.vue'
import PosReceiptModal from '../components/PosReceiptModal.vue'
import PosCustomerModal from '../components/PosCustomerModal.vue'
import PosHotkeysModal from '../components/PosHotkeysModal.vue'
import {
  AppstoreOutlined,
  ShoppingCartOutlined,
} from '@ant-design/icons-vue'

const { t } = useI18n()
const posStore = usePosStore()
const posCatalogRef = ref<InstanceType<typeof PosProductCatalog> | null>(null)

// Mobile view tab: 'catalog' | 'cart'
const mobileActiveTab = ref<'catalog' | 'cart'>('catalog')

function handleGlobalKeydown(e: KeyboardEvent) {
  // F2: Focus Search / Barcode
  if (e.key === 'F2') {
    e.preventDefault()
    posCatalogRef.value?.focusSearch()
    return
  }

  // F8: Customers
  if (e.key === 'F8') {
    e.preventDefault()
    posStore.isCustomerModalOpen = true
    return
  }

  // F9: Checkout
  if (e.key === 'F9') {
    e.preventDefault()
    if (posStore.cartItems.length > 0) {
      posStore.processPayment()
    }
    return
  }

  // ESC: Close open modals
  if (e.key === 'Escape') {
    if (posStore.isCustomerModalOpen) posStore.isCustomerModalOpen = false
    else if (posStore.isHotkeysModalOpen) posStore.isHotkeysModalOpen = false
    else if (posStore.isReceiptModalOpen) posStore.isReceiptModalOpen = false
    return
  }
}

onMounted(() => {
  posStore.loadData()
  window.addEventListener('keydown', handleGlobalKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleGlobalKeydown)
})
</script>

<template>
  <div class="flex-1 min-h-0 w-full h-full flex flex-col bg-slate-100 overflow-hidden select-none">
    <!-- Mobile Switcher (Only visible on small screens < md) -->
    <div class="flex md:hidden bg-white border-b border-slate-200 px-3 py-1.5 shrink-0">
      <div class="flex rounded-lg bg-slate-100 p-1 w-full border border-slate-200">
        <button
          type="button"
          @click="mobileActiveTab = 'catalog'"
          class="flex-1 py-1.5 text-xs font-bold rounded-md transition-colors flex items-center justify-center gap-1.5 cursor-pointer"
          :class="
            mobileActiveTab === 'catalog'
              ? 'bg-white shadow-xs text-sky-600'
              : 'text-slate-600'
          "
        >
          <AppstoreOutlined class="text-xs" />
          <span>{{ t('pos.productsTab') }}</span>
        </button>

        <button
          type="button"
          @click="mobileActiveTab = 'cart'"
          class="flex-1 py-1.5 text-xs font-bold rounded-md transition-colors flex items-center justify-center gap-1.5 cursor-pointer relative"
          :class="
            mobileActiveTab === 'cart'
              ? 'bg-white shadow-xs text-sky-600'
              : 'text-slate-600'
          "
        >
          <ShoppingCartOutlined class="text-xs" />
          <span>{{ t('pos.cartTab') }}</span>
          <span
            v-if="posStore.totalCartItemsCount > 0"
            class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-sky-500 text-white ml-1"
          >
            {{ posStore.totalCartItemsCount }}
          </span>
        </button>
      </div>
    </div>

    <!-- Main POS Workspace Body -->
    <div class="flex-1 flex overflow-hidden min-h-0">
      <!-- Left Column: Products Catalog (Contains Integrated Search & Categories) -->
      <div
        class="flex-1 flex flex-col min-w-0 h-full overflow-hidden"
        :class="{
          'hidden md:flex': mobileActiveTab === 'cart',
          'flex': mobileActiveTab === 'catalog',
        }"
      >
        <PosProductCatalog ref="posCatalogRef" />
      </div>

      <!-- Right Column: Cart & Billing -->
      <div
        class="w-full md:w-[380px] lg:w-[410px] xl:w-[440px] flex flex-col h-full overflow-hidden border-l border-slate-200 shrink-0"
        :class="{
          'hidden md:flex': mobileActiveTab === 'catalog',
          'flex': mobileActiveTab === 'cart',
        }"
      >
        <PosCart />
      </div>
    </div>

    <!-- Modals -->
    <PosReceiptModal />
    <PosCustomerModal />
    <PosHotkeysModal />
  </div>
</template>
