<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { CalendarOutlined, LeftOutlined, RightOutlined } from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'

const { t } = useI18n()

export interface DateRangeSelection {
  startDate: string // YYYY-MM-DD
  endDate: string   // YYYY-MM-DD
  presetKey?: string
}

const props = defineProps<{
  open: boolean
  startDate: string
  endDate: string
  presetKey?: string
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
  (e: 'apply', payload: DateRangeSelection): void
}>()

const breakpoints = useBreakpoints(breakpointsTailwind)
const isMobile = breakpoints.smaller('md')

const draftStart = ref<string>(props.startDate)
const draftEnd = ref<string>(props.endDate)
const draftPreset = ref<string | undefined>(props.presetKey)
const pickingEnd = ref<boolean>(false)
const hoverDate = ref<string | null>(null)

// Left calendar month anchor (first day of month)
const viewYear = ref<number>(new Date().getFullYear())
const viewMonth = ref<number>(new Date().getMonth()) // 0-11

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      draftStart.value = props.startDate
      draftEnd.value = props.endDate
      draftPreset.value = props.presetKey
      pickingEnd.value = false
      hoverDate.value = null

      const anchor = parseDate(props.startDate) ?? new Date()
      if (!isMobile.value) {
        // Show previous month on left if anchor is in current month, or anchor month on right
        const today = new Date()
        if (anchor.getFullYear() === today.getFullYear() && anchor.getMonth() === today.getMonth()) {
          const prev = new Date(anchor.getFullYear(), anchor.getMonth() - 1, 1)
          viewYear.value = prev.getFullYear()
          viewMonth.value = prev.getMonth()
        } else {
          viewYear.value = anchor.getFullYear()
          viewMonth.value = anchor.getMonth()
        }
      } else {
        viewYear.value = anchor.getFullYear()
        viewMonth.value = anchor.getMonth()
      }
    }
  },
)

