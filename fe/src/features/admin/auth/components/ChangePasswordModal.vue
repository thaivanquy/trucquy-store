<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import AppCloseButton from '@/components/common/AppCloseButton.vue'
import { authService } from '../services/authService'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
}>()

const toast = useToast()
const { t } = useI18n()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const isSubmitting = ref(false)

const formState = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const errors = ref<{
  current_password?: string
  password?: string
  password_confirmation?: string
}>({})

watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return
    formState.current_password = ''
    formState.password = ''
    formState.password_confirmation = ''
    errors.value = {}
  },
)

function handleClose() {
  emit('update:open', false)
}

function validate(): boolean {
  const nextErrors: {
    current_password?: string
    password?: string
    password_confirmation?: string
  } = {}

  if (!formState.current_password) {
    nextErrors.current_password = t('admin.currentPasswordRequired')
  }
  if (!formState.password) {
    nextErrors.password = t('admin.newPasswordRequired')
  } else if (formState.password.length < 6) {
    nextErrors.password = t('admin.newPasswordMin')
  }
  if (!formState.password_confirmation) {
    nextErrors.password_confirmation = t('admin.confirmPasswordRequired')
  } else if (formState.password_confirmation !== formState.password) {
    nextErrors.password_confirmation = t('admin.confirmPasswordMismatch')
  }

  errors.value = nextErrors
  return Object.keys(nextErrors).length === 0
}

async function handleSubmit() {
  if (!validate()) return
  isSubmitting.value = true
  try {
    await authService.changePassword({
      current_password: formState.current_password,
      password: formState.password,
      password_confirmation: formState.password_confirmation,
    })
    toast.success(t('admin.changePasswordSuccess'))
    emit('update:open', false)
  } catch (err: unknown) {
    const error = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
    const firstError = error.response?.data?.errors
      ? Object.values(error.response.data.errors)[0]?.[0]
      : undefined
    const rawMsg = firstError || error.response?.data?.message || ''
    if (rawMsg.includes('Mật khẩu hiện tại không chính xác')) {
      toast.error(t('admin.currentPasswordIncorrect'))
    } else {
      toast.error(rawMsg || t('admin.changePasswordError'))
    }
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <a-drawer
    :open="open"
    :placement="isMobile ? 'bottom' : 'right'"
    :width="isMobile ? undefined : 440"
    :height="isMobile ? 'auto' : undefined"
    :closable="false"
    :mask-closable="true"
    destroy-on-close
    :z-index="1050"
    :body-style="{ padding: 0, height: '100%', display: 'flex', flexDirection: 'column' }"
    :content-wrapper-style="
      isMobile
        ? { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden', maxHeight: '90vh' }
        : undefined
    "
    :header-style="{ display: 'none' }"
    :footer-style="{ display: 'none' }"
    @close="handleClose"
  >
    <div class="bg-slate-50 flex flex-col h-full">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <!-- Header -->
      <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-4 border-b border-slate-200/80 bg-white shrink-0">
        <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate !mb-0">
          {{ t('admin.changePassword') }}
        </h3>
        <AppCloseButton @click="handleClose" />
      </div>

      <!-- Body -->
      <form
        id="change-password-form"
        @submit.prevent="handleSubmit"
        class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-3.5 sm:space-y-4"
      >
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3.5 sm:p-5 shadow-2xs space-y-3.5 sm:space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ t('admin.currentPassword') }} <span class="text-rose-500">*</span>
            </label>
            <a-input-password
              v-model:value="formState.current_password"
              :placeholder="t('admin.currentPasswordPlaceholder')"
              :size="isMobile ? 'large' : 'middle'"
              class="!rounded-lg"
              :status="errors.current_password ? 'error' : undefined"
            />
            <p v-if="errors.current_password" class="text-xs text-rose-500 !mb-0 mt-1">{{ errors.current_password }}</p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ t('admin.newPassword') }} <span class="text-rose-500">*</span>
            </label>
            <a-input-password
              v-model:value="formState.password"
              :placeholder="t('admin.newPasswordPlaceholder')"
              :size="isMobile ? 'large' : 'middle'"
              class="!rounded-lg"
              :status="errors.password ? 'error' : undefined"
            />
            <p v-if="errors.password" class="text-xs text-rose-500 !mb-0 mt-1">{{ errors.password }}</p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">
              {{ t('admin.confirmPassword') }} <span class="text-rose-500">*</span>
            </label>
            <a-input-password
              v-model:value="formState.password_confirmation"
              :placeholder="t('admin.confirmPasswordPlaceholder')"
              :size="isMobile ? 'large' : 'middle'"
              class="!rounded-lg"
              :status="errors.password_confirmation ? 'error' : undefined"
            />
            <p v-if="errors.password_confirmation" class="text-xs text-rose-500 !mb-0 mt-1">{{ errors.password_confirmation }}</p>
          </div>
        </div>
      </form>

      <!-- Footer -->
      <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-t border-slate-200/80 bg-white flex items-center justify-end gap-2.5 shrink-0 pb-safe">
        <a-button @click="handleClose" :size="isMobile ? 'large' : 'middle'" class="!rounded-xl">
          {{ t('admin.cancel') }}
        </a-button>
        <a-button
          type="primary"
          html-type="submit"
          form="change-password-form"
          :loading="isSubmitting"
          :size="isMobile ? 'large' : 'middle'"
          class="!rounded-xl !bg-sky-600 hover:!bg-sky-700"
        >
          {{ t('admin.update') }}
        </a-button>
      </div>
    </div>
  </a-drawer>
</template>
