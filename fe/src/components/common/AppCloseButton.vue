<script setup lang="ts">
import { CloseOutlined } from '@ant-design/icons-vue'

withDefaults(
  defineProps<{
    ariaLabel?: string
  }>(),
  {
    ariaLabel: 'Đóng',
  }
)

defineEmits<{
  click: [event: MouseEvent]
}>()
</script>

<template>
  <button
    type="button"
    @click="$emit('click', $event)"
    class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
    :aria-label="ariaLabel"
  >
    <CloseOutlined class="text-xs" />
  </button>
</template>
