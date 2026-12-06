<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { GiftOutlined, SaveOutlined, ShopOutlined, ReloadOutlined } from '@ant-design/icons-vue'
import { useSettingStore } from '../stores/settingStore'
import AppImageUpload from '@/components/common/AppImageUpload.vue'
import { formatPrice, formatNumber, priceInputFormatter, priceInputParser } from '@/utils/format'
import { useToast } from '@/composables/useToast'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'

const toast = useToast()
const settingStore = useSettingStore()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

const isLoading = ref(false)
const isSaving = ref(false)

const form = reactive({
  store_name: '',
  store_logo: '' as string | null,
  loyalty_amount_per_point: 1000 as number | null,
})

const initialSnapshot = ref({
  store_name: '',
  store_logo: '' as string | null,
  loyalty_amount_per_point: 1000 as number | null,
})

const errors = reactive({
  store_name: '',
  loyalty_amount_per_point: '',
})

const loyaltyPresets = [500, 1000, 2000, 5000, 10000]

const isDirty = computed(() => {
  return (
    form.store_name.trim() !== initialSnapshot.value.store_name.trim() ||
    (form.store_logo || '') !== (initialSnapshot.value.store_logo || '') ||
    Number(form.loyalty_amount_per_point || 0) !== Number(initialSnapshot.value.loyalty_amount_per_point || 0)
  )
})

const previewPoints = computed(() => {
  const rate = Number(form.loyalty_amount_per_point)
  if (!rate || rate <= 0) return 0
  return Math.floor(100000 / rate)
})

function syncFromStore() {
  form.store_name = settingStore.storeName || ''
  form.store_logo = settingStore.storeLogo || ''
  form.loyalty_amount_per_point = settingStore.loyaltyAmountPerPoint > 0 ? settingStore.loyaltyAmountPerPoint : 1000
  initialSnapshot.value = {
    store_name: form.store_name,
    store_logo: form.store_logo,
    loyalty_amount_per_point: form.loyalty_amount_per_point,
  }
}

function handleReset() {
  form.store_name = initialSnapshot.value.store_name
  form.store_logo = initialSnapshot.value.store_logo
  form.loyalty_amount_per_point = initialSnapshot.value.loyalty_amount_per_point
  errors.store_name = ''
  errors.loyalty_amount_per_point = ''
}

function selectPreset(amount: number) {
  form.loyalty_amount_per_point = amount
  errors.loyalty_amount_per_point = ''
}

async function loadSettings() {
  isLoading.value = true
  try {
    await settingStore.fetchSettings(true)
    syncFromStore()
  } catch (err: any) {
    toast.error(err.response?.data?.message || err.message || 'Không thể tải cài đặt hệ thống.')
  } finally {
    isLoading.value = false
  }
}

async function handleSave() {
  errors.store_name = ''
  errors.loyalty_amount_per_point = ''

  const trimmedName = form.store_name.trim()
  if (!trimmedName) {
    errors.store_name = 'Vui lòng nhập tên cửa hàng.'
    return
  }

  const rate = Math.floor(Number(form.loyalty_amount_per_point))
  if (!rate || rate < 1) {
    errors.loyalty_amount_per_point = 'Số tiền quy đổi 1 điểm phải lớn hơn 0.'
    return
  }

  isSaving.value = true
  try {
    await settingStore.updateSettings({
      store_name: trimmedName,
      store_logo: form.store_logo || null,
      loyalty_amount_per_point: rate,
    })
    syncFromStore()
    toast.success('Lưu cài đặt thành công!')
  } catch (err: any) {
    const apiErrors = err.response?.data?.errors
    if (apiErrors?.store_name) {
      errors.store_name = Array.isArray(apiErrors.store_name)
        ? apiErrors.store_name[0]
        : apiErrors.store_name
    }
    if (apiErrors?.loyalty_amount_per_point) {
      errors.loyalty_amount_per_point = Array.isArray(apiErrors.loyalty_amount_per_point)
        ? apiErrors.loyalty_amount_per_point[0]
        : apiErrors.loyalty_amount_per_point
    }
    toast.error(err.response?.data?.message || err.message || 'Lưu cài đặt thất bại.')
  } finally {
    isSaving.value = false
  }
}

onMounted(() => {
  loadSettings()
})
</script>

