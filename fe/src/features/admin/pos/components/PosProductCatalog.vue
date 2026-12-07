<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import {
  InboxOutlined,
  BarcodeOutlined,
  SearchOutlined,
  CloseOutlined,
  LeftOutlined,
  RightOutlined,
  PlusOutlined,
  CameraOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'
import { formatPrice } from '@/utils/format'
import { optimizeImageUrl } from '@/utils/image'
import type { PosProduct } from '../types'
import PosBarcodeScannerModal from './PosBarcodeScannerModal.vue'

const { t } = useI18n()
const posStore = usePosStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

const searchInputRef = ref<HTMLInputElement | null>(null)
const scanCode = ref<string>('')
const categoryContainerRef = ref<HTMLDivElement | null>(null)
const isCameraScannerOpen = ref(false)

// Track active multi-unit dropdown (desktop/tablet) & bottom sheet (mobile)
const activeDropdownProductId = ref<number | null>(null)
const mobileUnitProduct = ref<PosProduct | null>(null)
const mobileUnitModalOpen = computed({
  get: () => mobileUnitProduct.value !== null,
  set: (val: boolean) => {
    if (!val) mobileUnitProduct.value = null
  },
})

function toggleDropdown(product: PosProduct) {
  if (isMobile.value) {
    mobileUnitProduct.value = product
    activeDropdownProductId.value = null
    return
  }
  if (activeDropdownProductId.value === product.id) {
    activeDropdownProductId.value = null
  } else {
    activeDropdownProductId.value = product.id
  }
}

function isUnitAvailable(product: PosProduct, conversionRate?: number): boolean {
  const rate = Number(conversionRate || 1)
  const remaining = posStore.getRemainingBaseStock(product.id, product.stock_quantity)
  return remaining + 1e-6 >= rate
}

function handleSelectUnit(product: PosProduct, unitName?: string, conversionRate?: number) {
  if (!isUnitAvailable(product, conversionRate)) {
    return
  }
  posStore.addToCart(product, 1, unitName)
  activeDropdownProductId.value = null
  mobileUnitProduct.value = null
}

function handleGlobalClick() {
  if (activeDropdownProductId.value !== null) {
    activeDropdownProductId.value = null
  }
}

onMounted(() => {
  window.addEventListener('click', handleGlobalClick)
})

onUnmounted(() => {
  window.removeEventListener('click', handleGlobalClick)
})

// Drag to scroll state
const isDragging = ref(false)
const startX = ref(0)
const scrollLeftStart = ref(0)
let hasMoved = false

let searchDebounceTimer: any = null
watch(scanCode, (newVal) => {
  clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(() => {
    posStore.searchQuery = newVal.trim()
    posStore.loadProducts()
  }, 350)
})

const categoryOptions = computed(() => {
  const totalCount = posStore.categories.reduce(
    (sum, c) => sum + (c.products_count ?? c.count ?? 0),
    0
  )
  return [
    { id: null, name: t('pos.allProducts'), count: totalCount },
    ...posStore.categories.map((c) => ({
      id: c.id,
      name: c.name,
      count: c.products_count ?? c.count ?? 0,
    })),
  ]
})

function handleSelectCategory(catId: number | null) {
  posStore.selectedCategoryId = catId
  posStore.loadProducts()
}

function handleAddProduct(product: PosProduct) {
  posStore.addToCart(product, 1)
}

async function handleScanSubmit() {
  const query = scanCode.value.trim()
  if (!query) return

  // Nếu là mã vạch (barcode) hoặc mã SKU chính xác -> thêm vào giỏ
  const isBarcode = await posStore.handleBarcodeScan(query)
  if (isBarcode) {
    scanCode.value = ''
    posStore.searchQuery = ''
    posStore.loadProducts()
  } else {
    // Nếu là từ khóa tìm kiếm (tên sản phẩm,...) -> chỉ lọc danh sách, KHÔNG tự thêm vào giỏ
    posStore.searchQuery = query
    posStore.loadProducts()
  }
}

function clearSearch() {
  scanCode.value = ''
  posStore.searchQuery = ''
  posStore.loadProducts()
}

function focusSearch() {
  searchInputRef.value?.focus()
}

// Mouse Wheel Horizontal Scroll
function handleCategoryWheel(e: WheelEvent) {
  if (!categoryContainerRef.value) return
  if (e.deltaY !== 0) {
    e.preventDefault()
    categoryContainerRef.value.scrollLeft += e.deltaY * 0.9
  }
}

// Button Scroll Left / Right
function scrollCategory(direction: 'left' | 'right') {
  if (!categoryContainerRef.value) return
  const offset = direction === 'left' ? -220 : 220
  categoryContainerRef.value.scrollBy({ left: offset, behavior: 'smooth' })
}

// Drag-to-scroll support for desktop
function startDrag(e: MouseEvent) {
  if (!categoryContainerRef.value) return
  isDragging.value = true
  hasMoved = false
  startX.value = e.pageX - categoryContainerRef.value.offsetLeft
  scrollLeftStart.value = categoryContainerRef.value.scrollLeft
}

function onDrag(e: MouseEvent) {
  if (!isDragging.value || !categoryContainerRef.value) return
  e.preventDefault()
  hasMoved = true
  const x = e.pageX - categoryContainerRef.value.offsetLeft
  const walk = (x - startX.value) * 1.4
  categoryContainerRef.value.scrollLeft = scrollLeftStart.value - walk
}

function stopDrag() {
  isDragging.value = false
}

function handleCategoryClick(catId: number | null) {
  if (!hasMoved) {
    handleSelectCategory(catId)
  }
}

defineExpose({
  focusSearch,
})
</script>

<template>
  <div class="flex flex-col h-full bg-slate-50/70 border-r border-slate-200/80 overflow-hidden">
    <!-- Compact Unified Search & Category Header -->
    <div class="bg-white border-b border-slate-200/80 px-4 py-3 shrink-0 space-y-2.5 select-none shadow-2xs">
      <!-- Search & Barcode Input -->
      <div class="flex items-center gap-2">
        <form @submit.prevent="handleScanSubmit" class="relative flex-1 flex items-center">
          <div class="absolute left-3.5 text-sky-500 pointer-events-none flex items-center gap-2">
            <BarcodeOutlined class="text-lg sm:text-xl" />
            <span class="text-xs font-mono text-slate-400 bg-slate-100 border border-slate-200 rounded px-1.5 py-0.5 hidden sm:inline leading-none font-semibold">
              F2
            </span>
          </div>

          <input
            ref="searchInputRef"
            v-model="scanCode"
            type="text"
            :placeholder="t('pos.searchPlaceholder')"
            class="w-full h-11 sm:h-12 pl-12 sm:pl-18 pr-11 rounded-2xl bg-slate-100/90 hover:bg-slate-100 focus:bg-white text-slate-800 placeholder-slate-400 text-sm sm:text-base border border-slate-200 focus:outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-500/15 transition-all font-medium"
          />

          <button
            v-if="scanCode"
            type="button"
            @click="clearSearch"
            class="absolute right-3 w-6 h-6 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-500 flex items-center justify-center text-xs transition-colors cursor-pointer"
            :title="t('pos.clearSearchTitle')"
          >
            <CloseOutlined class="text-[10px]" />
          </button>
          <button
            v-else
            type="submit"
            class="absolute right-3 text-slate-400 hover:text-sky-500 transition-colors cursor-pointer p-1"
            :title="t('pos.searchTitle')"
          >
            <SearchOutlined class="text-base sm:text-lg" />
          </button>
        </form>

        <button
          type="button"
          @click="isCameraScannerOpen = true"
          class="h-11 sm:h-12 w-11 sm:w-12 shrink-0 rounded-2xl bg-sky-50 hover:bg-sky-100 active:bg-sky-200 text-sky-600 border border-sky-200/80 flex items-center justify-center transition-colors cursor-pointer"
          :title="t('pos.scanCameraTitle')"
          :aria-label="t('pos.scanCameraTitle')"
        >
          <CameraOutlined class="text-lg sm:text-xl" />
        </button>
      </div>

      <!-- Category Filter Pills with Wheel, Drag & Arrow Navigation -->
      <div class="relative flex items-center">
        <!-- Scroll Left Button -->
        <button
          type="button"
          @click="scrollCategory('left')"
          class="w-7 h-7 rounded-full bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 shadow-xs flex items-center justify-center shrink-0 mr-2 transition-all cursor-pointer z-10"
          :title="t('pos.scrollLeftTitle')"
        >
          <LeftOutlined class="text-[10px]" />
        </button>

        <!-- Horizontal Scrollable Container (Supports Wheel & Drag with Left/Right Padding) -->
        <div
          ref="categoryContainerRef"
          @wheel="handleCategoryWheel"
          @mousedown="startDrag"
          @mousemove="onDrag"
          @mouseup="stopDrag"
          @mouseleave="stopDrag"
          class="flex items-center gap-2.5 overflow-x-auto no-scrollbar py-0.5 px-2.5 flex-1 min-w-0 select-none cursor-grab active:cursor-grabbing scroll-smooth"
        >
          <button
            v-for="cat in categoryOptions"
            :key="cat.id ?? 'all'"
            type="button"
            @click="handleCategoryClick(cat.id)"
            class="px-4 py-1.5 rounded-xl text-xs sm:text-sm font-semibold whitespace-nowrap transition-all duration-150 flex items-center gap-2 cursor-pointer shrink-0 border"
            :class="
              posStore.selectedCategoryId === cat.id
                ? 'bg-sky-500 text-white border-sky-500 shadow-sm'
                : 'bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 border-slate-200/80'
            "
          >
            <span>{{ cat.name }}</span>
            <span
              v-if="cat.count !== undefined"
              class="text-[11px] px-1.5 py-0.2 rounded-full font-bold leading-tight"
              :class="
                posStore.selectedCategoryId === cat.id
                  ? 'bg-white/25 text-white'
                  : 'bg-slate-200 text-slate-600'
              "
            >
              {{ cat.count }}
            </span>
          </button>
        </div>

        <!-- Scroll Right Button -->
        <button
          type="button"
          @click="scrollCategory('right')"
          class="w-7 h-7 rounded-full bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 shadow-xs flex items-center justify-center shrink-0 ml-2 transition-all cursor-pointer z-10"
          :title="t('pos.scrollRightTitle')"
        >
          <RightOutlined class="text-[10px]" />
        </button>
      </div>
    </div>

    <!-- Product Grid Content -->
    <div
      class="flex-1 overflow-y-auto p-3.5 sm:p-5 admin-main-scroll"
      @scroll="activeDropdownProductId = null"
    >
      <!-- Loading state -->
      <div v-if="posStore.isLoading" class="flex flex-col items-center justify-center h-64 text-slate-400">
        <a-spin size="large" />
        <span class="mt-3 text-sm font-medium text-slate-500">{{ t('pos.loadingProducts') }}</span>
      </div>

      <!-- Empty state (No Data mặc định Ant Design) -->
      <div
        v-else-if="posStore.filteredProducts.length === 0"
        class="flex flex-col items-center justify-center min-h-[300px] py-12"
      >
        <a-empty />
      </div>

      <!-- Full-bleed Image Product Cards Grid -->
      <div
        v-else
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-3 sm:gap-4"
      >
        <div
          v-for="product in posStore.filteredProducts"
          :key="product.id"
          @click="handleAddProduct(product)"
          class="group bg-white rounded-2xl border border-slate-200/90 hover:border-sky-500 hover:shadow-lg transition-[border-color,box-shadow,transform] duration-200 flex flex-col justify-between cursor-pointer relative select-none hover:-translate-y-0.5"
          :class="activeDropdownProductId === product.id ? 'z-30 ring-2 ring-sky-500/20' : 'z-0'"
        >
          <!-- Full-Bleed Image Container (Ảnh tràn viền full luôn) -->
          <div class="aspect-square w-full relative overflow-hidden bg-slate-100 flex items-center justify-center">
            <img
              v-if="product.image"
              :src="optimizeImageUrl(product.image, 400)"
              :alt="product.name"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              @error="(e: any) => (e.target.style.display = 'none')"
            />
            <div
              v-else
              class="w-full h-full flex items-center justify-center text-slate-300 p-2"
            >
              <InboxOutlined class="text-3xl text-slate-300" />
            </div>

            <!-- Stock Badge -->
            <div class="absolute top-2 left-2 z-10">
              <span
                v-if="product.stock_quantity <= 0"
                class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-rose-500 text-white shadow-xs"
              >
                {{ t('pos.outOfStock') }}
              </span>
              <span
                v-else-if="product.stock_quantity <= 10"
                class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-500 text-white shadow-xs"
              >
                {{ t('pos.remainingStock', { count: product.stock_quantity }) }}
              </span>
              <span
                v-else
                class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-white/95 text-slate-700 shadow-2xs border border-slate-100"
              >
                {{ t('pos.inStock', { count: product.stock_quantity }) }}
              </span>
            </div>

            <!-- Multi Units Tag -->
            <div
              v-if="product.product_units && product.product_units.length > 1"
              class="absolute top-2 right-2 z-10"
            >
              <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-sky-500 text-white shadow-xs">
                {{ t('pos.unitVariantsCount', { count: product.product_units.length }) }}
              </span>
            </div>
          </div>

          <!-- Product Typography & Pricing (Bigger & Friendly Text) -->
          <div class="p-3 sm:p-3.5 flex flex-col flex-1 justify-between gap-2">
            <div>
              <p
                class="text-sm sm:text-base font-bold text-slate-800 line-clamp-2 leading-snug group-hover:text-sky-600 transition-colors"
                :title="product.name"
              >
                {{ product.name }}
              </p>
              <div class="flex items-center gap-1.5 mt-1">
                <span class="text-xs text-slate-400 font-mono font-medium">
                  {{ product.code }}
                </span>
                <span
                  v-if="product.unit_name"
                  class="text-xs text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded font-medium"
                >
                  {{ product.unit_name }}
                </span>
              </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between mt-1">
              <span class="text-base sm:text-lg font-black text-sky-600 tracking-tight">
                {{ formatPrice(product.selling_price) }}
              </span>

              <!-- Dấu cộng & Popup quy cách (Mở mượt mà 60fps, không khựng, không lệch khi cuộn, không vỡ chữ) -->
              <div
                v-if="product.product_units && product.product_units.length > 1"
                class="relative"
              >
                <button
                  type="button"
                  @click.stop="toggleDropdown(product)"
                  class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center transition-all cursor-pointer border shadow-2xs active:scale-95"
                  :class="
                    activeDropdownProductId === product.id
                      ? 'bg-sky-500 text-white border-sky-500 shadow-md scale-105'
                      : 'bg-sky-50 hover:bg-sky-500 text-sky-600 hover:text-white border-sky-200/80 hover:border-sky-500'
                  "
                  :title="t('pos.selectUnitTitle')"
                >
                  <PlusOutlined
                    class="text-xs sm:text-sm font-bold transition-transform duration-200"
                    :class="activeDropdownProductId === product.id ? 'rotate-45' : ''"
                  />
                </button>

                <!-- Popup quy cách mở mượt mà (Desktop & Tablet) -->
                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="transform scale-95 opacity-0 translate-y-1.5"
                  enter-to-class="transform scale-100 opacity-100 translate-y-0"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="transform scale-100 opacity-100 translate-y-0"
                  leave-to-class="transform scale-95 opacity-0 translate-y-1.5"
                >
                  <div
                    v-if="!isMobile && activeDropdownProductId === product.id"
                    @click.stop
                    class="absolute right-0 bottom-full mb-2 z-50 bg-white rounded-2xl shadow-xl border border-slate-200/90 py-1 min-w-[240px] max-w-[300px] overflow-hidden"
                  >
                    <div
                      v-for="u in product.product_units"
                      :key="u.unit_name"
                      @click="handleSelectUnit(product, u.unit_name, u.conversion_rate)"
                      class="px-3.5 py-2.5 flex items-center justify-between gap-4 transition-colors border-b last:border-b-0 border-slate-100 select-none"
                      :class="
                        isUnitAvailable(product, u.conversion_rate)
                          ? 'hover:bg-sky-50 active:bg-sky-100 cursor-pointer'
                          : 'opacity-45 bg-slate-50 cursor-not-allowed'
                      "
                    >
                      <div class="min-w-0">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 whitespace-nowrap">
                          {{ u.unit_name }}
                        </span>
                        <span
                          v-if="!isUnitAvailable(product, u.conversion_rate)"
                          class="block text-[10px] text-rose-500 font-medium"
                        >
                          Không đủ tồn
                        </span>
                      </div>
                      <span class="text-xs sm:text-sm font-black text-sky-600 whitespace-nowrap shrink-0">
                        {{ formatPrice(u.selling_price) }}
                      </span>
                    </div>
                  </div>
                </transition>
              </div>

              <!-- Món chỉ có 1 quy cách: Dấu cộng thêm nhanh 1 vào giỏ -->
              <button
                v-else
                type="button"
                @click.stop="posStore.addToCart(product, 1)"
                class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-slate-100 hover:bg-sky-500 text-slate-500 hover:text-white flex items-center justify-center transition-all cursor-pointer border border-slate-200 hover:border-sky-500 shadow-2xs active:scale-95"
                :title="t('pos.addToCartTitle')"
              >
                <PlusOutlined class="text-xs sm:text-sm font-bold" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Mobile Bottom Sheet for Multi-Unit Selection -->
    <a-drawer
      v-if="isMobile"
      v-model:open="mobileUnitModalOpen"
      placement="bottom"
      :closable="false"
      height="auto"
      :bodyStyle="{ padding: 0, backgroundColor: '#ffffff', borderTopLeftRadius: '20px', borderTopRightRadius: '20px' }"
      :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
    >
      <div v-if="mobileUnitProduct" class="pb-safe">
        <div class="pt-2.5 pb-1 flex justify-center">
          <div class="w-10 h-1 rounded-full bg-slate-300" />
        </div>

        <div class="px-4 py-2.5 flex items-center justify-between gap-3 border-b border-slate-100">
          <div class="min-w-0">
            <p class="text-sm font-bold text-slate-800 truncate">{{ mobileUnitProduct.name }}</p>
            <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ mobileUnitProduct.code }} • {{ t('pos.selectUnitTitle') }}</p>
          </div>
          <button
            type="button"
            @click="mobileUnitModalOpen = false"
            class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
            :aria-label="t('pos.closeBtn')"
          >
            <CloseOutlined class="text-xs" />
          </button>
        </div>

        <div class="p-3 space-y-2 max-h-[60vh] overflow-y-auto">
          <button
            v-for="u in mobileUnitProduct.product_units"
            :key="u.unit_name"
            type="button"
            :disabled="!isUnitAvailable(mobileUnitProduct, u.conversion_rate)"
            @click="handleSelectUnit(mobileUnitProduct, u.unit_name, u.conversion_rate)"
            class="w-full px-4 py-3 rounded-xl border flex items-center justify-between gap-3 transition-colors"
            :class="
              isUnitAvailable(mobileUnitProduct, u.conversion_rate)
                ? 'bg-slate-50 hover:bg-sky-50 active:bg-sky-100 border-slate-200/80 hover:border-sky-300 cursor-pointer'
                : 'bg-slate-100 border-slate-200 opacity-50 cursor-not-allowed'
            "
          >
            <div class="min-w-0 text-left">
              <span class="text-sm font-bold text-slate-800 truncate block">{{ u.unit_name }}</span>
              <span
                v-if="!isUnitAvailable(mobileUnitProduct, u.conversion_rate)"
                class="text-[11px] text-rose-500 font-medium"
              >
                Không đủ tồn kho
              </span>
            </div>
            <span class="text-sm font-black text-sky-600 shrink-0 tabular-nums">{{ formatPrice(u.selling_price) }}</span>
          </button>
        </div>
      </div>
    </a-drawer>

    <PosBarcodeScannerModal v-model:open="isCameraScannerOpen" />
  </div>
</template>
