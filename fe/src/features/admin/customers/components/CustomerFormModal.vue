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
const drawerWidth = computed(() => {
  if (breakpoints.smaller('md').value) return '100%'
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
    :width="drawerWidth"
    :closable="false"
    :maskClosable="true"
    placement="right"
    :body-style="{ padding: 0 }"
    class="customer-drawer"
    @close="handleClose"
  >
    <div class="flex flex-col h-full bg-slate-50/70">
      <!-- Drawer Header -->
      <div class="px-5 py-4 bg-white border-b border-slate-200 flex items-center justify-between sticky top-0 z-10 shrink-0">
        <div>
          <h3 class="text-base font-bold text-slate-800 leading-tight">
            {{
              isView
                ? t('customer.viewTitle')
                : isEdit
                ? t('customer.editTitle')
                : t('customer.createTitle')
            }}
          </h3>
          <p v-if="isView && customer" class="text-xs text-slate-500 mt-0.5">
            {{ `${customer.code} • ${customer.name}` }}
          </p>
        </div>

        <button
          type="button"
          @click="handleClose"
          class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
        >
          ✕
        </button>
      </div>

      <!-- Drawer Body -->
      <div class="flex-1 overflow-y-auto p-5 space-y-5">
        <!-- View Mode Purchase Summary -->
        <div v-if="isView && customer" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="bg-white rounded-xl border border-slate-200 p-3">
            <p class="text-[11px] font-medium text-slate-500">{{ t('customer.statOrders') }}</p>
            <p class="text-base font-bold text-slate-800 mt-1 tabular-nums">{{ formatNumber(customer.total_orders) }}</p>
          </div>
          <div class="bg-white rounded-xl border border-slate-200 p-3">
            <p class="text-[11px] font-medium text-slate-500">{{ t('customer.statSpent') }}</p>
            <p class="text-base font-bold text-sky-600 mt-1 tabular-nums">{{ formatPrice(customer.total_spent) }}</p>
          </div>
          <div class="bg-white rounded-xl border border-slate-200 p-3">
            <p class="text-[11px] font-medium text-slate-500">{{ t('customer.pointsLabel') }}</p>
            <p class="text-base font-bold text-amber-600 mt-1 tabular-nums">{{ formatNumber(customer.points) }}</p>
          </div>
          <div class="bg-white rounded-xl border border-slate-200 p-3">
            <p class="text-[11px] font-medium text-slate-500">{{ t('customer.debtLabel') }}</p>
            <p class="text-base font-bold mt-1 tabular-nums" :class="customer.debt > 0 ? 'text-rose-600' : 'text-slate-800'">
              {{ formatPrice(customer.debt) }}
            </p>
          </div>
        </div>

        <!-- Section 1: Basic Info -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 border-b border-slate-100 pb-2.5">
            <UserOutlined class="text-sky-600" />
            <h4 class="text-sm font-bold text-slate-800">{{ t('customer.basicInfoSection') }}</h4>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Name -->
            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.nameLabel') }} <span v-if="!isView" class="text-rose-500">*</span>
              </label>
              <div v-if="isView" class="text-sm font-semibold text-slate-800 py-1">
                {{ form.name || '—' }}
              </div>
              <template v-else>
                <a-input
                  v-model:value="form.name"
                  :placeholder="t('customer.namePlaceholder')"
                  :status="errors.name ? 'error' : ''"
                  @input="clearError('name')"
                />
                <p v-if="errors.name" class="text-xs text-rose-500 mt-1">{{ errors.name }}</p>
              </template>
            </div>

            <!-- Code -->
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.codeLabel') }}
              </label>
              <div v-if="isView" class="text-sm font-mono font-semibold text-sky-700 py-1">
                {{ form.code || '—' }}
              </div>
              <template v-else>
                <a-input
                  v-model:value="form.code"
                  :placeholder="t('customer.codePlaceholder')"
                  :status="errors.code ? 'error' : ''"
                  @input="clearError('code')"
                >
                  <template #prefix><BarcodeOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.code" class="text-xs text-rose-500 mt-1">{{ errors.code }}</p>
              </template>
            </div>

            <!-- Customer Group -->
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.groupLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-800 py-1">
                {{ groupLabelMap[form.customer_group] || form.customer_group }}
              </div>
              <a-select
                v-else
                v-model:value="form.customer_group"
                class="w-full"
              >
                <a-select-option value="retail">{{ t('customer.groupRetail') }}</a-select-option>
                <a-select-option value="wholesale">{{ t('customer.groupWholesale') }}</a-select-option>
                <a-select-option value="vip">{{ t('customer.groupVip') }}</a-select-option>
              </a-select>
            </div>

            <!-- Phone -->
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.phoneLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-800 py-1">
                {{ form.phone || '—' }}
              </div>
              <template v-else>
                <a-input
                  v-model:value="form.phone"
                  :placeholder="t('customer.phonePlaceholder')"
                  :status="errors.phone ? 'error' : ''"
                  @input="clearError('phone')"
                >
                  <template #prefix><PhoneOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.phone" class="text-xs text-rose-500 mt-1">{{ errors.phone }}</p>
              </template>
            </div>

            <!-- Email -->
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.emailLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-800 py-1">
                {{ form.email || '—' }}
              </div>
              <template v-else>
                <a-input
                  v-model:value="form.email"
                  placeholder="example@gmail.com"
                  :status="errors.email ? 'error' : ''"
                  @input="clearError('email')"
                >
                  <template #prefix><MailOutlined class="text-slate-400" /></template>
                </a-input>
                <p v-if="errors.email" class="text-xs text-rose-500 mt-1">{{ errors.email }}</p>
              </template>
            </div>

            <!-- Gender -->
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.genderLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-800 py-1">
                {{ form.gender ? genderLabelMap[form.gender] : '—' }}
              </div>
              <a-select
                v-else
                v-model:value="form.gender"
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
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.dobLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-800 py-1">
                {{ form.date_of_birth || '—' }}
              </div>
              <a-input
                v-else
                v-model:value="form.date_of_birth"
                type="date"
              />
            </div>
          </div>
        </div>

        <!-- Section 2: Address -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 border-b border-slate-100 pb-2.5">
            <HomeOutlined class="text-sky-600" />
            <h4 class="text-sm font-bold text-slate-800">{{ t('customer.addressSection') }}</h4>
          </div>

          <div v-if="isView" class="text-sm text-slate-700">
            {{ fullAddressPreview || '—' }}
          </div>

          <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.provinceLabel') }}
              </label>
              <a-select
                v-model:value="form.province_id"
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
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.wardLabel') }}
              </label>
              <a-select
                v-model:value="form.ward_id"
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

            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.addressLabel') }}
              </label>
              <a-input
                v-model:value="form.address"
                :placeholder="t('customer.addressPlaceholder')"
              />
            </div>
          </div>
        </div>

        <!-- Section 3: Loyalty Points, Debt & Note -->
        <div class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 border-b border-slate-100 pb-2.5">
            <WalletOutlined class="text-sky-600" />
            <h4 class="text-sm font-bold text-slate-800">{{ t('customer.loyaltyDebtSection') }}</h4>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                <GiftOutlined class="text-amber-500 mr-1" />
                {{ t('customer.pointsLabel') }}
              </label>
              <div v-if="isView" class="text-sm font-semibold text-amber-600 py-1 tabular-nums">
                {{ formatNumber(form.points) }}
              </div>
              <a-input-number
                v-else
                v-model:value="form.points"
                :min="0"
                class="!w-full"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.debtLabel') }}
              </label>
              <div v-if="isView" class="text-sm font-semibold py-1 tabular-nums" :class="(form.debt || 0) > 0 ? 'text-rose-600' : 'text-slate-800'">
                {{ formatPrice(form.debt) }}
              </div>
              <a-input-number
                v-else
                v-model:value="form.debt"
                :min="0"
                :formatter="priceInputFormatter"
                :parser="priceInputParser"
                class="!w-full"
                addon-after="đ"
              />
            </div>

            <div class="sm:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                {{ t('customer.noteLabel') }}
              </label>
              <div v-if="isView" class="text-sm text-slate-700 whitespace-pre-line py-1">
                {{ form.note || '—' }}
              </div>
              <a-textarea
                v-else
                v-model:value="form.note"
                :rows="3"
                :placeholder="t('customer.notePlaceholder')"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Drawer Footer -->
      <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex items-center justify-end gap-2.5 sticky bottom-0 z-10 shrink-0">
        <button
          type="button"
          @click="handleClose"
          class="px-4 h-9 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
        >
          {{ isView ? t('customer.closeBtn') : t('customer.cancelBtn') }}
        </button>

        <button
          v-if="isView"
          type="button"
          @click="switchToEdit"
          class="px-5 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer"
        >
          {{ t('customer.editBtn') }}
        </button>

        <button
          v-else
          type="button"
          :disabled="isSubmitting"
          @click="handleSubmit"
          class="px-5 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 disabled:opacity-60 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer inline-flex items-center gap-2"
        >
          <a-spin v-if="isSubmitting" size="small" />
          <span>{{ isEdit ? t('customer.saveUpdateBtn') : t('customer.saveCreateBtn') }}</span>
        </button>
      </div>
    </div>
  </a-drawer>
</template>
