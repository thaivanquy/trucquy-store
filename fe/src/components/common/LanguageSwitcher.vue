<script setup lang="ts">
import { computed, ref } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { GlobalOutlined, DownOutlined, CheckOutlined } from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'

export interface LanguageOption {
  code: string
  label: string
  flag?: string
}

withDefaults(
  defineProps<{
    languages?: LanguageOption[]
  }>(),
  {
    languages: () => [
      { code: 'VI', label: 'Tiếng Việt', flag: 'VI' },
      { code: 'EN', label: 'English', flag: 'EN' },
    ],
  },
)

const emit = defineEmits<{
  (e: 'change', code: string): void
}>()

const { locale, setLocale } = useI18n()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const mobileLangOpen = ref(false)

const activeCode = computed(() => locale.value)

function selectLanguage(code: string) {
  setLocale(code)
  mobileLangOpen.value = false
  emit('change', code)
}
</script>

<template>
  <div class="inline-flex items-center leading-normal">
    <button
      v-if="isMobile"
      type="button"
      @click="mobileLangOpen = true"
      class="flex items-center gap-1.5 py-1.5 px-2.5 rounded-lg text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer select-none font-medium text-xs border border-slate-200/80 bg-white leading-normal shadow-xs"
      aria-label="Chọn ngôn ngữ"
    >
      <GlobalOutlined class="text-sm text-slate-400" />
      <span class="font-semibold text-slate-700">{{ activeCode }}</span>
      <DownOutlined class="text-[10px] text-slate-400" />
    </button>

    <a-dropdown v-else :trigger="['click']" placement="bottomRight">
      <button
        type="button"
        class="flex items-center gap-1.5 py-1.5 px-2.5 rounded-lg text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer select-none font-medium text-xs sm:text-sm border border-slate-200/80 bg-white leading-normal shadow-xs"
        aria-label="Chọn ngôn ngữ"
      >
        <GlobalOutlined class="text-sm text-slate-400" />
        <span class="font-semibold text-slate-700">{{ activeCode }}</span>
        <DownOutlined class="text-[10px] text-slate-400" />
      </button>

      <template #overlay>
        <a-menu class="!rounded-xl !p-1.5 !min-w-[140px] !shadow-lg !border !border-slate-100">
          <a-menu-item
            v-for="lang in languages"
            :key="lang.code"
            @click="selectLanguage(lang.code)"
            :class="{ '!bg-sky-50 !text-sky-600 font-semibold': activeCode === lang.code }"
            class="!rounded-lg !py-1.5"
          >
            <div class="flex items-center justify-between gap-3 text-xs">
              <div class="flex items-center gap-2">
                <span
                  class="text-[10px] font-bold px-1.5 py-0.5 rounded leading-none tracking-wider"
                  :class="activeCode === lang.code ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-600'"
                >
                  {{ lang.flag || lang.code }}
                </span>
                <span>{{ lang.label }}</span>
              </div>
              <CheckOutlined v-if="activeCode === lang.code" class="text-sky-500 text-xs shrink-0" />
            </div>
          </a-menu-item>
        </a-menu>
      </template>
    </a-dropdown>

    <!-- Mobile Bottom Sheet for Language Selection -->
    <a-drawer
      v-if="isMobile"
      v-model:open="mobileLangOpen"
      placement="bottom"
      :closable="false"
      height="auto"
      :bodyStyle="{ padding: 0, backgroundColor: '#f8fafc' }"
      :contentWrapperStyle="{ borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }"
    >
      <div class="bg-white pt-2 pb-1 flex justify-center">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <div class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between">
        <span class="text-sm font-bold text-slate-800">Ngôn ngữ</span>
        <button
          type="button"
          @click="mobileLangOpen = false"
          class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs cursor-pointer"
          aria-label="Đóng"
        >
          ✕
        </button>
      </div>

      <div class="p-3.5 space-y-2 pb-safe">
        <button
          v-for="lang in languages"
          :key="lang.code"
          type="button"
          @click="selectLanguage(lang.code)"
          class="w-full px-4 py-3 rounded-2xl border flex items-center justify-between gap-3 transition-colors cursor-pointer"
          :class="
            activeCode === lang.code
              ? 'bg-sky-50 border-sky-300 text-sky-700 font-semibold'
              : 'bg-white border-slate-200/90 text-slate-700 hover:bg-slate-50'
          "
        >
          <div class="flex items-center gap-2.5">
            <span
              class="text-[11px] font-bold px-2 py-0.5 rounded-md leading-none tracking-wider"
              :class="activeCode === lang.code ? 'bg-sky-500 text-white' : 'bg-slate-100 text-slate-600'"
            >
              {{ lang.flag || lang.code }}
            </span>
            <span class="text-sm">{{ lang.label }}</span>
          </div>
          <CheckOutlined v-if="activeCode === lang.code" class="text-sky-600 text-sm shrink-0" />
        </button>
      </div>
    </a-drawer>
  </div>
</template>
