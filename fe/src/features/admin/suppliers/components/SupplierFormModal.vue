<script setup lang="ts">
import { ref, reactive, computed, watch } from 'vue'
import {
  TagOutlined,
  BarcodeOutlined,
  PhoneOutlined,
  MailOutlined,
  BankOutlined,
  UserOutlined,
  HomeOutlined,
} from '@ant-design/icons-vue'
import type { Bank, Province, Supplier, SupplierFormData, Ward } from '../types'
import { supplierSchema } from '../types'
import { useSupplierStore } from '../stores/supplierStore'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'

interface Props {
  visible: boolean
  supplier?: Supplier | null
  mode?: 'create' | 'edit' | 'view'
}

const props = withDefaults(defineProps<Props>(), {
  supplier: null,
  mode: 'create',
})

interface Emits {
  (e: 'update:visible', val: boolean): void
  (e: 'success'): void
}

const emit = defineEmits<Emits>()

const toast = useToast()
const { t } = useI18n()
const supplierStore = useSupplierStore()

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
const banks = ref<Bank[]>([])
const isLoadingWards = ref(false)

const defaultForm: SupplierFormData = {
  code: '',
  name: '',
  phone: '',
  email: '',
  address: '',
  province_id: undefined,
  ward_id: undefined,
  contact_person: '',
  contact_phone: '',
  bank_name: undefined,
  bank_account: '',
  bank_account_name: '',
  opening_balance: 0,
  note: '',
  is_active: true,
}

const form = ref<SupplierFormData>({ ...defaultForm })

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

const selectedBank = computed(() => {
  if (!form.value.bank_name) return null
  return banks.value.find((b) => b.short_name === form.value.bank_name || b.name === form.value.bank_name) || null
})

async function handleProvinceChange(provinceCode?: number | null) {
  form.value.ward_id = undefined
  wards.value = []
  if (!provinceCode) return

  isLoadingWards.value = true
  try {
    wards.value = await supplierStore.fetchWards(provinceCode)
  } catch (err: any) {
    console.error('Lỗi tải danh sách phường xã:', err)
  } finally {
    isLoadingWards.value = false
  }
}

function filterOptionByName(input: string, option: any) {
  const label = option.label || option.name || ''
  return label.toLowerCase().includes(input.toLowerCase())
}

function filterBankOption(input: string, option: any) {
  const text = `${option.label || ''} ${option.value || ''}`.toLowerCase()
  return text.includes(input.toLowerCase())
}

function switchToEditMode() {
  currentMode.value = 'edit'
}