function toYmd(d: Date): string {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

function parseDate(ymd?: string): Date | null {
  if (!ymd) return null
  const parts = ymd.split('-').map(Number)
  if (parts.length !== 3 || parts.some(isNaN)) return null
  return new Date(parts[0]!, parts[1]! - 1, parts[2]!)
}

function formatDisplayDate(ymd: string): string {
  const d = parseDate(ymd)
  if (!d) return ymd
  return `${String(d.getDate()).padStart(2, '0')}-${String(d.getMonth() + 1).padStart(2, '0')}-${d.getFullYear()}`
}

const presets = computed(() => {
  const now = new Date()
  const today = toYmd(now)

  const yesterdayDate = new Date(now)
  yesterdayDate.setDate(now.getDate() - 1)
  const yesterday = toYmd(yesterdayDate)

  const weekStartDate = new Date(now)
  weekStartDate.setDate(now.getDate() - 6)
  const weekStart = toYmd(weekStartDate)

  const month30StartDate = new Date(now)
  month30StartDate.setDate(now.getDate() - 29)
  const month30Start = toYmd(month30StartDate)

  const thisMonthStart = toYmd(new Date(now.getFullYear(), now.getMonth(), 1))

  const prevMonthStart = toYmd(new Date(now.getFullYear(), now.getMonth() - 1, 1))
  const prevMonthEnd = toYmd(new Date(now.getFullYear(), now.getMonth(), 0))

  return [
    { key: 'today', label: t('dashboard.todayPreset'), startDate: today, endDate: today },
    { key: 'yesterday', label: t('dashboard.yesterdayPreset'), startDate: yesterday, endDate: yesterday },
    { key: 'week', label: t('dashboard.sevenDaysPreset'), startDate: weekStart, endDate: today },
    { key: 'month', label: t('dashboard.thirtyDaysPreset'), startDate: month30Start, endDate: today },
    { key: 'this_month', label: t('dashboard.thisMonthPreset'), startDate: thisMonthStart, endDate: today },
    { key: 'prev_month', label: t('dashboard.prevMonthPreset'), startDate: prevMonthStart, endDate: prevMonthEnd },
  ]
})

function selectPreset(p: { key: string; startDate: string; endDate: string }) {
  draftStart.value = p.startDate
  draftEnd.value = p.endDate
  draftPreset.value = p.key
  pickingEnd.value = false
  hoverDate.value = null

  const d = parseDate(p.startDate)
  if (d) {
    if (!isMobile.value) {
      const endD = parseDate(p.endDate) ?? d
      if (d.getFullYear() === endD.getFullYear() && d.getMonth() === endD.getMonth()) {
        const prev = new Date(d.getFullYear(), d.getMonth() - 1, 1)
        viewYear.value = prev.getFullYear()
        viewMonth.value = prev.getMonth()
      } else {
        viewYear.value = d.getFullYear()
        viewMonth.value = d.getMonth()
      }
    } else {
      viewYear.value = d.getFullYear()
      viewMonth.value = d.getMonth()
    }
  }
}

interface CalendarDay {
  ymd: string
  day: number
  inCurrentMonth: boolean
  isToday: boolean
}

function buildMonthGrid(year: number, month: number): CalendarDay[] {
  const firstDay = new Date(year, month, 1)
  // Monday-first index (0 = Mon ... 6 = Sun)
  const startOffset = (firstDay.getDay() + 6) % 7
  const gridStart = new Date(year, month, 1 - startOffset)
  const todayYmd = toYmd(new Date())

  const cells: CalendarDay[] = []
  for (let i = 0; i < 42; i++) {
    const d = new Date(gridStart)
    d.setDate(gridStart.getDate() + i)
    const ymd = toYmd(d)
    cells.push({
      ymd,
      day: d.getDate(),
      inCurrentMonth: d.getMonth() === month,
      isToday: ymd === todayYmd,
    })
  }
  return cells
}

const leftCalendar = computed(() => ({
  year: viewYear.value,
  month: viewMonth.value,
  title: t('dashboard.monthYearTitle', { month: viewMonth.value + 1, year: viewYear.value }),
  days: buildMonthGrid(viewYear.value, viewMonth.value),
}))

const rightCalendar = computed(() => {
  const d = new Date(viewYear.value, viewMonth.value + 1, 1)
  return {
    year: d.getFullYear(),
    month: d.getMonth(),
    title: t('dashboard.monthYearTitle', { month: d.getMonth() + 1, year: d.getFullYear() }),
    days: buildMonthGrid(d.getFullYear(), d.getMonth()),
  }
})

const visibleCalendars = computed(() =>
  isMobile.value ? [leftCalendar.value] : [leftCalendar.value, rightCalendar.value],
)

function prevMonth() {
  const d = new Date(viewYear.value, viewMonth.value - 1, 1)
  viewYear.value = d.getFullYear()
  viewMonth.value = d.getMonth()
}

function nextMonth() {
  const d = new Date(viewYear.value, viewMonth.value + 1, 1)
  viewYear.value = d.getFullYear()
  viewMonth.value = d.getMonth()
}

function handleDayClick(ymd: string) {
  draftPreset.value = undefined
  if (!pickingEnd.value) {
    draftStart.value = ymd
    draftEnd.value = ymd
    pickingEnd.value = true
  } else {
    if (ymd < draftStart.value) {
      draftEnd.value = draftStart.value
      draftStart.value = ymd
    } else {
      draftEnd.value = ymd
    }
    pickingEnd.value = false
    hoverDate.value = null
  }
}

const effectiveRange = computed(() => {
  if (pickingEnd.value && hoverDate.value) {
    return hoverDate.value < draftStart.value
      ? { start: hoverDate.value, end: draftStart.value }
      : { start: draftStart.value, end: hoverDate.value }
  }
  return { start: draftStart.value, end: draftEnd.value }
})

function isRangeStart(ymd: string): boolean {
  return ymd === effectiveRange.value.start
}

function isRangeEnd(ymd: string): boolean {
  return ymd === effectiveRange.value.end
}

function isInRange(ymd: string): boolean {
  return ymd > effectiveRange.value.start && ymd < effectiveRange.value.end
}

const dayCount = computed(() => {
  const s = parseDate(draftStart.value)
  const e = parseDate(draftEnd.value)
  if (!s || !e) return 1
  return Math.round((e.getTime() - s.getTime()) / 86400000) + 1
})

function handleApply() {
  emit('apply', {
    startDate: draftStart.value,
    endDate: draftEnd.value,
    presetKey: draftPreset.value,
  })
  emit('update:open', false)
}

function handleCancel() {
  emit('update:open', false)
}

const weekdays = computed(() => [0, 1, 2, 3, 4, 5, 6].map((i) => t(`dashboard.weekdays.${i}`)))
</script>

<template>
  <component
    :is="isMobile ? 'a-drawer' : 'a-modal'"
    :open="open"
    v-bind="
      isMobile
        ? {
            placement: 'bottom',
            height: 'auto',
            closable: false,
            bodyStyle: { padding: 0, display: 'flex', flexDirection: 'column', maxHeight: '90vh' },
            contentWrapperStyle: { borderTopLeftRadius: '20px', borderTopRightRadius: '20px', overflow: 'hidden' },
          }
        : {
            footer: null,
            centered: true,
            width: 760,
          }
    "
    @cancel="handleCancel"
    @close="handleCancel"
    class="!rounded-2xl"
  >
    <template v-if="!isMobile" #title>
      <div class="flex items-center gap-2 text-slate-800">
        <CalendarOutlined class="text-sky-500" />
        <span>{{ t('dashboard.dateModalTitle') }}</span>
      </div>
    </template>

    <div v-if="isMobile" class="bg-white pt-2 pb-1 flex justify-center shrink-0">
      <div class="w-10 h-1 rounded-full bg-slate-300" />
    </div>

    <div v-if="isMobile" class="px-4 py-3 bg-white border-b border-slate-200/80 flex items-center justify-between shrink-0">
      <div class="flex items-center gap-2 text-slate-800 font-bold text-sm">
        <CalendarOutlined class="text-sky-500" />
        <span>{{ t('dashboard.dateModalTitle') }}</span>
      </div>
      <button
        type="button"
        @click="handleCancel"
        class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-xs cursor-pointer"
        aria-label="Đóng"
      >
        ✕
      </button>
    </div>

    <div class="flex flex-col md:flex-row gap-4" :class="isMobile ? 'p-3.5 overflow-y-auto bg-slate-50 flex-1' : 'pt-2'">
      <!-- Quick Presets -->
      <div class="md:w-40 shrink-0 flex flex-row md:flex-col flex-wrap gap-1.5 md:border-r md:border-slate-100 md:pr-3">
        <button
          v-for="p in presets"
          :key="p.key"
          type="button"
          @click="selectPreset(p)"
          class="text-left px-3 py-1.5 rounded-lg text-xs font-medium transition-colors cursor-pointer"
          :class="
            draftPreset === p.key
              ? 'bg-sky-50 text-sky-600 font-semibold border border-sky-200'
              : 'text-slate-600 hover:bg-slate-100 border border-transparent'
          "
        >
          {{ p.label }}
        </button>
      </div>

      <!-- Calendars Area -->
      <div class="flex-1 flex flex-col gap-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="(cal, calIdx) in visibleCalendars" :key="`${cal.year}-${cal.month}`" class="select-none">
            <!-- Month Header -->
            <div class="flex items-center justify-between mb-2 px-1">
              <button
                v-if="calIdx === 0"
                type="button"
                @click="prevMonth"
                class="w-7 h-7 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-600 cursor-pointer"
              >
                <LeftOutlined class="text-xs" />
              </button>
              <span v-else class="w-7" />

              <span class="text-xs sm:text-sm font-bold text-slate-800">{{ cal.title }}</span>

              <button
                v-if="calIdx === visibleCalendars.length - 1"
                type="button"
                @click="nextMonth"
                class="w-7 h-7 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-600 cursor-pointer"
              >
                <RightOutlined class="text-xs" />
              </button>
              <span v-else class="w-7" />
            </div>

            <!-- Weekday Headers -->
            <div class="grid grid-cols-7 text-center text-[11px] font-semibold text-slate-400 mb-1">
              <span v-for="wd in weekdays" :key="wd" class="py-1">{{ wd }}</span>
            </div>

            <!-- Days Grid -->
            <div class="grid grid-cols-7 gap-y-1 text-center text-xs">
              <button
                v-for="cell in cal.days"
                :key="`${cal.month}-${cell.ymd}`"
                type="button"
                @click="handleDayClick(cell.ymd)"
                @mouseenter="pickingEnd ? (hoverDate = cell.ymd) : null"
                class="h-8 flex items-center justify-center transition-colors cursor-pointer relative"
                :class="[
                  !cell.inCurrentMonth ? 'text-slate-300' : 'text-slate-700',
                  isRangeStart(cell.ymd) || isRangeEnd(cell.ymd)
                    ? '!bg-sky-500 !text-white font-bold rounded-lg z-10'
                    : isInRange(cell.ymd)
                      ? 'bg-sky-50 !text-sky-700'
                      : 'hover:bg-slate-100 rounded-lg',
                  cell.isToday && !isRangeStart(cell.ymd) && !isRangeEnd(cell.ymd)
                    ? 'ring-1 ring-sky-400 font-semibold rounded-lg'
                    : '',
                ]"
              >
                {{ cell.day }}
              </button>
            </div>
          </div>
        </div>

        <!-- Selected Range Summary & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100">
          <div class="text-xs text-slate-600 flex flex-wrap items-center gap-1.5">
            <span>{{ t('dashboard.selectedRangeLabel') }}</span>
            <span class="font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-md">
              {{ formatDisplayDate(draftStart) }}
            </span>
            <template v-if="draftStart !== draftEnd">
              <span>→</span>
              <span class="font-semibold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-md">
                {{ formatDisplayDate(draftEnd) }}
              </span>
            </template>
            <span class="text-sky-600 font-medium">{{ t('dashboard.daysCount', { count: dayCount }) }}</span>
          </div>

          <div class="grid grid-cols-2 sm:flex sm:items-center sm:justify-end gap-2" :class="isMobile ? 'pb-safe' : ''">
            <a-button class="h-10 sm:h-8 !rounded-xl sm:!rounded-lg" @click="handleCancel">{{ t('dashboard.cancelBtn') }}</a-button>
            <a-button type="primary" class="h-10 sm:h-8 !rounded-xl sm:!rounded-lg !bg-sky-500 hover:!bg-sky-600" @click="handleApply">
              {{ t('dashboard.applyBtn') }}
            </a-button>
          </div>
        </div>
      </div>
    </div>
  </component>
</template>