<template>
  <div class="w-full">
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-2xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <form v-else @submit.prevent="handleSave" class="space-y-4">
      <!-- Top Action Bar -->
      <div class="bg-white rounded-2xl border border-slate-200/90 px-4 py-3 sm:px-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-2 text-xs">
          <span
            v-if="isDirty"
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 font-semibold"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
            Chưa lưu thay đổi
          </span>
          <span
            v-else
            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-medium"
          >
            Cài đặt hệ thống
          </span>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5">
          <button
            type="button"
            :disabled="!isDirty || isSaving"
            @click="handleReset"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 h-10 sm:h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
          >
            <ReloadOutlined class="text-xs" />
            <span>Đặt lại</span>
          </button>

          <button
            type="submit"
            :disabled="isSaving"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
          >
            <span v-if="isSaving" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <SaveOutlined v-else class="text-xs text-white" />
            <span class="!text-white leading-none">{{ isSaving ? 'Đang lưu...' : 'Lưu cài đặt' }}</span>
          </button>
        </div>
      </div>

      <!-- Main 2-Column Responsive Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
        <!-- Store Info Card -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col">
          <div class="px-4 py-3.5 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/70">
            <div class="w-8 h-8 rounded-lg bg-sky-50 border border-sky-100 flex items-center justify-center shrink-0">
              <ShopOutlined class="text-sky-600 text-base" />
            </div>
            <h2 class="text-sm sm:text-base font-bold text-slate-800 !mb-0">
              Cửa hàng
            </h2>
          </div>

          <div class="p-4 sm:p-5 space-y-4 flex-1">
            <div>
              <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                Tên cửa hàng <span class="text-rose-500">*</span>
              </label>
              <a-input
                v-model:value="form.store_name"
                :size="isMobile ? 'large' : 'middle'"
                :maxlength="150"
                placeholder="Nhập tên cửa hàng..."
                @input="errors.store_name = ''"
              />
              <p v-if="errors.store_name" class="text-xs text-rose-500 mt-1.5 !mb-0">
                {{ errors.store_name }}
              </p>
            </div>

            <div>
              <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                Logo
              </label>
              <AppImageUpload
                v-model="form.store_logo"
                placeholder="Chọn logo cửa hàng"
                help-text="PNG, JPG (tối đa 5MB)"
              />
            </div>
          </div>
        </section>

        <!-- Loyalty Points Card -->
        <section class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden flex flex-col">
          <div class="px-4 py-3.5 sm:px-5 border-b border-slate-100 flex items-center gap-2.5 bg-slate-50/70">
            <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-100 flex items-center justify-center shrink-0">
              <GiftOutlined class="text-amber-500 text-base" />
            </div>
            <h2 class="text-sm sm:text-base font-bold text-slate-800 !mb-0">
              Tích điểm khách hàng
            </h2>
          </div>

          <div class="p-4 sm:p-5 space-y-4 flex-1 flex flex-col justify-between">
            <div class="space-y-4">
              <div>
                <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                  Số tiền mua để nhận 1 điểm <span class="text-rose-500">*</span>
                </label>
                <a-input-number
                  v-model:value="form.loyalty_amount_per_point"
                  :min="1"
                  :step="500"
                  :size="isMobile ? 'large' : 'middle'"
                  :formatter="priceInputFormatter"
                  :parser="priceInputParser"
                  addon-after="đ = 1 điểm"
                  class="!w-full"
                  @change="errors.loyalty_amount_per_point = ''"
                />
                <p v-if="errors.loyalty_amount_per_point" class="text-xs text-rose-500 mt-1.5 !mb-0">
                  {{ errors.loyalty_amount_per_point }}
                </p>
              </div>

              <div>
                <span class="block text-xs font-medium text-slate-500 mb-2">
                  Chọn nhanh
                </span>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="preset in loyaltyPresets"
                    :key="preset"
                    type="button"
                    @click="selectPreset(preset)"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-all cursor-pointer select-none"
                    :class="
                      Number(form.loyalty_amount_per_point) === preset
                        ? 'bg-sky-600 border-sky-600 !text-white shadow-2xs'
                        : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50 hover:border-slate-300'
                    "
                  >
                    {{ formatPrice(preset) }}
                  </button>
                </div>
              </div>
            </div>

            <div class="rounded-xl bg-sky-50/70 border border-sky-100 px-3.5 py-2.5 text-xs sm:text-sm text-slate-600 flex items-center justify-between">
              <span>Ví dụ đơn {{ formatPrice(100000) }}</span>
              <strong class="text-sky-700">+{{ formatNumber(previewPoints) }} điểm</strong>
            </div>
          </div>
        </section>
      </div>
    </form>
  </div>
</template>
