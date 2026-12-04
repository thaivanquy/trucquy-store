<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue'
import {
  UserOutlined,
  BarcodeOutlined,
  PhoneOutlined,
  MailOutlined,
  HomeOutlined,
  GiftOutlined,
  WalletOutlined,
} from '@ant-design/icons-vue'
import type { Customer, CustomerFormData, Province, Ward } from '../types'
import { customerSchema } from '../types'
import { useCustomerStore } from '../stores/customerStore'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { formatPrice, formatNumber, priceInputFormatter, priceInputParser } from '@/utils/format'

interface Props {
  visible: boolean
  customer?: Customer | null
  mode?: 'create' | 'edit' | 'view'
}

const props = withDefaults(defineProps<Props>(), {
  customer: null,
  mode: 'create',
})

interface Emits {
  (e: 'update:visible', val: boolean): void
  (e: 'success'): void
}

const emit = defineEmits<Emits>()

const toast = useToast()
const { t } = useI18n()
const customerStore = useCustomerStore()

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const drawerWidth = computed(() => {
  if (isMobile.value) return '100%'
  if (breakpoints.smaller('lg').value) return '85%'
  return 680
})

const isSubmitting = ref(false)
const isLoadingData = ref(false)
const currentMode = ref<'create' | 'edit' | 'view'>('create')

const provinces = ref<Province[]>([])
const wards = ref<Ward[]>([])
const isLoadingWards = ref(false)

const defaultForm: CustomerFormData = {
  code: '',
  name: '',
  phone: '',
  email: '',
  gender: null,
  date_of_birth: '',
  address: '',
  province_id: undefined,
  ward_id: undefined,
  customer_group: 'retail',
  points: 0,
  debt: 0,
  note: '',
  is_active: true,
}

const form = ref<CustomerFormData>({ ...defaultForm })
const errors = reactive<Record<string, string>>({})

function resetErrors() {
  Object.keys(errors).forEach((key) => {
    delete errors[key]
  })
}

function clearError(field: string) {
  if (errors[field]) {
    delete errors[field]
  }
}

const isEdit = computed(() => currentMode.value === 'edit')
const isView = computed(() => currentMode.value === 'view')

const selectedProvince = computed(() => {
  if (!form.value.province_id) return null
  return provinces.value.find((p) => p.code === Number(form.value.province_id)) || null
})

const selectedWard = computed(() => {
  if (!form.value.ward_id) return null
  return wards.value.find((w) => w.code === Number(form.value.ward_id)) || null
})

const fullAddressPreview = computed(() => {
  const parts = [
    form.value.address?.trim(),
    selectedWard.value?.name || props.customer?.ward?.name,
    selectedProvince.value?.name || props.customer?.province?.name,
  ].filter(Boolean)
  return parts.join(', ')
})

const groupLabelMap = computed<Record<string, string>>(() => ({
  retail: t('customer.groupRetail'),
  wholesale: t('customer.groupWholesale'),
  vip: t('customer.groupVip'),
}))

const genderLabelMap = computed<Record<string, string>>(() => ({
  male: t('customer.genderMale'),
  female: t('customer.genderFemale'),
  other: t('customer.genderOther'),
}))

async function loadInitialResources() {
  isLoadingData.value = true
  try {
    provinces.value = await customerStore.fetchProvinces()
  } catch (err) {
    console.error('Failed to load provinces:', err)
  } finally {
    isLoadingData.value = false
  }
}

async function handleProvinceChange(provinceCode: number | undefined | null) {
  form.value.ward_id = undefined
  wards.value = []

  if (!provinceCode) return

  isLoadingWards.value = true
  try {
    wards.value = await customerStore.fetchWards(Number(provinceCode))
  } catch (err) {
    console.error('Failed to load wards:', err)
  } finally {
    isLoadingWards.value = false
  }
}

