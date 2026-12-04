<script setup lang="ts">
import { useI18n } from '@/i18n'

const { t } = useI18n()
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-50 px-4">
    <p class="text-sm sm:text-base font-medium text-slate-600">
      {{ t('shop.underDevelopment') }}
    </p>
  </div>
</template>
