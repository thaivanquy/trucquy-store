<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  AppstoreOutlined,
  CheckCircleOutlined,
  ShoppingCartOutlined,
} from '@ant-design/icons-vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { formatPrice } from '@/utils/format'
import { usePurchaseStore } from '../stores/purchaseStore'
import type { Purchase } from '../types'
import PurchaseProductCatalog from '../components/PurchaseProductCatalog.vue'
import PurchaseCart from '../components/PurchaseCart.vue'
import PurchaseSupplierModal from '../components/PurchaseSupplierModal.vue'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const { t } = useI18n()
const purchaseStore = usePurchaseStore()

const catalogRef = ref<InstanceType<typeof PurchaseProductCatalog> | null>(null)
const mobileActiveTab = ref<'catalog' | 'cart'>('catalog')
const isSuccessModalOpen = ref(false)
const createdPurchase = ref<Purchase | null>(null)

async function handleSubmit(status: 'draft' | 'completed') {
  if (!purchaseStore.customCode.trim()) {
    toast.warning(t('purchase.codeRequired'))
    return
  }

  if (!purchaseStore.purchasedAt) {
    toast.warning(t('purchase.dateRequired'))
    return
  }

  if (
    (purchaseStore.paymentMethod === 'debt' || purchaseStore.debtAmount > 0) &&
    !purchaseStore.selectedSupplierId
  ) {
    toast.warning(t('purchase.supplierRequiredForDebt'))
    purchaseStore.isSupplierModalOpen = true
    return
  }

  if (purchaseStore.cartItems.length === 0) {
    toast.warning(t('purchase.emptyCartWarning'))
    return
  }

  const invalidQty = purchaseStore.cartItems.some((i) => !i.quantity || i.quantity <= 0)
  if (invalidQty) {
    toast.warning(t('purchase.invalidQtyWarning'))
    return
  }

  try {
    const result = await purchaseStore.submitPurchase(status)
    createdPurchase.value = result
    isSuccessModalOpen.value = true
    toast.success(
      status === 'draft'
        ? t('purchase.savedDraftToast', { code: result.code })
        : t('purchase.completedToast', { code: result.code })
    )
  } catch (err: unknown) {
    const msg =
      (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
      t('purchase.saveError')
    toast.error(msg)
  }
}

function handleGlobalKeydown(e: KeyboardEvent) {
  if (e.key === 'F2') {
    e.preventDefault()
    catalogRef.value?.focusSearch()
    return
  }

  if (e.key === 'F8') {
    e.preventDefault()
    purchaseStore.isSupplierModalOpen = true
    return
  }

  if (e.key === 'F9') {
    e.preventDefault()
    if (purchaseStore.cartItems.length > 0 && !purchaseStore.isSubmitting) {
      handleSubmit('completed')
    }
    return
  }

  if (e.key === 'Escape') {
    if (purchaseStore.isSupplierModalOpen) purchaseStore.isSupplierModalOpen = false
    else if (isSuccessModalOpen.value) isSuccessModalOpen.value = false
  }
}

onMounted(async () => {
  if (
    (purchaseStore.paymentMethod === 'debt' || purchaseStore.debtAmount > 0) &&
    !purchaseStore.selectedSupplierId
  ) {
    toast.warning('Vui lòng chọn nhà cung cấp khi ghi nợ')
    purchaseStore.isSupplierModalOpen = true
    return
  }

  if (purchaseStore.cartItems.length === 0) {
    purchaseStore.refreshCodeAndTime()
  }
  await Promise.all([
    purchaseStore.fetchCategories().catch(() => {}),
    purchaseStore.fetchProducts().catch(() => {
      toast.error('Không thể tải danh sách sản phẩm')
    }),
    purchaseStore.fetchSuppliers().catch(() => {
      toast.error('Không thể tải danh sách nhà cung cấp')
    }),
  ])

  const rawProductId = route.query.product_id
  if (rawProductId) {
    const targetProductId = Number(rawProductId)
    const matchedProduct = purchaseStore.products.find((p) => p.id === targetProductId)
    if (matchedProduct) {
      purchaseStore.addProductToCart(matchedProduct)
      mobileActiveTab.value = 'cart'
    }
    const nextQuery = { ...route.query }
    delete nextQuery.product_id
    router.replace({ query: nextQuery })
  }

  window.addEventListener('keydown', handleGlobalKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleGlobalKeydown)
})

function handleCreateAnother() {
  isSuccessModalOpen.value = false
  createdPurchase.value = null
  mobileActiveTab.value = 'catalog'
}

function handleGoToHistory() {
  isSuccessModalOpen.value = false
  router.push('/admin/purchases')
}
</script>

<template>
  <div class="flex-1 min-h-0 w-full h-full flex flex-col bg-slate-100 overflow-hidden select-none">
    <!-- Mobile Switcher (Only visible on small screens < md, matching POS) -->
    <div class="flex md:hidden bg-white border-b border-slate-200/80 px-3 py-2 shrink-0 shadow-2xs">
      <div class="grid grid-cols-2 rounded-2xl bg-slate-100/90 p-1 w-full border border-slate-200/70 gap-1">
        <button
          type="button"
          @click="mobileActiveTab = 'catalog'"
          class="py-2 px-3 text-xs font-semibold rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 cursor-pointer select-none border-0"
          :class="
            mobileActiveTab === 'catalog'
              ? 'bg-gradient-to-r from-sky-500 to-sky-600 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900 bg-transparent'
          "
        >
          <AppstoreOutlined class="text-sm" />
          <span>{{ t('purchase.productsTab') }}</span>
        </button>

        <button
          type="button"
          @click="mobileActiveTab = 'cart'"
          class="py-2 px-3 text-xs font-semibold rounded-xl transition-all duration-200 flex items-center justify-center gap-1.5 cursor-pointer select-none border-0"
          :class="
            mobileActiveTab === 'cart'
              ? 'bg-gradient-to-r from-sky-500 to-sky-600 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900 bg-transparent'
          "
        >
          <ShoppingCartOutlined class="text-sm" />
          <span>{{ t('purchase.cartTab') }}</span>
          <span
            v-if="purchaseStore.totalCartItemsCount > 0"
            class="min-w-[18px] h-[18px] px-1 rounded-full text-[10px] font-bold flex items-center justify-center leading-none transition-colors"
            :class="
              mobileActiveTab === 'cart'
                ? 'bg-white text-sky-600'
                : 'bg-sky-500 text-white'
            "
          >
            {{ purchaseStore.totalCartItemsCount }}
          </span>
        </button>
      </div>
    </div>

    <!-- Main Workspace Body (Matching POS 2-column split) -->
    <div class="flex-1 flex overflow-hidden min-h-0">
      <!-- Left Column: Product Catalog -->
      <div
        class="flex-1 flex flex-col min-w-0 h-full overflow-hidden"
        :class="{
          'hidden md:flex': mobileActiveTab === 'cart',
          'flex': mobileActiveTab === 'catalog',
        }"
      >
        <PurchaseProductCatalog ref="catalogRef" />
      </div>

      <!-- Right Column: Purchase Cart & Payment -->
      <div
        class="w-full md:w-[380px] lg:w-[410px] xl:w-[440px] flex flex-col h-full overflow-hidden border-l border-slate-200 shrink-0"
        :class="{
          'hidden md:flex': mobileActiveTab === 'catalog',
          'flex': mobileActiveTab === 'cart',
        }"
      >
        <PurchaseCart @submit="handleSubmit" />
      </div>
    </div>

    <!-- Supplier Picker Modal -->
    <PurchaseSupplierModal />

    <!-- Success Modal -->
    <a-modal
      v-model:open="isSuccessModalOpen"
      :footer="null"
      :closable="false"
      centered
      :width="420"
    >
      <div class="text-center py-3">
        <div class="w-14 h-14 mx-auto rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center text-3xl mb-3">
          <CheckCircleOutlined />
        </div>
        <h3 class="text-lg font-bold text-slate-800 m-0">
          {{ createdPurchase?.status === 'draft' ? t('purchase.draftSavedTitle') : t('purchase.completedTitle') }}
        </h3>
        <p class="text-sm text-slate-500 mt-1 mb-4">
          {{ t('purchase.receiptCodeLabel') }} <strong class="text-slate-800 font-mono">{{ createdPurchase?.code }}</strong>
        </p>

        <div class="bg-slate-50 rounded-xl p-3 text-left text-sm space-y-1.5 mb-5">
          <div class="flex justify-between">
            <span class="text-slate-500">{{ t('purchase.supplierLabel') }}</span>
            <span class="font-medium text-slate-800">{{ createdPurchase?.supplier_name || '' }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">{{ t('purchase.totalAmountLabel') }}</span>
            <span class="font-bold text-sky-600">{{ formatPrice(createdPurchase?.total_amount) }}</span>
          </div>
          <div v-if="(createdPurchase?.debt_amount || 0) > 0" class="flex justify-between">
            <span class="text-slate-500">{{ t('purchase.debtAmountLabel') }}</span>
            <span class="font-medium text-amber-600">{{ formatPrice(createdPurchase?.debt_amount) }}</span>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <a-button size="large" class="!rounded-lg" @click="handleGoToHistory">
            {{ t('purchase.viewHistoryBtn') }}
          </a-button>
          <a-button type="primary" size="large" class="!rounded-lg" @click="handleCreateAnother">
            {{ t('purchase.createAnotherBtn') }}
          </a-button>
        </div>
      </div>
    </a-modal>
  </div>
</template>
