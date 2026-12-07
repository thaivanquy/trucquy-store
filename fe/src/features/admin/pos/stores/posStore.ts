import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { stripNumberCommas } from '@/utils/common'
import type {
  PosProduct,
  PosCategory,
  PosCustomer,
  CreatePosCustomerPayload,
  PosOrder,
  PosCartItem,
  PaymentMethod,
  PosReceipt,
} from '../types'
import { posService } from '../services/posService'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/features/admin/auth/stores/authStore'
import { formatPrice } from '@/utils/format'

export const usePosStore = defineStore('admin-pos', () => {
  const toast = useToast()
  const authStore = useAuthStore()

  // State
  const products = ref<PosProduct[]>([])
  const categories = ref<PosCategory[]>([])
  const isLoading = ref<boolean>(false)

  const selectedCategoryId = ref<number | null>(null)
  const searchQuery = ref<string>('')

  // Current Order
  function generateOrderCode(): string {
    return `TQ-ORD-${Date.now().toString().slice(-6)}`
  }

  function createEmptyOrder(): PosOrder {
    return {
      code: generateOrderCode(),
      customer: null,
      items: [],
      discount_type: 'amount',
      discount_value: 0,
      vat_percent: 0,
      note: '',
      created_at: new Date(),
    }
  }

  const currentOrder = ref<PosOrder>(createEmptyOrder())

  // Payment State for Modal
  const isPaymentModalOpen = ref<boolean>(false)
  const paymentMethod = ref<PaymentMethod>('cash')
  const cashGiven = ref<number>(0)
  const isReceiptModalOpen = ref<boolean>(false)
  const isCustomerModalOpen = ref<boolean>(false)
  const isHotkeysModalOpen = ref<boolean>(false)
  const currentReceipt = ref<PosReceipt | null>(null)
  const recentOrders = ref<PosReceipt[]>([])
  const isProcessingPayment = ref<boolean>(false)

  // Customers cache
  const customersList = ref<PosCustomer[]>([])
  const isLoadingCustomers = ref<boolean>(false)
  const isCreatingCustomer = ref<boolean>(false)

  // Getters
  const cartItems = computed<PosCartItem[]>(() => {
    return currentOrder.value.items
  })

  const filteredProducts = computed<PosProduct[]>(() => {
    return products.value
  })

  // Cart Calculations
  const totalCartItemsCount = computed<number>(() => {
    return cartItems.value.reduce((sum, item) => sum + item.quantity, 0)
  })

  const subtotal = computed<number>(() => {
    return cartItems.value.reduce((sum, item) => {
      const itemSubtotal = item.price * item.quantity - item.discount
      return sum + (itemSubtotal > 0 ? itemSubtotal : 0)
    }, 0)
  })

  const discountAmount = computed<number>(() => {
    if (currentOrder.value.discount_type === 'percent') {
      return Math.round((subtotal.value * (currentOrder.value.discount_value || 0)) / 100)
    }
    return currentOrder.value.discount_value || 0
  })

  const vatAmount = computed<number>(() => {
    if (!currentOrder.value.vat_percent) return 0
    const afterDiscount = Math.max(0, subtotal.value - discountAmount.value)
    return Math.round((afterDiscount * currentOrder.value.vat_percent) / 100)
  })

  const totalAmount = computed<number>(() => {
    const afterDiscount = Math.max(0, subtotal.value - discountAmount.value)
    return afterDiscount + vatAmount.value
  })

  const changeAmount = computed<number>(() => {
    if (paymentMethod.value !== 'cash') return 0
    return Math.max(0, (cashGiven.value || 0) - totalAmount.value)
  })

  // Actions
  async function loadProducts() {
    isLoading.value = true
    try {
      const fetchedProducts = await posService.fetchProducts({
        search: searchQuery.value,
        category_id: selectedCategoryId.value,
      })
      products.value = fetchedProducts
    } catch {
      // quiet
    } finally {
      isLoading.value = false
    }
  }

  async function loadCustomers(search?: string) {
    isLoadingCustomers.value = true
    try {
      customersList.value = await posService.fetchCustomers(search)
    } finally {
      isLoadingCustomers.value = false
    }
  }

  async function loadData() {
    isLoading.value = true
    try {
      const [fetchedProducts, fetchedCategories, fetchedCustomers] = await Promise.all([
        posService.fetchProducts({
          search: searchQuery.value,
          category_id: selectedCategoryId.value,
        }),
        posService.fetchCategories(),
        posService.fetchCustomers(),
      ])
      products.value = fetchedProducts
      categories.value = fetchedCategories
      customersList.value = fetchedCustomers
    } catch {
      // Handle error quietly as fallback is handled in service
    } finally {
      isLoading.value = false
    }
  }

  function getCartUsedBaseQty(productId: number, excludeItemId?: string): number {
    return currentOrder.value.items.reduce((sum, item) => {
      if (item.product_id === productId && item.id !== excludeItemId) {
        return sum + item.quantity * item.conversion_rate
      }
      return sum
    }, 0)
  }

  function getRemainingBaseStock(
    productId: number,
    totalStock: number,
    excludeItemId?: string
  ): number {
    return Math.max(0, Number(totalStock || 0) - getCartUsedBaseQty(productId, excludeItemId))
  }

  // Cart operations
  function addToCart(product: PosProduct, quantity = 1, unitName?: string) {
    const order = currentOrder.value
    const baseUnitName = product.unit_name || ''

    if (Number(product.stock_quantity || 0) <= 0) {
      toast.warning(`Sản phẩm "${product.name}" đã hết hàng.`)
      return
    }

    // Available units
    const availableUnits =
      product.product_units && product.product_units.length > 0
        ? product.product_units.map((u) => ({
            unit_id: u.unit_id,
            unit_name: u.unit_name ?? '',
            conversion_rate: u.conversion_rate || 1,
            selling_price: u.selling_price || 0,
            barcode: u.barcode ?? '',
          }))
        : [
            {
              unit_id: product.unit_id || null,
              unit_name: product.unit_name ?? '',
              conversion_rate: 1,
              selling_price: product.selling_price || 0,
              barcode: product.barcode ?? '',
            },
          ]

    const selectedUnit = unitName
      ? availableUnits.find((u) => u.unit_name === unitName) || availableUnits[0]!
      : availableUnits[0]!

    const remainingBase = getRemainingBaseStock(product.id, product.stock_quantity)
    const neededBase = quantity * selectedUnit.conversion_rate

    if (neededBase > remainingBase + 1e-6) {
      const unitSuffix = baseUnitName ? ` ${baseUnitName}` : ''
      if (selectedUnit.conversion_rate > remainingBase + 1e-6) {
        toast.warning(
          `Tồn kho "${product.name}" chỉ còn ${remainingBase}${unitSuffix}, không đủ để bán ${selectedUnit.unit_name} (${selectedUnit.conversion_rate}${unitSuffix}).`
        )
      } else {
        toast.warning(
          `Sản phẩm "${product.name}" chỉ còn tối đa ${remainingBase}${unitSuffix} trong kho.`
        )
      }
      return
    }

    // Check if item already exists in cart with same product_id and unit_id
    const existingItem = order.items.find(
      (item) => item.product_id === product.id && item.unit_name === selectedUnit.unit_name
    )

    if (existingItem) {
      existingItem.quantity += quantity
      toast.success(`+${quantity} ${selectedUnit.unit_name} ${product.name}`)
    } else {
      const newItem: PosCartItem = {
        id: `cart_${Date.now()}_${Math.random().toString(36).substring(2, 6)}`,
        product_id: product.id,
        code: product.code,
        barcode: selectedUnit.barcode || product.barcode,
        name: product.name,
        image: product.image,
        unit_id: selectedUnit.unit_id,
        unit_name: selectedUnit.unit_name,
        conversion_rate: selectedUnit.conversion_rate,
        original_price: product.selling_price,
        price: selectedUnit.selling_price,
        quantity,
        discount: 0,
        discount_percent: 0,
        stock_quantity: product.stock_quantity,
        available_units: availableUnits,
      }
      order.items.unshift(newItem)
      toast.success(`Đã thêm: ${quantity} ${selectedUnit.unit_name} ${product.name}`)
    }
  }

  function updateItemQuantity(itemId: string, newQty: number) {
    const item = currentOrder.value.items.find((i) => i.id === itemId)
    if (!item) return
    if (newQty <= 0) {
      removeItem(itemId)
      return
    }

    const remainingBase = getRemainingBaseStock(item.product_id, item.stock_quantity, item.id)
    const maxQty = Math.floor((remainingBase + 1e-6) / item.conversion_rate)

    if (newQty > maxQty) {
      toast.warning(
        `Sản phẩm "${item.name}" chỉ còn đủ bán tối đa ${Math.max(0, maxQty)} ${item.unit_name}.`
      )
      if (maxQty >= 1) {
        item.quantity = maxQty
      }
      return
    }

    item.quantity = newQty
  }

  function updateItemPrice(itemId: string, newPrice: number) {
    const item = currentOrder.value.items.find((i) => i.id === itemId)
    if (!item) return
    item.price = Math.max(0, newPrice)
  }

  function updateItemUnit(itemId: string, newUnitName: string) {
    const item = currentOrder.value.items.find((i) => i.id === itemId)
    if (!item) return
    const unit = item.available_units.find((u) => u.unit_name === newUnitName)
    if (!unit) return

    const remainingBase = getRemainingBaseStock(item.product_id, item.stock_quantity, item.id)
    if (unit.conversion_rate > remainingBase + 1e-6) {
      toast.warning(
        `Tồn kho "${item.name}" không đủ để chọn ${unit.unit_name} (cần ${unit.conversion_rate}, còn ${remainingBase}).`
      )
      return
    }

    const maxQty = Math.floor((remainingBase + 1e-6) / unit.conversion_rate)
    if (item.quantity > maxQty) {
      item.quantity = Math.max(1, maxQty)
      toast.warning(
        `Đã điều chỉnh số lượng "${item.name}" về tối đa ${item.quantity} ${unit.unit_name} theo tồn kho.`
      )
    }

    item.unit_id = unit.unit_id
    item.unit_name = unit.unit_name
    item.conversion_rate = unit.conversion_rate
    item.price = unit.selling_price
    if (unit.barcode) item.barcode = unit.barcode
  }

  function updateItemDiscount(itemId: string, discountAmount: number) {
    const item = currentOrder.value.items.find((i) => i.id === itemId)
    if (!item) return
    item.discount = Math.max(0, discountAmount)
  }

  function removeItem(itemId: string) {
    currentOrder.value.items = currentOrder.value.items.filter((i) => i.id !== itemId)
  }

  function clearCart() {
    currentOrder.value.items = []
    currentOrder.value.customer = null
    currentOrder.value.discount_type = 'amount'
    currentOrder.value.discount_value = 0
    currentOrder.value.vat_percent = 0
    currentOrder.value.note = ''
  }

  // Scan or fast add by exact barcode or SKU
  async function handleBarcodeScan(code: string): Promise<boolean> {
    const cleanCode = code.trim().toLowerCase()
    if (!cleanCode) return false

    // 1. Check exact barcode in product_units first (so Thùng / Lốc / Lon matches right unit)
    for (const p of products.value) {
      if (p.product_units && p.product_units.length > 0) {
        const matchedUnit = p.product_units.find(
          (u) => u.barcode && u.barcode.toLowerCase() === cleanCode
        )
        if (matchedUnit) {
          addToCart(p, 1, matchedUnit.unit_name)
          return true
        }
      }
    }

    // 2. Check base product barcode or exact SKU code
    for (const p of products.value) {
      if (p.barcode && p.barcode.toLowerCase() === cleanCode) {
        addToCart(p, 1)
        return true
      }
      if (p.code.toLowerCase() === cleanCode) {
        addToCart(p, 1)
        return true
      }
    }

    // 3. Query API for exact barcode or exact SKU match in case product is outside current category filter
    try {
      const results = await posService.fetchProducts({ search: cleanCode })
      for (const p of results) {
        // Check unit barcode
        if (p.product_units && p.product_units.length > 0) {
          const matchedUnit = p.product_units.find(
            (u) => u.barcode && u.barcode.toLowerCase() === cleanCode
          )
          if (matchedUnit) {
            addToCart(p, 1, matchedUnit.unit_name)
            return true
          }
        }
        // Check base barcode or exact code
        if (
          (p.barcode && p.barcode.toLowerCase() === cleanCode) ||
          p.code.toLowerCase() === cleanCode
        ) {
          addToCart(p, 1)
          return true
        }
      }
    } catch (err) {
      console.error(err)
    }

    return false
  }

  // Customer
  function setCustomer(customer: PosCustomer | null) {
    currentOrder.value.customer = customer
  }

  async function addCustomer(
    newCustomer: CreatePosCustomerPayload
  ): Promise<{ success: boolean; message: string; data?: PosCustomer }> {
    isCreatingCustomer.value = true
    try {
      const result = await posService.createCustomer(newCustomer)
      if (result.success && result.data) {
        customersList.value.unshift(result.data)
        setCustomer(result.data)
      }
      return result
    } finally {
      isCreatingCustomer.value = false
    }
  }

  // Checkout & Instant Payment (1-click tiền mặt nhanh)
  async function openCheckout() {
    return processPayment()
  }

  async function processPayment(
    printReceiptAfter = false,
    method: PaymentMethod = 'cash',
    purchaseDate?: string
  ) {
    if (isProcessingPayment.value) return
    const order = currentOrder.value
    if (order.items.length === 0) {
      toast.warning('Giỏ hàng đang trống! Vui lòng chọn sản phẩm.')
      return
    }

    if (method === 'debt' && !order.customer) {
      toast.warning('Vui lòng chọn khách hàng trước khi ghi nợ!')
      isCustomerModalOpen.value = true
      return
    }

    isProcessingPayment.value = true
    try {
      const currentTotal = totalAmount.value

      const result = await posService.saveOrder({
        order_code: order.code,
        order_type: 'pos',
        customer_id: order.customer?.id ?? null,
        customer_name: order.customer?.name,
        customer_phone: order.customer?.phone,
        discount_type: order.discount_type,
        discount_value: stripNumberCommas(order.discount_value, 0),
        vat_percent: stripNumberCommas(order.vat_percent, 0),
        payment_method: method,
        purchase_date: purchaseDate,
        note: order.note,
        items: order.items.map((i) => ({
          product_id: i.product_id,
          unit_id: i.unit_id,
          unit_name: i.unit_name,
          conversion_rate: stripNumberCommas(i.conversion_rate, 1),
          quantity: stripNumberCommas(i.quantity, 1),
          price: stripNumberCommas(i.price, 0),
          discount: stripNumberCommas(i.discount, 0),
        })),
      })

      if (!result.success) {
        toast.error(result.message)
        return
      }

      const finalOrderCode = result.data?.code || order.code

      if (method === 'debt' && order.customer) {
        const custInList = customersList.value.find((c) => c.id === order.customer?.id)
        if (custInList) {
          custInList.debt = (Number(custInList.debt) || 0) + currentTotal
        }
      }

      const receipt: PosReceipt = {
        order_code: finalOrderCode,
        created_at: new Date().toLocaleString('vi-VN', {
          dateStyle: 'short',
          timeStyle: 'medium',
        }),
        cashier_name: authStore.user?.name || 'Thu ngân TrucQuy',
        customer_name: order.customer ? order.customer.name : 'Khách lẻ',
        customer_phone: order.customer?.phone,
        items: order.items.map((i) => ({
          name: i.name,
          unit_name: i.unit_name,
          quantity: i.quantity,
          price: i.price,
          discount: i.discount,
          total: i.price * i.quantity - i.discount,
        })),
        total_items: totalCartItemsCount.value,
        subtotal: subtotal.value,
        discount_amount: discountAmount.value,
        vat_amount: vatAmount.value,
        final_total: currentTotal,
        payment_method: method,
        payment_method_label: method === 'debt' ? 'Ghi nợ' : 'Tiền mặt',
        customer_paid: method === 'debt' ? 0 : currentTotal,
        change_amount: 0,
        note: order.note,
        store_info: {
          name: 'TẠP HÓA TRÚC QUÝ',
          address: 'Số 88 Trúc Quy, TT. Trâu Quỳ, Gia Lâm, Hà Nội',
          phone: '0988.123.456',
          hotline: '1900 6868',
        },
      }

      // Save to recent
      recentOrders.value.unshift(receipt)
      currentReceipt.value = receipt

      // Deduct local stock quantity
      order.items.forEach((item) => {
        const prod = products.value.find((p) => p.id === item.product_id)
        if (prod) {
          prod.stock_quantity = Math.max(0, prod.stock_quantity - item.quantity * item.conversion_rate)
        }
      })

      if (method === 'debt') {
        toast.success(
          `Đã ghi nợ đơn ${finalOrderCode} (${formatPrice(currentTotal)}) cho ${order.customer?.name}!`
        )
      } else {
        toast.success(`Đã thanh toán đơn ${finalOrderCode} (${formatPrice(currentTotal)}) thành công!`)
      }

      // Reset order for next customer
      clearCart()
      order.code = generateOrderCode()
      order.created_at = new Date()

      if (printReceiptAfter) {
        isReceiptModalOpen.value = true
      }
    } finally {
      isProcessingPayment.value = false
    }
  }

  return {
    // State
    products,
    categories,
    isLoading,
    selectedCategoryId,
    searchQuery,
    currentOrder,
    cartItems,
    filteredProducts,
    customersList,
    isLoadingCustomers,
    isCreatingCustomer,

    // Modals
    isPaymentModalOpen,
    paymentMethod,
    cashGiven,
    isReceiptModalOpen,
    isCustomerModalOpen,
    isHotkeysModalOpen,
    currentReceipt,
    recentOrders,
    isProcessingPayment,

    // Calculations
    totalCartItemsCount,
    subtotal,
    discountAmount,
    vatAmount,
    totalAmount,
    changeAmount,

    // Actions
    loadData,
    loadProducts,
    loadCustomers,
    addToCart,
    getRemainingBaseStock,
    updateItemQuantity,
    updateItemPrice,
    updateItemUnit,
    updateItemDiscount,
    removeItem,
    clearCart,
    handleBarcodeScan,
    setCustomer,
    addCustomer,
    openCheckout,
    processPayment,
  }
})
