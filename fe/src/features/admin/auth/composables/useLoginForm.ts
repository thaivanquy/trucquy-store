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
      const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
        ? route.query.redirect
        : '/admin'
      router.push(redirect)
    } catch {
      if (errorMessage.value) {
        toast.error(errorMessage.value)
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
