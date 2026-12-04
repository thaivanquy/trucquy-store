<script setup lang="ts">
import { computed } from 'vue'
import {
  EditOutlined,
  PictureOutlined,
  BranchesOutlined,
} from '@ant-design/icons-vue'
import type { Category } from '../types'
import { useI18n } from '@/i18n'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'

const { t } = useI18n()
const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')
const drawerWidth = computed(() => {
  if (isMobile.value) return '100%'
  if (breakpoints.smaller('lg').value) return '80%'
  return 540
})

interface Props {
  visible: boolean
  category?: Category | null
}

const props = withDefaults(defineProps<Props>(), {
  category: null,
})

interface Emits {
  (e: 'update:visible', val: boolean): void
  (e: 'edit', category: Category): void
}

const emit = defineEmits<Emits>()

function handleClose() {
  emit('update:visible', false)
}

function handleEdit() {
  if (props.category) {
    emit('edit', props.category)
    handleClose()
  }
}
</script>

<template>
  <a-drawer
    :open="visible"
    :placement="isMobile ? 'bottom' : 'right'"
    :width="isMobile ? undefined : drawerWidth"
    :height="isMobile ? '88vh' : undefined"
    :closable="false"
    :mask-closable="true"
    :z-index="1050"
    :body-style="{ padding: 0, height: '100%', display: 'flex', flexDirection: 'column' }"
    :content-wrapper-style="
      isMobile
        ? { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' }
        : undefined
    "
    :header-style="{ display: 'none' }"
    :footer-style="{ display: 'none' }"
    class="custom-category-detail-drawer"
    @close="handleClose"
  >
    <div v-if="category" class="bg-slate-50 flex flex-col h-full text-slate-800">
      <!-- Mobile Drag Handle -->
      <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
        <div class="w-10 h-1 rounded-full bg-slate-300" />
      </div>

      <div class="flex items-center justify-between px-4 py-3 sm:px-5 sm:py-4 border-b border-slate-200/80 shrink-0 bg-white">
        <div class="min-w-0 pr-2">
          <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-tight truncate">
            {{ t('category.modalDetailTitle') }}
          </h3>
          <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 truncate">
            {{ `${category.code} • ${category.name}` }}
          </p>
        </div>
        <button
          type="button"
          @click="handleClose"
          class="w-8 h-8 rounded-full bg-slate-100 sm:bg-transparent text-slate-500 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer shrink-0 text-xs"
          aria-label="Đóng"
        >
          ✕
        </button>
      </div>

      <div class="flex-1 p-3.5 sm:p-5 overflow-y-auto space-y-3.5 sm:space-y-4">
        <!-- Hero Card -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/90 shadow-2xs flex items-center gap-3">
          <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-slate-50 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
            <img
              v-if="category.image"
              :src="category.image"
              :alt="category.name"
              class="w-full h-full object-cover"
            />
            <div v-else class="text-slate-300 flex flex-col items-center">
              <PictureOutlined class="text-xl opacity-60" />
            </div>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-1.5">
              <span class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded">
                {{ category.code }}
              </span>
              <span
                class="text-[10px] font-semibold px-1.5 py-0.5 rounded"
                :class="category.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
              >
                {{ category.is_active ? t('category.statusActive') : t('category.statusInactive') }}
              </span>
            </div>
            <h4 class="text-sm sm:text-base font-bold text-slate-900 leading-snug truncate mt-1">
              {{ category.name }}
            </h4>
            <div v-if="category.parent" class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1 truncate">
              <BranchesOutlined class="text-slate-400 shrink-0" />
              <span class="truncate">{{ category.parent.name }}</span>
            </div>
          </div>
        </div>

        <!-- Compact Key-Value Info Card -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden divide-y divide-slate-100">
          <div v-if="category.slug" class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
            <span class="text-slate-500 shrink-0">Slug</span>
            <span class="font-mono text-slate-700 truncate">/{{ category.slug }}</span>
          </div>
          <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
            <span class="text-slate-500 shrink-0">{{ t('category.displayOrder') }}</span>
            <span class="font-bold text-slate-800">#{{ category.sort_order }}</span>
          </div>
          <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs sm:text-sm">
            <span class="text-slate-500 shrink-0">{{ t('category.subCategoryCountLabel') }}</span>
            <span class="font-bold text-slate-800">
              {{ t('category.subCategoriesUnit', { count: category.children ? category.children.length : 0 }) }}
            </span>
          </div>
          <div v-if="category.description" class="px-3.5 py-2.5 flex items-start justify-between gap-3 text-xs sm:text-sm">
            <span class="text-slate-500 shrink-0">{{ t('category.descSectionTitle') }}</span>
            <span class="text-slate-700 text-right whitespace-pre-line leading-snug">{{ category.description }}</span>
          </div>
        </div>

        <div v-if="category.children && category.children.length > 0" class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2">
          <h5 class="text-xs font-bold text-slate-800 uppercase tracking-wide">
            {{ t('category.directChildren', { count: category.children.length }) }}
          </h5>
          <div class="space-y-1.5 max-h-48 overflow-y-auto">
            <div
              v-for="sub in category.children"
              :key="sub.id"
              class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-100 text-xs"
            >
              <span class="font-medium text-slate-700">{{ sub.name }}</span>
              <span class="font-mono text-slate-400">{{ sub.code }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-t border-slate-200 bg-white grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2.5 shrink-0 pb-safe">
        <button
          type="button"
          @click="handleClose"
          class="px-4 h-10 sm:h-9 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
        >
          {{ t('category.closeModal') }}
        </button>

        <button
          type="button"
          @click="handleEdit"
          class="px-5 h-10 sm:h-9 rounded-xl bg-sky-600 hover:bg-sky-700 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all cursor-pointer"
        >
          {{ t('category.editBtn') }}
        </button>
      </div>
    </div>
  </a-drawer>
</template>
