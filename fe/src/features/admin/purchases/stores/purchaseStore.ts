import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { stripNumberCommas } from '@/utils/common'
import { purchaseService } from '../services/purchaseService'
import type {
  Purchase,
  PurchaseCartItem,
  PurchaseCategory,
  PurchaseDiscountType,
  PurchaseFilterParams,
  PurchasePaymentMethod,
  PurchaseProduct,
  PurchaseStats,
  PurchaseSupplier,
  StorePurchasePayload,
} from '../types'

function formatDateTimeValue(date = new Date()): string {
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
}

function generatePurchaseCode(date = new Date()): string {
  const pad = (n: number) => String(n).padStart(2, '0')
  const yy = String(date.getFullYear()).slice(-2)
  return `PN-${yy}${pad(date.getMonth() + 1)}${pad(date.getDate())}${pad(date.getHours())}${pad(date.getMinutes())}${pad(date.getSeconds())}`
}

export const usePurchaseStore = defineStore('admin-purchases', () => {
  // History state
  const purchases = ref<Purchase[]>([])
  const stats = ref<PurchaseStats>({
    total_count: 0,
    completed_count: 0,
    draft_count: 0,
    total_amount: 0,
    total_debt: 0,
  })
  const isLoading = ref(false)

  // Stock-in creation state
  const products = ref<PurchaseProduct[]>([])
  const categories = ref<PurchaseCategory[]>([])
  const suppliers = ref<PurchaseSupplier[]>([])
  const selectedCategoryId = ref<number | null>(null)
  const searchQuery = ref<string>('')
  const isProductsLoading = ref(false)
  const isSuppliersLoading = ref(false)
  const isSubmitting = ref(false)
  const isSupplierModalOpen = ref(false)

  const cartItems = ref<PurchaseCartItem[]>([])
  const selectedSupplierId = ref<number | null>(null)

  const selectedSupplier = computed<PurchaseSupplier | null>(() => {
    if (!selectedSupplierId.value) return null
    return suppliers.value.find((s) => s.id === selectedSupplierId.value) || null
  })

  const totalCartItemsCount = computed(() => {
    return cartItems.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0)
  })
  const customCode = ref<string>(generatePurchaseCode())
  const purchasedAt = ref<string>(formatDateTimeValue())
  const discountType = ref<PurchaseDiscountType>('amount')
  const discountValue = ref<number>(0)
  const otherFee = ref<number>(0)
  const paymentMethod = ref<PurchasePaymentMethod>('cash')
  const paidAmount = ref<number | null>(null)
  const updateCostPrice = ref<boolean>(true)
  const note = ref<string>('')

  const subtotal = computed(() => {
    return cartItems.value.reduce((sum, item) => {
      const lineTotal = Math.max(0, item.unit_price * item.quantity - (item.discount_amount || 0))
      return sum + lineTotal
    }, 0)
  })

  const totalQuantity = computed(() => {
    return cartItems.value.reduce((sum, item) => sum + item.quantity, 0)
  })

  const totalBaseQuantity = computed(() => {
    return cartItems.value.reduce((sum, item) => sum + item.quantity * (item.conversion_rate || 1), 0)
  })

  const discountAmount = computed(() => {
    if (discountType.value === 'percent') {
      const pct = Math.min(100, Math.max(0, Number(discountValue.value) || 0))
      return Math.round((subtotal.value * pct) / 100)
    }
    return Math.min(subtotal.value, Math.max(0, Number(discountValue.value) || 0))
  })

  const totalAmount = computed(() => {
    return Math.max(0, subtotal.value - discountAmount.value + Math.max(0, Number(otherFee.value) || 0))
  })

  const effectivePaidAmount = computed(() => {
    if (paidAmount.value !== null && paidAmount.value !== undefined) {
      return Math.min(totalAmount.value, Math.max(0, Number(paidAmount.value) || 0))
    }
    return paymentMethod.value === 'debt' ? 0 : totalAmount.value
  })

  const debtAmount = computed(() => {
    return Math.max(0, totalAmount.value - effectivePaidAmount.value)
  })

  async function fetchPurchases(params: PurchaseFilterParams = {}) {
    isLoading.value = true
    try {
      return await purchaseService.getPurchases(params)
    } finally {
      isLoading.value = false
    }
  }

  async function fetchStats(params?: { start_date?: string; end_date?: string }) {
    stats.value = await purchaseService.getStats(params)
    return stats.value
  }

  async function fetchProducts(search?: string) {
    isProductsLoading.value = true
    try {
      const q = search !== undefined ? search : searchQuery.value
      products.value = await purchaseService.getProducts({
        search: q.trim() || undefined,
        category_id: selectedCategoryId.value,
        only_active: true,
        limit: 150,
      })
      return products.value
    } finally {
      isProductsLoading.value = false
    }
  }

  async function fetchCategories() {
    categories.value = await purchaseService.getCategories()
    return categories.value
  }

  function setSupplier(supplier: PurchaseSupplier | null) {
    selectedSupplierId.value = supplier ? supplier.id : null
  }

  async function fetchSuppliers(search?: string) {
    isSuppliersLoading.value = true
    try {
      suppliers.value = await purchaseService.getSuppliers(search)
      return suppliers.value
    } finally {
      isSuppliersLoading.value = false
    }
  }

  function addProductToCart(product: PurchaseProduct, preferredUnitId?: number | null, qtyToAdd = 1) {
    const units =
      product.product_units && product.product_units.length > 0
        ? product.product_units
        : [
            {
              unit_id: product.unit_id ?? null,
              unit_name: product.unit_name || '',
              conversion_rate: 1,
              cost_price: product.cost_price || 0,
              selling_price: product.selling_price || 0,
              barcode: product.barcode || null,
              is_base_unit: true,
            },
          ]

    const chosenUnit =
      (preferredUnitId ? units.find((u) => u.unit_id === preferredUnitId) : null) ||
      units.find((u) => u.is_base_unit) ||
      units[0]!

    const existing = cartItems.value.find(
      (item) => item.product_id === product.id && item.unit_id === chosenUnit.unit_id
    )

    if (existing) {
      existing.quantity = Math.round((existing.quantity + qtyToAdd) * 100) / 100
      return existing
    }

    const newItem: PurchaseCartItem = {
      key: `${product.id}-${chosenUnit.unit_id ?? 'base'}-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
      product_id: product.id,
      code: product.code,
      barcode: chosenUnit.barcode || product.barcode,
      name: product.name,
      image: product.image,
      unit_id: chosenUnit.unit_id,
      unit_name: chosenUnit.unit_name || product.unit_name || '',
      conversion_rate: chosenUnit.conversion_rate || 1,
      quantity: qtyToAdd,
      unit_price: Number(chosenUnit.cost_price ?? product.cost_price ?? 0),
      discount_amount: 0,
      stock_quantity: Number(product.stock_quantity ?? 0),
      note: '',
      available_units: units,
    }

    cartItems.value.unshift(newItem)
    return newItem
  }

  function changeItemUnit(key: string, newUnitId: number | null) {
    const item = cartItems.value.find((i) => i.key === key)
    if (!item) return
    const unit = item.available_units.find((u) => u.unit_id === newUnitId)
    if (!unit) return

    item.unit_id = unit.unit_id
    item.unit_name = unit.unit_name
    item.conversion_rate = unit.conversion_rate || 1
    item.unit_price = Number(unit.cost_price ?? 0)
    item.barcode = unit.barcode || item.barcode
  }

  function removeCartItem(key: string) {
    cartItems.value = cartItems.value.filter((i) => i.key !== key)
  }

  function refreshCodeAndTime() {
    const now = new Date()
    customCode.value = generatePurchaseCode(now)
    purchasedAt.value = formatDateTimeValue(now)
  }

  function resetDraft() {
    cartItems.value = []
    selectedSupplierId.value = null
    refreshCodeAndTime()
    discountType.value = 'amount'
    discountValue.value = 0
    otherFee.value = 0
    paymentMethod.value = 'cash'
    paidAmount.value = null
    updateCostPrice.value = true
    note.value = ''
  }

  async function submitPurchase(status: 'draft' | 'completed' = 'completed'): Promise<Purchase> {
    isSubmitting.value = true
    try {
      const payload: StorePurchasePayload = {
        code: customCode.value.trim() || undefined,
        supplier_id: selectedSupplierId.value || null,
        status,
        discount_type: discountType.value,
        discount_value: stripNumberCommas(discountValue.value, 0),
        other_fee: stripNumberCommas(otherFee.value, 0),
        paid_amount: stripNumberCommas(effectivePaidAmount.value, 0),
        payment_method: paymentMethod.value,
        purchased_at: purchasedAt.value || undefined,
        update_cost_price: updateCostPrice.value,
        note: note.value.trim() || undefined,
        items: cartItems.value.map((item) => ({
          product_id: item.product_id,
          unit_id: item.unit_id,
          unit_name: item.unit_name,
          conversion_rate: stripNumberCommas(item.conversion_rate, 1),
          quantity: stripNumberCommas(item.quantity, 1),
          unit_price: stripNumberCommas(item.unit_price, 0),
          discount_amount: stripNumberCommas(item.discount_amount, 0),
          note: item.note?.trim() || undefined,
        })),
      }

      const created = await purchaseService.createPurchase(payload)
      resetDraft()
      await fetchProducts()
      return created
    } finally {
      isSubmitting.value = false
    }
  }

  return {
    purchases,
    stats,
    isLoading,
    products,
    categories,
    suppliers,
    selectedCategoryId,
    searchQuery,
    isProductsLoading,
    isSuppliersLoading,
    isSubmitting,
    isSupplierModalOpen,
    cartItems,
    selectedSupplierId,
    selectedSupplier,
    totalCartItemsCount,
    customCode,
    purchasedAt,
    discountType,
    discountValue,
    otherFee,
    paymentMethod,
    paidAmount,
    updateCostPrice,
    note,
    subtotal,
    totalQuantity,
    totalBaseQuantity,
    discountAmount,
    totalAmount,
    effectivePaidAmount,
    debtAmount,
    fetchPurchases,
    fetchStats,
    fetchProducts,
    fetchCategories,
    fetchSuppliers,
    setSupplier,
    addProductToCart,
    changeItemUnit,
    removeCartItem,
    refreshCodeAndTime,
    resetDraft,
    submitPurchase,
  }
})
