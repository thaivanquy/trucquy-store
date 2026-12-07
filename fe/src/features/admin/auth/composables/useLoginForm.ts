import { ref } from 'vue'
import { storeToRefs } from 'pinia'
import { useForm } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import { loginSchema, type LoginFormData } from '../types'
import { useAuthStore } from '../stores/authStore'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'

export function useLoginForm() {
  const router = useRouter()
  const route = useRoute()
  const authStore = useAuthStore()
  const { isLoading, errorMessage } = storeToRefs(authStore)
  const toast = useToast()
  const { t } = useI18n()
  const showPassword = ref(false)

  const form = useForm<LoginFormData>({
    validationSchema: toTypedSchema(loginSchema),
    initialValues: {
      email: '',
      password: '',
      remember: true,
    },
  })

  function togglePasswordVisibility() {
    showPassword.value = !showPassword.value
  }

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      await authStore.login(values)
      toast.success(t('auth.loginSuccess'))
      const defaultPath = authStore.isStaff ? '/pos' : '/admin'
      const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
        ? route.query.redirect
        : defaultPath
      router.push(redirect)
    } catch {
      if (errorMessage.value) {
        const msg = errorMessage.value
        if (msg.includes('Thông tin tài khoản hoặc mật khẩu không chính xác')) {
          toast.error(t('auth.invalidCredentials'))
        } else if (msg.includes('Tài khoản đã bị vô hiệu hóa')) {
          toast.error(t('auth.accountDisabled'))
        } else if (msg.includes('Đăng nhập không thành công')) {
          toast.error(t('auth.loginFailed'))
        } else {
          toast.error(msg)
        }
      }
    }
  })

  return {
    form,
    showPassword,
    togglePasswordVisibility,
    onSubmit,
    isLoading,
    errorMessage,
  }
}
