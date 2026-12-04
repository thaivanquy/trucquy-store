<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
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
const route = useRoute()
const router = useRouter()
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

onMounted(async () => {
  await posStore.loadData()
  const customerIdParam = Number(route.query.customer_id)
  if (customerIdParam) {
    const matched = posStore.customersList.find((c) => c.id === customerIdParam)
    if (matched) {
      posStore.setCustomer(matched)
    }
    router.replace({ name: 'admin-pos' })
  }
  window.addEventListener('keydown', handleGlobalKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleGlobalKeydown)
})
</script>

<template>
  <div class="flex-1 min-h-0 w-full h-full flex flex-col bg-slate-100 overflow-hidden select-none">
    <!-- Mobile Switcher (Only visible on small screens < md) -->
    <div class="flex md:hidden bg-white border-b border-slate-200/80 px-3 py-2 shrink-0 shadow-2xs">
      <div class="grid grid-cols-2 rounded-2xl bg-slate-100/90 p-1 w-full border border-slate-200/70 gap-1">
        <button
          type="button"
          @click="mobileActiveTab = 'catalog'"
          class="py-2 px-3 text-xs font-semibold rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 cursor-pointer select-none"
          :class="
            mobileActiveTab === 'catalog'
              ? 'bg-gradient-to-r from-sky-500 to-sky-600 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900'
          "
        >
          <AppstoreOutlined class="text-sm" />
          <span>{{ t('pos.productsTab') }}</span>
        </button>

        <button
          type="button"
          @click="mobileActiveTab = 'cart'"
          class="py-2 px-3 text-xs font-semibold rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 cursor-pointer select-none"
          :class="
            mobileActiveTab === 'cart'
              ? 'bg-gradient-to-r from-sky-500 to-sky-600 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900'
          "
        >
          <ShoppingCartOutlined class="text-sm" />
          <span>{{ t('pos.cartTab') }}</span>
          <span
            v-if="posStore.totalCartItemsCount > 0"
            class="min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold flex items-center justify-center leading-none transition-colors"
            :class="
              mobileActiveTab === 'cart'
                ? 'bg-white text-sky-600'
                : 'bg-sky-500 text-white'
            "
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
