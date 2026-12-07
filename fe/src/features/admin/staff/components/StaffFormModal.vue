<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import type { StaffMember, StaffPayload } from '../types'

const props = defineProps<{
  open: boolean
  staff: StaffMember | null
  submitting: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'submit', payload: StaffPayload): void
}>()

const formState = reactive<{
  name: string
  username: string
  email: string
  password: string
}>({
  name: '',
  username: '',
  email: '',
  password: '',
})

const errors = ref<{ name?: string; username?: string; email?: string; password?: string }>({})

watch(
  () => [props.open, props.staff] as const,
  ([isOpen, staff]) => {
    if (!isOpen) return
    errors.value = {}
    if (staff) {
      formState.name = staff.name
      formState.username = staff.username || ''
      formState.email = staff.email || ''
      formState.password = ''
    } else {
      formState.name = ''
      formState.username = ''
      formState.email = ''
      formState.password = 'user@123'
    }
  },
  { immediate: true },
)

function handleClose() {
  emit('update:open', false)
}

function validate(): boolean {
  const nextErrors: { name?: string; username?: string; email?: string; password?: string } = {}
  const name = formState.name.trim()
  const username = formState.username.trim()
  const email = formState.email.trim()
  const password = formState.password

  if (!name) {
    nextErrors.name = 'Vui lòng nhập tên nhân viên'
  }
  if (!username) {
    nextErrors.username = 'Vui lòng nhập tài khoản đăng nhập'
  } else if (!/^[a-zA-Z0-9_-]+$/.test(username)) {
    nextErrors.username = 'Tài khoản chỉ gồm chữ cái, số, dấu - hoặc _'
  }
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    nextErrors.email = 'Email không đúng định dạng'
  }
  if (password && password.length < 6) {
    nextErrors.password = 'Mật khẩu phải có ít nhất 6 ký tự'
  }

  errors.value = nextErrors
  return Object.keys(nextErrors).length === 0
}

function handleSubmit() {
  if (!validate()) return

  const payload: StaffPayload = {
    name: formState.name.trim(),
    username: formState.username.trim(),
    email: formState.email.trim() || null,
    is_active: props.staff ? props.staff.is_active : true,
  }
  if (formState.password) {
    payload.password = formState.password
  }

  emit('submit', payload)
}
</script>

<template>
  <a-modal
    :open="open"
    :title="staff ? 'Cập nhật tài khoản nhân viên' : 'Tạo tài khoản nhân viên POS'"
    :confirm-loading="submitting"
    ok-text="Lưu lại"
    cancel-text="Hủy"
    destroy-on-close
    @cancel="handleClose"
    @ok="handleSubmit"
  >
    <div class="space-y-4 pt-2">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
          Tên nhân viên <span class="text-rose-500">*</span>
        </label>
        <a-input
          v-model:value="formState.name"
          placeholder="Ví dụ: Nguyễn Văn A"
          :status="errors.name ? 'error' : undefined"
        />
        <p v-if="errors.name" class="text-xs text-rose-500 mt-1">{{ errors.name }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
          Tài khoản đăng nhập <span class="text-rose-500">*</span>
        </label>
        <a-input
          v-model:value="formState.username"
          placeholder="Ví dụ: nhanvien01"
          :status="errors.username ? 'error' : undefined"
        />
        <p v-if="errors.username" class="text-xs text-rose-500 mt-1">{{ errors.username }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
          Email <span class="text-xs font-normal text-slate-400">(không bắt buộc)</span>
        </label>
        <a-input
          v-model:value="formState.email"
          placeholder="nhanvien@trucquy.vn"
          :status="errors.email ? 'error' : undefined"
        />
        <p v-if="errors.email" class="text-xs text-rose-500 mt-1">{{ errors.email }}</p>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">
          {{ staff ? 'Mật khẩu mới (để trống nếu không đổi)' : 'Mật khẩu' }}
        </label>
        <a-input-password
          v-model:value="formState.password"
          :placeholder="staff ? 'Nhập mật khẩu mới nếu muốn đổi' : 'Mặc định: user@123'"
          :status="errors.password ? 'error' : undefined"
        />
        <p v-if="!staff" class="text-xs text-slate-500 mt-1">
          Mật khẩu mặc định khi tạo là <span class="font-mono font-semibold text-sky-600">user@123</span>. Admin có thể đổi tại đây hoặc nhân viên tự đổi sau khi đăng nhập.
        </p>
        <p v-if="errors.password" class="text-xs text-rose-500 mt-1">{{ errors.password }}</p>
      </div>
    </div>
  </a-modal>
</template>