watch(
  () => props.visible,
  async (val) => {
    if (val) {
      currentMode.value = props.mode
      resetErrors()
      await loadInitialResources()

      if (props.customer) {
        form.value = {
          id: props.customer.id,
          code: props.customer.code || '',
          name: props.customer.name || '',
          phone: props.customer.phone || '',
          email: props.customer.email || '',
          gender: props.customer.gender || null,
          date_of_birth: props.customer.date_of_birth || '',
          address: props.customer.address || '',
          province_id: props.customer.province_id ?? undefined,
          ward_id: props.customer.ward_id ?? undefined,
          customer_group: props.customer.customer_group || 'retail',
          points: Number(props.customer.points || 0),
          debt: Number(props.customer.debt || 0),
          note: props.customer.note || '',
          is_active: props.customer.is_active ?? true,
        }

        if (props.customer.province_id) {
          isLoadingWards.value = true
          try {
            wards.value = await customerStore.fetchWards(Number(props.customer.province_id))
          } finally {
            isLoadingWards.value = false
          }
        } else {
          wards.value = []
        }
      } else {
        form.value = { ...defaultForm }
        wards.value = []
      }
    }
  },
)

function filterOption(input: string, option: any) {
  const text = (option?.label || option?.children?.[0]?.children || '').toString().toLowerCase()
  return text.includes(input.toLowerCase())
}

function handleClose() {
  emit('update:visible', false)
}

function switchToEdit() {
  currentMode.value = 'edit'
}

