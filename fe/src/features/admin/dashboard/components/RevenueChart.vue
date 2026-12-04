<script setup lang="ts">
import { computed, ref } from 'vue'
import { DollarCircleOutlined, ShoppingCartOutlined } from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { formatNumber, formatPrice } from '@/utils/format'
import type { RevenueChartPoint } from '../types'

const { t } = useI18n()

const props = defineProps<{
  data: RevenueChartPoint[]
  loading?: boolean
}>()

const metric = ref<'revenue' | 'orders'>('revenue')
const hoveredIndex = ref<number | null>(null)

const hasData = computed(() =>
  props.data.some((d) => (metric.value === 'revenue' ? d.revenue > 0 : d.orders_count > 0)),
)

const maxValue = computed(() => {
  const values = props.data.map((d) => (metric.value === 'revenue' ? d.revenue : d.orders_count))
  const max = Math.max(...values, 0)
  return max > 0 ? max : 1
})

const totalMetricValue = computed(() =>
  props.data.reduce((sum, d) => sum + (metric.value === 'revenue' ? d.revenue : d.orders_count), 0),
)

const yTicks = computed(() => {
  const max = maxValue.value
  return [1, 0.75, 0.5, 0.25, 0].map((ratio) => {
    const val = Math.round(max * ratio)
    return {
      ratio,
      label: metric.value === 'revenue' ? formatCompactCurrency(val) : formatNumber(val),
    }
  })
})

function formatCompactCurrency(val: number): string {
  if (val >= 1_000_000_000) return `${(val / 1_000_000_000).toFixed(1)}B`
  if (val >= 1_000_000) return `${(val / 1_000_000).toFixed(1)}M`
  if (val >= 1_000) return `${Math.round(val / 1_000)}k`
  return `${val}`
}

function getBarHeightPercent(point: RevenueChartPoint): number {
  const val = metric.value === 'revenue' ? point.revenue : point.orders_count
  if (val <= 0) return 0
  return Math.max(4, Math.round((val / maxValue.value) * 100))
}

const hoveredPoint = computed(() =>
  hoveredIndex.value !== null ? props.data[hoveredIndex.value] ?? null : null,
)
</script>

<template>
  <div class="w-full">
    <div class="flex items-center justify-between gap-2 mb-3 sm:mb-4">
      <div class="min-w-0">
        <div class="text-[11px] sm:text-xs text-slate-400 truncate">
          {{ metric === 'revenue' ? t('dashboard.chartTotalRevenueTitle') : t('dashboard.chartTotalOrdersTitle') }}
        </div>
        <div class="text-base sm:text-xl font-bold text-slate-800 whitespace-nowrap">
          {{
            metric === 'revenue'
              ? formatPrice(totalMetricValue)
              : t('dashboard.chartOrdersCount', { count: formatNumber(totalMetricValue) })
          }}
        </div>
      </div>

      <div class="inline-flex items-center p-0.5 sm:p-1 rounded-xl bg-slate-100 border border-slate-200/80 gap-0.5 sm:gap-1 shrink-0">
        <button
          type="button"
          @click="metric = 'revenue'"
          class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-semibold transition-all duration-200 cursor-pointer select-none whitespace-nowrap"
          :class="
            metric === 'revenue'
              ? 'bg-gradient-to-r from-sky-500 to-sky-600 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
          "
        >
          <DollarCircleOutlined class="text-[11px] sm:text-xs" />
          <span>{{ t('dashboard.chartRevenueTab') }}</span>
        </button>
        <button
          type="button"
          @click="metric = 'orders'"
          class="inline-flex items-center gap-1 sm:gap-1.5 px-2 sm:px-3 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-semibold transition-all duration-200 cursor-pointer select-none whitespace-nowrap"
          :class="
            metric === 'orders'
              ? 'bg-gradient-to-r from-cyan-500 to-sky-500 text-white shadow-xs'
              : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'
          "
        >
          <ShoppingCartOutlined class="text-[11px] sm:text-xs" />
          <span>{{ t('dashboard.chartOrdersTab') }}</span>
        </button>
      </div>
    </div>

    <div v-if="loading" class="h-56 flex items-center justify-center">
      <a-spin />
    </div>

    <div
      v-else-if="!data.length || !hasData"
      class="h-56 flex flex-col items-center justify-center rounded-xl bg-slate-50/80 border border-dashed border-slate-200 text-slate-400 text-xs"
    >
      <span>{{ t('dashboard.chartEmpty') }}</span>
    </div>

    <div v-else class="relative">
      <!-- Hover Tooltip -->
      <div
        v-if="hoveredPoint"
        class="mb-2 px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs inline-flex items-center gap-3 shadow-sm"
      >
        <span class="font-semibold text-sky-300">{{ hoveredPoint.label }}</span>
        <span>{{ t('dashboard.chartTooltipRevenue') }} <strong>{{ formatPrice(hoveredPoint.revenue) }}</strong></span>
        <span>{{ t('dashboard.chartTooltipOrders') }} <strong>{{ formatNumber(hoveredPoint.orders_count) }}</strong></span>
      </div>
      <div v-else class="mb-2 h-[30px] flex items-center text-[11px] text-slate-400">
        {{ t('dashboard.chartHoverHint') }}
      </div>

      <div class="flex gap-2">
        <!-- Y-Axis Labels (fixed on left) -->
        <div class="flex flex-col justify-between h-48 text-[10px] text-slate-400 text-right pr-1 select-none shrink-0 w-10 pb-0">
          <span v-for="tick in yTicks" :key="tick.ratio">{{ tick.label }}</span>
        </div>

        <!-- Scrollable Plot + X-Axis -->
        <div class="flex-1 overflow-x-auto pb-2">
          <div class="min-w-full w-max">
            <!-- Chart Plot Area -->
            <div class="relative h-48 border-l border-b border-slate-200 flex items-end gap-1.5 px-2">
              <!-- Horizontal Grid Lines -->
              <div
                v-for="tick in yTicks.slice(0, 4)"
                :key="`grid-${tick.ratio}`"
                class="absolute left-0 right-0 border-t border-dashed border-slate-100 pointer-events-none"
                :style="{ top: `${(1 - tick.ratio) * 100}%` }"
              />

              <!-- Bars -->
              <div
                v-for="(point, idx) in data"
                :key="`${point.date}-${point.label}`"
                class="relative flex-1 min-w-[36px] h-full flex items-end justify-center group cursor-pointer"
                @mouseenter="hoveredIndex = idx"
                @mouseleave="hoveredIndex = null"
              >
                <div
                  class="w-full max-w-[26px] rounded-t-md transition-all duration-200"
                  :class="[
                    hoveredIndex === idx
                      ? 'bg-sky-600 shadow-sm'
                      : metric === 'revenue'
                        ? 'bg-sky-400/85 group-hover:bg-sky-500'
                        : 'bg-cyan-500/85 group-hover:bg-cyan-600',
                  ]"
                  :style="{ height: `${getBarHeightPercent(point)}%` }"
                />
              </div>
            </div>

            <!-- X-Axis Labels (every tick) -->
            <div class="flex gap-1.5 px-2 mt-1.5">
              <div
                v-for="point in data"
                :key="`lbl-${point.date}-${point.label}`"
                class="flex-1 min-w-[36px] text-center text-[10px] text-slate-500 whitespace-nowrap select-none"
              >
                {{ point.label }}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