watch(
  () => props.visible,
  async (val) => {
    resetErrors()
    if (val) {
      isLoadingData.value = true
      currentMode.value = props.mode || (props.supplier?.id ? 'edit' : 'create')
      try {
        await Promise.all([
          supplierStore.fetchProvinces(),
          supplierStore.fetchBanks(),
        ])
        provinces.value = supplierStore.provinces
        banks.value = supplierStore.banks

        if (props.supplier) {
          form.value = {
            id: props.supplier.id,
            code: props.supplier.code || '',
            name: props.supplier.name,
            phone: props.supplier.phone || '',
            email: props.supplier.email || '',
            address: props.supplier.address || '',
            province_id: props.supplier.province_id ? Number(props.supplier.province_id) : undefined,
            ward_id: props.supplier.ward_id ? Number(props.supplier.ward_id) : undefined,
            contact_person: props.supplier.contact_person || '',
            contact_phone: props.supplier.contact_phone || '',
            bank_name: props.supplier.bank_name || undefined,
            bank_account: props.supplier.bank_account || '',
            bank_account_name: props.supplier.bank_account_name || '',
            opening_balance: props.supplier.opening_balance !== undefined && props.supplier.opening_balance !== null
              ? Number(props.supplier.opening_balance)
              : 0,
            note: props.supplier.note || '',
            is_active: props.supplier.is_active ?? true,
          }

          if (form.value.province_id) {
            isLoadingWards.value = true
            try {
              wards.value = await supplierStore.fetchWards(form.value.province_id)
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
      } catch (err: any) {
        console.error('Lỗi khi tải dữ liệu ban đầu:', err)
      } finally {
        isLoadingData.value = false
      }
    }
  },
  { immediate: true }
)

function validate(): boolean {
  resetErrors()
  const result = supplierSchema.safeParse(form.value)
  if (!result.success) {
    result.error.issues.forEach((issue) => {
      const field = issue.path[0] as string
      if (field && !errors[field]) {
        errors[field] = issue.message
      }
    })
    return false
  }
  return true
}

async function handleSubmit() {
  if (isView.value) return
  if (!validate()) {
    return
  }

  isSubmitting.value = true
  try {
    const payload: SupplierFormData = {
      ...form.value,
      name: form.value.name.trim(),
      code: isEdit.value && form.value.code ? form.value.code.trim() : undefined,
      phone: form.value.phone?.trim() || '',
      email: form.value.email?.trim() || '',
      address: form.value.address?.trim() || '',
      province_id: form.value.province_id || null,
      ward_id: form.value.ward_id || null,
      contact_person: form.value.contact_person?.trim() || '',
      contact_phone: form.value.contact_phone?.trim() || '',
      bank_name: form.value.bank_name?.trim() || '',
      bank_account: form.value.bank_account?.trim() || '',
      bank_account_name: form.value.bank_account_name?.trim() || '',
      opening_balance: Number(form.value.opening_balance) || 0,
      note: form.value.note?.trim() || '',
      is_active: Boolean(form.value.is_active),
    }

    if (isEdit.value && props.supplier?.id) {
      await supplierStore.updateSupplier(props.supplier.id, payload)
      toast.success(t('supplier.updateSuccess', { name: form.value.name }))
    } else {
      await supplierStore.createSupplier(payload)
      toast.success(t('supplier.createSuccess', { name: form.value.name }))
    }
    emit('update:visible', false)
    emit('success')
  } catch (err: any) {
    const apiErrors = err.response?.data?.errors
    if (apiErrors) {
      Object.keys(apiErrors).forEach((key) => {
        errors[key] = Array.isArray(apiErrors[key]) ? apiErrors[key][0] : apiErrors[key]
      })
    }
    const message = err.response?.data?.message || err.message || t('supplier.saveError')
    toast.error(message)
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <a-drawer
    :open="visible"
    :placement="isMobile ? 'bottom' : 'right'"
    :width="isMobile ? undefined : drawerWidth"
    :height="isMobile ? '92vh' : undefined"
    :closable="false"
    :mask-closable="true"
    destroy-on-close
    :z-index="1050"
    :body-style="{ padding: 0, height: '100%', display: 'flex', flexDirection: 'column' }"
    :content-wrapper-style="
      isMobile
        ? { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }
        : undefined
    "
    :header-style="{ display: 'none' }"
    :footer-style="{ display: 'none' }"
    class="custom-supplier-drawer"
    @close="emit('update:visible', false)"
  >
    <div class="bg-slate-50 flex flex-col h-full">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-white shrink-0">
        <div class="min-w-0 pr-2">
          <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">
            {{ isView ? t('supplier.modalDetailTitle') : isEdit ? t('supplier.modalEditTitle') : t('supplier.modalCreateTitle') }}
          </h3>
          <p v-if="isView && supplier" class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
            {{ `${supplier.code} • ${supplier.name}` }}
          </p>
        </div>
        <button
          type="button"
          @click="emit('update:visible', false)"
          class="w-8 h-8 rounded-full bg-slate-100 sm:bg-transparent text-slate-500 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shrink-0 text-xs"
          aria-label="Đóng"
        >
          ✕
        </button>
      </div>

      <div v-if="isLoadingData" class="flex-1 flex items-center justify-center">
        <a-spin size="large" />
      </div>

      <template v-else>
        <!-- ================= VIEW (DETAIL) MODE ================= -->
        <div v-if="isView" class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4">
          <!-- Profile Hero Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-4 shadow-2xs flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-sky-500 to-cyan-400 text-white font-bold text-base sm:text-lg flex items-center justify-center shrink-0 shadow-xs">
                {{ (form.name || 'N').charAt(0).toUpperCase() }}
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span v-if="form.code" class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded">
                    {{ form.code }}
                  </span>
                  <span
                    class="text-[10px] font-semibold px-1.5 py-0.5 rounded"
                    :class="form.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                  >
                    {{ form.is_active ? t('supplier.statusActive') : t('supplier.statusInactive') }}
                  </span>
                </div>
                <p class="text-sm sm:text-base font-bold text-slate-900 truncate mt-1">
                  {{ form.name || '—' }}
                </p>
              </div>
            </div>

            <a
              v-if="form.phone"
              :href="`tel:${form.phone}`"
              class="w-9 h-9 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 transition-colors"
              :title="form.phone"
            >
              <PhoneOutlined class="text-base" />
            </a>
          </div>

          <!-- Contact & Address Key-Value Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden divide-y divide-slate-100">
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.phoneLabel') }}</span>
              <a v-if="form.phone" :href="`tel:${form.phone}`" class="font-semibold text-sky-600 text-right">{{ form.phone }}</a>
              <span v-else class="text-slate-400">—</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.emailLabel') }}</span>
              <a v-if="form.email" :href="`mailto:${form.email}`" class="font-medium text-sky-600 text-right truncate">{{ form.email }}</a>
              <span v-else class="text-slate-400">—</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.contactPersonLabel') }}</span>
              <span class="font-medium text-slate-800 text-right">
                {{ [form.contact_person, form.contact_phone].filter(Boolean).join(' • ') || '—' }}
              </span>
            </div>
            <div class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.addressLabel') }}</span>
              <span class="font-medium text-slate-800 text-right leading-snug">
                {{
                  [
                    form.address,
                    selectedWard?.name || props.supplier?.ward?.name,
                    selectedProvince?.name || props.supplier?.province?.name,
                  ]
                    .filter(Boolean)
                    .join(', ') || '—'
                }}
              </span>
            </div>
            <div v-if="form.note" class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.noteLabel') }}</span>
              <span class="text-slate-700 text-right whitespace-pre-line leading-snug">{{ form.note }}</span>
            </div>
          </div>

          <!-- Bank Info Card -->
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden divide-y divide-slate-100">
            <div class="px-3.5 py-2.5 bg-slate-50/70 flex items-center gap-2">
              <BankOutlined class="text-amber-500 text-sm" />
              <span class="text-xs font-bold text-slate-700">{{ t('supplier.sectionBank') }}</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.bankNameLabel') }}</span>
              <div class="flex items-center gap-1.5 min-w-0">
                <img v-if="selectedBank?.logo" :src="selectedBank.logo" class="w-4 h-4 object-contain rounded shrink-0" alt="logo" />
                <span class="font-medium text-slate-800 truncate">{{ form.bank_name || '—' }}</span>
              </div>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.bankAccountLabel') }}</span>
              <span class="font-mono font-bold text-sky-700">{{ form.bank_account || '—' }}</span>
            </div>
            <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
              <span class="text-slate-500 shrink-0">{{ t('supplier.bankAccountNameLabel') }}</span>
              <span class="font-semibold text-slate-800 uppercase text-xs">{{ form.bank_account_name || '—' }}</span>
            </div>
          </div>
        </div>

      <form
        v-else
        @submit.prevent="handleSubmit"
        id="supplier-form"
        class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4"
      >
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3">
          <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2">
            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
            {{ t('supplier.sectionBasic') }}
          </h4>

          <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
            <div v-if="isEdit" class="col-span-2 sm:col-span-1">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.codeLabel') }}
              </label>
              <a-input
                :value="form.code"
                readonly
                disabled
                :size="isMobile ? 'large' : 'middle'"
                class="!rounded-lg font-mono uppercase !text-sm !bg-slate-100 !text-slate-500 cursor-not-allowed"
              >
                <template #prefix><BarcodeOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
            </div>

            <div class="col-span-2" :class="{ 'sm:col-span-1': isEdit }">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.nameLabel') }} <span class="text-rose-500">*</span>
              </label>
              <a-input
                v-model:value="form.name"
                :placeholder="t('supplier.namePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="200"
                :status="errors.name ? 'error' : ''"
                class="!rounded-lg !text-sm"
                @input="clearError('name')"
              >
                <template #prefix><TagOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
              <span v-if="errors.name" class="block text-xs text-rose-500 font-medium mt-1">
                {{ errors.name }}
              </span>
            </div>

            <div class="col-span-2 sm:col-span-1">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.phoneLabel') }}
              </label>
              <a-input
                v-model:value="form.phone"
                :placeholder="t('supplier.phonePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="20"
                :status="errors.phone ? 'error' : ''"
                class="!rounded-lg !text-sm"
                @input="clearError('phone')"
              >
                <template #prefix><PhoneOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
              <span v-if="errors.phone" class="block text-xs text-rose-500 font-medium mt-1">
                {{ errors.phone }}
              </span>
            </div>

            <div class="col-span-2 sm:col-span-1">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.emailLabel') }}
              </label>
              <a-input
                v-model:value="form.email"
                :placeholder="t('supplier.emailPlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="150"
                :status="errors.email ? 'error' : ''"
                class="!rounded-lg !text-sm"
                @input="clearError('email')"
              >
                <template #prefix><MailOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
              <span v-if="errors.email" class="block text-xs text-rose-500 font-medium mt-1">
                {{ errors.email }}
              </span>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3">
          <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2">
            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
            {{ t('supplier.sectionContact') }}
          </h4>
          <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.contactPersonLabel') }}
              </label>
              <a-input
                v-model:value="form.contact_person"
                :placeholder="t('supplier.contactPersonPlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="150"
                class="!rounded-lg !text-sm"
              >
                <template #prefix><UserOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.contactPhoneLabel') }}
              </label>
              <a-input
                v-model:value="form.contact_phone"
                :placeholder="t('supplier.contactPhonePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="20"
                class="!rounded-lg !text-sm"
              >
                <template #prefix><PhoneOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3">
          <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            {{ t('supplier.sectionTaxAddress') }}
          </h4>
          <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.provinceLabel') }}
              </label>
              <a-select
                v-model:value="form.province_id"
                :placeholder="t('supplier.provincePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                class="w-full !rounded-lg !text-sm"
                allow-clear
                show-search
                :filter-option="filterOptionByName"
                @change="handleProvinceChange"
              >
                <a-select-option
                  v-for="prov in provinces"
                  :key="prov.code"
                  :value="prov.code"
                  :label="prov.name"
                >
                  {{ prov.name }}
                </a-select-option>
              </a-select>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.wardLabel') }}
              </label>
              <a-select
                v-model:value="form.ward_id"
                :placeholder="form.province_id ? t('supplier.wardPlaceholder') : 'Chọn tỉnh thành trước'"
                :disabled="!form.province_id"
                :loading="isLoadingWards"
                :size="isMobile ? 'large' : 'middle'"
                class="w-full !rounded-lg !text-sm"
                allow-clear
                show-search
                :filter-option="filterOptionByName"
              >
                <a-select-option
                  v-for="ward in wards"
                  :key="ward.code"
                  :value="ward.code"
                  :label="ward.name"
                >
                  {{ ward.name }}
                </a-select-option>
              </a-select>
            </div>

            <div class="col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.addressLabel') }}
              </label>
              <a-input
                v-model:value="form.address"
                :placeholder="t('supplier.addressPlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="255"
                class="!rounded-lg !text-sm"
              >
                <template #prefix><HomeOutlined class="text-slate-400 text-sm mr-0.5" /></template>
              </a-input>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3">
          <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2 border-b border-slate-100 pb-2">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            {{ t('supplier.sectionBank') }}
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.bankNameLabel') }}
              </label>
              <a-select
                v-model:value="form.bank_name"
                :placeholder="t('supplier.bankNamePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                class="w-full !rounded-lg !text-sm"
                allow-clear
                show-search
                :filter-option="filterBankOption"
              >
                <a-select-option
                  v-for="b in banks"
                  :key="b.id"
                  :value="b.short_name || b.name"
                  :label="`${b.short_name ? b.short_name + ' - ' : ''}${b.name}`"
                >
                  <div class="flex items-center gap-2">
                    <img v-if="b.logo" :src="b.logo" class="w-5 h-5 object-contain rounded shrink-0" :alt="b.code || ''" />
                    <span class="font-medium text-xs truncate">{{ b.short_name || b.name }}</span>
                    <span v-if="b.short_name && b.code" class="text-[10px] text-slate-400 font-mono">({{ b.code }})</span>
                  </div>
                </a-select-option>
              </a-select>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.bankAccountLabel') }}
              </label>
              <a-input
                v-model:value="form.bank_account"
                :placeholder="t('supplier.bankAccountPlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="50"
                class="!rounded-lg font-mono !text-sm"
              />
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">
                {{ t('supplier.bankAccountNameLabel') }}
              </label>
              <a-input
                v-model:value="form.bank_account_name"
                :placeholder="t('supplier.bankAccountNamePlaceholder')"
                :size="isMobile ? 'large' : 'middle'"
                maxlength="150"
                class="!rounded-lg !text-sm uppercase"
              />
            </div>
          </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-2">
          <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-violet-500"></span>
            {{ t('supplier.noteLabel') }}
          </h4>
          <div>
            <a-textarea
              v-model:value="form.note"
              :rows="2"
              :placeholder="t('supplier.notePlaceholder')"
              class="!rounded-lg !text-sm !p-2.5"
            />
          </div>
        </div>
      </form>
      </template>

      <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 px-4 py-3 sm:px-5 sm:py-3.5 border-t border-slate-200 bg-white shrink-0 sticky bottom-0 z-20 pb-safe">

        <template v-if="isView">
          <button
            type="button"
            class="w-full sm:w-auto px-4 h-10 sm:h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
            @click="emit('update:visible', false)"
          >
            {{ t('supplier.cancelModal') }}
          </button>
          <button
            type="button"
            @click="switchToEditMode"
            :disabled="isLoadingData"
            class="w-full sm:w-auto inline-flex items-center justify-center px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer disabled:opacity-50 select-none"
          >
            <span class="!text-white text-white leading-none">{{ t('supplier.editBtn') }}</span>
          </button>
        </template>

        <template v-else>
          <button
            type="button"
            class="w-full sm:w-auto px-4 h-10 sm:h-9 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-600 text-xs sm:text-sm font-semibold transition-colors cursor-pointer select-none"
            @click="emit('update:visible', false)"
          >
            {{ t('supplier.cancelModal') }}
          </button>
          <button
            type="submit"
            form="supplier-form"
            :disabled="isLoadingData || isSubmitting"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed select-none"
          >
            <span v-if="isSubmitting" class="w-3.5 h-3.5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
            <span class="!text-white text-white leading-none">
              {{ isEdit ? t('supplier.submitUpdate') : t('supplier.submitCreate') }}
            </span>
          </button>
        </template>
      </div>
    </div>
  </a-drawer>
</template>