async function handleSubmit() {
  resetErrors()

  const payloadToValidate = {
    ...form.value,
    province_id: form.value.province_id ? Number(form.value.province_id) : null,
    ward_id: form.value.ward_id ? Number(form.value.ward_id) : null,
    gender: form.value.gender || null,
    date_of_birth: form.value.date_of_birth || null,
  }

  const parsed = customerSchema.safeParse(payloadToValidate)
  if (!parsed.success) {
    parsed.error.issues.forEach((issue) => {
      const path = issue.path[0] as string
      if (path && !errors[path]) {
        errors[path] = issue.message
      }
    })
    toast.error(t('customer.validationError'))
    return
  }

  isSubmitting.value = true
  try {
    const submitData: CustomerFormData = {
      name: parsed.data.name,
      code: parsed.data.code || undefined,
      phone: parsed.data.phone || undefined,
      email: parsed.data.email || undefined,
      gender: parsed.data.gender || null,
      date_of_birth: parsed.data.date_of_birth || null,
      address: parsed.data.address || undefined,
      province_id: parsed.data.province_id ?? null,
      ward_id: parsed.data.ward_id ?? null,
      customer_group: parsed.data.customer_group,
      points: Number(parsed.data.points || 0),
      debt: Number(parsed.data.debt || 0),
      note: parsed.data.note || null,
      is_active: parsed.data.is_active,
    }

    if (isEdit.value && props.customer?.id) {
      await customerStore.updateCustomer(props.customer.id, submitData)
      toast.success(t('customer.updateSuccess'))
    } else {
      await customerStore.createCustomer(submitData)
      toast.success(t('customer.createSuccess'))
    }

    emit('success')
    handleClose()
  } catch (err: any) {
    if (err.response?.data?.errors) {
      const serverErrors = err.response.data.errors
      Object.keys(serverErrors).forEach((key) => {
        errors[key] = Array.isArray(serverErrors[key]) ? serverErrors[key][0] : serverErrors[key]
      })
    }
    const apiMessage = err.response?.data?.message || err.message || t('customer.saveError')
    toast.error(apiMessage)
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <a-drawer
    :open="visible"
    :width="isMobile ? undefined : drawerWidth"
    :height="isMobile ? '92vh' : undefined"
    :closable="false"
    :maskClosable="true"
    :placement="isMobile ? 'bottom' : 'right'"
    :body-style="{ padding: 0 }"
    :content-wrapper-style="
      isMobile
        ? { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }
        : undefined
    "
    class="customer-drawer"
    @close="handleClose"
  >
    <div class="flex flex-col h-full bg-slate-50">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <!-- Drawer Header -->
      <div class="px-4 py-3 sm:px-5 sm:py-4 bg-white border-b border-slate-200/80 flex items-center justify-between sticky top-0 z-10 shrink-0">
        <div class="min-w-0 pr-2">
          <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">
            {{
              isView
                ? t('customer.viewTitle')
                : isEdit
                ? t('customer.editTitle')
                : t('customer.createTitle')
            }}
          </h3>
          <p v-if="isView && customer" class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
            {{ `${customer.code} • ${customer.name}` }}
          </p>
        </div>

        <button
          type="button"
          @click="handleClose"
          class="w-8 h-8 rounded-full bg-slate-100 sm:bg-transparent flex items-center justify-center text-slate-500 hover:text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer shrink-0 text-xs"
          aria-label="Đóng"
        >
          ✕
        </button>
      </div>

      <!-- Drawer Body -->
      <div class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4">
        <!-- ================= VIEW (DETAIL) MODE ================= -->
        <template v-if="isView && customer">
          <!-- Profile Hero Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-sky-500 to-cyan-400 text-white font-bold text-base sm:text-lg flex items-center justify-center shrink-0 shadow-xs">
                {{ (customer.name || 'K').charAt(0).toUpperCase() }}
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded">
                    {{ customer.code }}
                  </span>
                  <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
                    {{ groupLabelMap[form.customer_group] || form.customer_group }}
                  </span>
                  <span
                    class="text-[10px] font-semibold px-1.5 py-0.5 rounded"
                    :class="customer.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                  >
                    {{ customer.is_active ? t('customer.statusActive') : t('customer.statusInactive') }}
                  </span>
                </div>
                <p class="text-sm sm:text-base font-bold text-slate-900 truncate mt-1">
                  {{ customer.name }}
                </p>
              </div>
            </div>

            <a
              v-if="customer.phone"
              :href="`tel:${customer.phone}`"
              class="w-9 h-9 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 transition-colors"
              :title="customer.phone"
            >
              <PhoneOutlined class="text-base" />
            </a>
          </div>

          <!-- Purchase Summary Stats -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
            <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3">
              <p class="text-[11px] font-medium text-slate-500">{{ t('customer.statOrders') }}</p>
              <p class="text-sm sm:text-base font-bold text-slate-800 mt-0.5 tabular-nums">{{ formatNumber(customer.total_orders) }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3">
              <p class="text-[11px] font-medium text-slate-500">{{ t('customer.statSpent') }}</p>
              <p class="text-sm sm:text-base font-bold text-sky-600 mt-0.5 tabular-nums">{{ formatPrice(customer.total_spent) }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3">
              <p class="text-[11px] font-medium text-slate-500">{{ t('customer.pointsLabel') }}</p>
              <p class="text-sm sm:text-base font-bold text-amber-600 mt-0.5 tabular-nums">{{ formatNumber(customer.points) }}</p>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3">
              <p class="text-[11px] font-medium text-slate-500">{{ t('customer.debtLabel') }}</p>
              <p class="text-sm sm:text-base font-bold mt-0.5 tabular-nums" :class="customer.debt > 0 ? 'text-rose-600' : 'text-slate-800'">
                {{ formatPrice(customer.debt) }}
              </p>
            </div>
          </div>

          <!-- Compact Key-Value Contact & Info Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden divide-y divide-slate-100">
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('customer.phoneLabel') }}</span>
              <a v-if="form.phone" :href="`tel:${form.phone}`" class="font-semibold text-sky-600 text-right">{{ form.phone }}</a>
              <span v-else class="text-slate-400">—</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('customer.emailLabel') }}</span>
              <span class="font-medium text-slate-800 text-right truncate">{{ form.email || '—' }}</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('customer.genderLabel') }} / {{ t('customer.dobLabel') }}</span>
              <span class="font-medium text-slate-800 text-right">
                {{ [form.gender ? genderLabelMap[form.gender] : null, form.date_of_birth || null].filter(Boolean).join(' • ') || '—' }}
              </span>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('customer.addressSection') }}</span>
              <span class="font-medium text-slate-800 text-right leading-snug">{{ fullAddressPreview || '—' }}</span>
            </div>
            <div v-if="form.note" class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('customer.noteLabel') }}</span>
              <span class="text-slate-700 text-right whitespace-pre-line leading-snug">{{ form.note }}</span>
            </div>
          </div>
        </template>

        <!-- ================= CREATE / EDIT MODE ================= -->
        <template v-else>
          <!-- Section 1: Basic Info -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3 sm:space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
              <UserOutlined class="text-sky-600" />
              <h4 class="text-xs sm:text-sm font-bold text-slate-800">{{ t('customer.basicInfoSection') }}</h4>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
              <!-- Name -->
              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.nameLabel') }} <span class="text-rose-500">*</span>
                </label>
                <a-input
                  v-model:value="form.name"
                  :size="isMobile ? 'large' : 'middle'"
                  :placeholder="t('customer.namePlaceholder')"
                  :status="errors.name ? 'error' : ''"
                  @input="clearError('name')"
                />
                <p v-if="errors.name" class="text-xs text-rose-500 mt-1">{{ errors.name }}</p>
              </div>

              <!-- Code -->
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.codeLabel') }}
                </label>
                <a-input
                  v-model:value="form.code"
                  :size="isMobile ? 'large' : 'middle'"
                  :placeholder="t('customer.codePlaceholder')"
                  :status="errors.code ? 'error' : ''"
                  @input="clearError('code')"
                >
                  <template #prefix><BarcodeOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.code" class="text-xs text-rose-500 mt-1">{{ errors.code }}</p>
              </div>

              <!-- Customer Group -->
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.groupLabel') }}
                </label>
                <a-select
                  v-model:value="form.customer_group"
                  :size="isMobile ? 'large' : 'middle'"
                  class="w-full"
                >
                  <a-select-option value="retail">{{ t('customer.groupRetail') }}</a-select-option>
                  <a-select-option value="wholesale">{{ t('customer.groupWholesale') }}</a-select-option>
                  <a-select-option value="vip">{{ t('customer.groupVip') }}</a-select-option>
                </a-select>
              </div>

              <!-- Phone -->
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.phoneLabel') }}
                </label>
                <a-input
                  v-model:value="form.phone"
                  :size="isMobile ? 'large' : 'middle'"
                  :placeholder="t('customer.phonePlaceholder')"
                  :status="errors.phone ? 'error' : ''"
                  @input="clearError('phone')"
                >
                  <template #prefix><PhoneOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.phone" class="text-xs text-rose-500 mt-1">{{ errors.phone }}</p>
              </div>

              <!-- Email -->
              <div class="col-span-2 sm:col-span-1">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.emailLabel') }}
                </label>
                <a-input
                  v-model:value="form.email"
                  :size="isMobile ? 'large' : 'middle'"
                  placeholder="example@gmail.com"
                  :status="errors.email ? 'error' : ''"
                  @input="clearError('email')"
                >
                  <template #prefix><MailOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.email" class="text-xs text-rose-500 mt-1">{{ errors.email }}</p>
              </div>

              <!-- Gender -->
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.genderLabel') }}
                </label>
                <a-select
                  v-model:value="form.gender"
                  :size="isMobile ? 'large' : 'middle'"
                  :placeholder="t('customer.genderPlaceholder')"
                  allow-clear
                  class="w-full"
                >
                  <a-select-option value="male">{{ t('customer.genderMale') }}</a-select-option>
                  <a-select-option value="female">{{ t('customer.genderFemale') }}</a-select-option>
                  <a-select-option value="other">{{ t('customer.genderOther') }}</a-select-option>
                </a-select>
              </div>

              <!-- Date of Birth -->
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.dobLabel') }}
                </label>
                <a-date-picker
                  v-model:value="form.date_of_birth"
                  :size="isMobile ? 'large' : 'middle'"
                  value-format="YYYY-MM-DD"
                  format="DD/MM/YYYY"
                  placeholder="DD/MM/YYYY"
                  allow-clear
                  class="!w-full"
                />
              </div>
            </div>
          </div>

          <!-- Section 2: Address -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3 sm:space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
              <HomeOutlined class="text-sky-600" />
              <h4 class="text-xs sm:text-sm font-bold text-slate-800">{{ t('customer.addressSection') }}</h4>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.provinceLabel') }}
                </label>
                <a-select
                  v-model:value="form.province_id"
                  :size="isMobile ? 'large' : 'middle'"
                  show-search
                  allow-clear
                  :placeholder="t('customer.provincePlaceholder')"
                  :filter-option="filterOption"
                  :loading="isLoadingData"
                  class="w-full"
                  @change="handleProvinceChange"
                >
                  <a-select-option
                    v-for="p in provinces"
                    :key="p.code"
                    :value="p.code"
                    :label="p.name"
                  >
                    {{ p.name }}
                  </a-select-option>
                </a-select>
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.wardLabel') }}
                </label>
                <a-select
                  v-model:value="form.ward_id"
                  :size="isMobile ? 'large' : 'middle'"
                  show-search
                  allow-clear
                  :placeholder="t('customer.wardPlaceholder')"
                  :filter-option="filterOption"
                  :disabled="!form.province_id"
                  :loading="isLoadingWards"
                  class="w-full"
                >
                  <a-select-option
                    v-for="w in wards"
                    :key="w.code"
                    :value="w.code"
                    :label="w.name"
                  >
                    {{ w.name }}
                  </a-select-option>
                </a-select>
              </div>

              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.addressLabel') }}
                </label>
                <a-input
                  v-model:value="form.address"
                  :size="isMobile ? 'large' : 'middle'"
                  :placeholder="t('customer.addressPlaceholder')"
                />
              </div>
            </div>
          </div>

          <!-- Section 3: Loyalty Points, Debt & Note -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3 sm:space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-2">
              <WalletOutlined class="text-sky-600" />
              <h4 class="text-xs sm:text-sm font-bold text-slate-800">{{ t('customer.loyaltyDebtSection') }}</h4>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  <GiftOutlined class="text-amber-500 mr-1" />
                  {{ t('customer.pointsLabel') }}
                </label>
                <a-input-number
                  v-model:value="form.points"
                  :size="isMobile ? 'large' : 'middle'"
                  :min="0"
                  class="!w-full"
                />
              </div>

              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.debtLabel') }}
                </label>
                <a-input-number
                  v-model:value="form.debt"
                  :size="isMobile ? 'large' : 'middle'"
                  :min="0"
                  :formatter="priceInputFormatter"
                  :parser="priceInputParser"
                  class="!w-full"
                  addon-after="đ"
                />
              </div>

              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">
                  {{ t('customer.noteLabel') }}
                </label>
                <a-textarea
                  v-model:value="form.note"
                  :rows="2"
                  :placeholder="t('customer.notePlaceholder')"
                />
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Drawer Footer -->
      <div class="px-4 py-3 sm:px-5 sm:py-3.5 bg-white border-t border-slate-200 grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 sticky bottom-0 z-10 shrink-0 pb-safe">
        <button
          type="button"
          @click="handleClose"
          class="px-4 h-10 sm:h-9 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
        >
          {{ isView ? t('customer.closeBtn') : t('customer.cancelBtn') }}
        </button>

        <button
          v-if="isView"
          type="button"
          @click="switchToEdit"
          class="px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer"
        >
          {{ t('customer.editBtn') }}
        </button>

        <button
          v-else
          type="button"
          :disabled="isSubmitting"
          @click="handleSubmit"
          class="px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-60 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer inline-flex items-center justify-center gap-2"
        >
          <a-spin v-if="isSubmitting" size="small" />
          <span>{{ isEdit ? t('customer.saveUpdateBtn') : t('customer.saveCreateBtn') }}</span>
        </button>
      </div>
    </div>
  </a-drawer>
</template>
