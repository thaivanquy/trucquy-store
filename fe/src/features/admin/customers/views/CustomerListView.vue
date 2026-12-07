<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import { storeToRefs } from 'pinia'
import {
  SearchOutlined,
  EditOutlined,
  DeleteOutlined,
  PlusOutlined,
  PhoneOutlined,
  MailOutlined,
  GiftOutlined,
} from '@ant-design/icons-vue'
import type { Customer, CustomerFilterParams, CustomerGroup } from '../types'
import { useCustomerStore } from '../stores/customerStore'
import CustomerFormModal from '../components/CustomerFormModal.vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'

const toast = useToast()
const { t } = useI18n()

const customerStore = useCustomerStore()
const { customers, isLoading } = storeToRefs(customerStore)

const filters = reactive<CustomerFilterParams>({
  search: '',
  customer_group: '',
  is_active: '',
})

const pagination = reactive({
  current: 1,
  pageSize: 10,
  total: 0,
})

const isModalVisible = ref<boolean>(false)
const selectedCustomer = ref<Customer | null>(null)
const modalMode = ref<'create' | 'edit' | 'view'>('create')

let debounceTimer: ReturnType<typeof setTimeout> | null = null

const groupBadgeMap = computed<Record<CustomerGroup, { label: string; classes: string }>>(() => ({
  retail: {
    label: t('customer.groupRetail'),
    classes: 'bg-slate-100 text-slate-700 border-slate-200',
  },
  wholesale: {
    label: t('customer.groupWholesale'),
    classes: 'bg-indigo-50 text-indigo-700 border-indigo-200',
  },
  vip: {
    label: t('customer.groupVip'),
    classes: 'bg-amber-50 text-amber-700 border-amber-200',
  },
}))

function getGroupBadge(group: CustomerGroup) {
  return groupBadgeMap.value[group] || groupBadgeMap.value.retail
}

function getProvinceName(customer: Customer): string {
  return customer.province?.name || ''
}

async function loadData() {
  try {
    const res = await customerStore.fetchCustomers({
      search: filters.search ? filters.search.trim() : undefined,
      customer_group: filters.customer_group || undefined,
      is_active: filters.is_active !== '' && filters.is_active !== undefined ? filters.is_active : undefined,
      page: pagination.current,
      per_page: pagination.pageSize,
    })
    pagination.total = res.total
    pagination.current = res.current_page
    pagination.pageSize = res.per_page || pagination.pageSize
  } catch (err: any) {
    toast.error(err.message || t('customer.loadError'))
  }
}

function handleSearchInput() {
  if (debounceTimer) {
    clearTimeout(debounceTimer)
  }
  debounceTimer = setTimeout(() => {
    pagination.current = 1
    loadData()
  }, 350)
}

function handleFilterChange() {
  pagination.current = 1
  loadData()
}

function handlePageChange(page: number, pageSize: number) {
  pagination.current = page
  pagination.pageSize = pageSize
  loadData()
}

function openCreateModal() {
  selectedCustomer.value = null
  modalMode.value = 'create'
  isModalVisible.value = true
}

function openEditModal(record: Customer) {
  selectedCustomer.value = record
  modalMode.value = 'edit'
  isModalVisible.value = true
}

function openViewModal(record: Customer) {
  selectedCustomer.value = record
  modalMode.value = 'view'
  isModalVisible.value = true
}

const togglingId = ref<number | null>(null)

async function handleToggleStatus(record: Customer) {
  if (togglingId.value === record.id) return
  togglingId.value = record.id
  try {
    await customerStore.toggleStatus(record)
    toast.success(t('customer.toggleStatusSuccess', { name: record.name }))
  } catch (err: any) {
    toast.error(err.message || t('customer.toggleStatusError'))
  } finally {
    togglingId.value = null
  }
}

async function handleDelete(record: Customer) {
  try {
    await customerStore.deleteCustomer(record.id)
    toast.success(t('customer.deleteSuccess', { name: record.name }))
    loadData()
  } catch (err: any) {
    const apiErrors = err.response?.data?.errors
    const firstError = apiErrors ? Object.values(apiErrors).flat()[0] : null
    toast.error(String(firstError || err.response?.data?.message || err.message || t('customer.deleteError')))
  }
}

function handleModalSuccess() {
  loadData()
}

onMounted(() => {
  loadData()
})
</script>

<template>
  <div class="w-full space-y-3 sm:space-y-4">
    <!-- Unified Responsive Toolbar (Search + Filters + Add Button) -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-2.5 sm:p-3.5 shadow-2xs flex flex-col md:flex-row md:items-center md:justify-between gap-2 sm:gap-3">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-2.5 flex-1 min-w-0">
        <!-- Mobile Row 1: Search + Add Button inline -->
        <div class="flex items-center gap-2 flex-1 min-w-0 sm:max-w-xs md:max-w-sm">
          <a-input
            v-model:value="filters.search"
            :placeholder="t('customer.searchPlaceholder')"
            allow-clear
            size="middle"
            class="flex-1 min-w-0 !rounded-lg !text-sm !bg-slate-50/70 hover:!bg-white focus:!bg-white transition-colors"
            @input="handleSearchInput"
            @change="handleSearchInput"
          >
            <template #prefix><SearchOutlined class="text-slate-400 text-sm" /></template>
          </a-input>

          <button
            type="button"
            @click="openCreateModal"
            class="md:hidden inline-flex items-center justify-center gap-1 px-3 h-8 rounded-lg bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0"
          >
            <PlusOutlined class="text-xs text-white" />
            <span class="text-white leading-none">Thêm</span>
          </button>
        </div>

        <!-- Mobile Row 2 / Tablet+ Inline: 2 Selects side-by-side -->
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0">
          <a-select
            v-model:value="filters.customer_group"
            :placeholder="t('customer.filterGroup')"
            class="w-full sm:w-40 !rounded-lg !text-sm"
            allow-clear
            size="middle"
            @change="handleFilterChange"
          >
            <a-select-option value="">{{ t('customer.allGroups') }}</a-select-option>
            <a-select-option value="retail">{{ t('customer.groupRetail') }}</a-select-option>
            <a-select-option value="wholesale">{{ t('customer.groupWholesale') }}</a-select-option>
            <a-select-option value="vip">{{ t('customer.groupVip') }}</a-select-option>
          </a-select>

          <a-select
            v-model:value="filters.is_active"
            :placeholder="t('customer.filterStatus')"
            class="w-full sm:w-40 !rounded-lg !text-sm"
            allow-clear
            size="middle"
            @change="handleFilterChange"
          >
            <a-select-option value="">{{ t('customer.allStatuses') }}</a-select-option>
            <a-select-option value="true">{{ t('customer.statusActive') }}</a-select-option>
            <a-select-option value="false">{{ t('customer.statusInactive') }}</a-select-option>
          </a-select>
        </div>
      </div>

      <!-- Desktop / Tablet Add Button -->
      <button
        type="button"
        @click="openCreateModal"
        class="hidden md:inline-flex items-center justify-center gap-1.5 px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0"
      >
        <PlusOutlined class="text-xs text-white" />
        <span class="text-white leading-none">{{ t('customer.addButton') }}</span>
      </button>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="customers.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="md:bg-white md:rounded-xl md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">{{ t('customer.colSTT') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-28">{{ t('customer.colCode') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[200px]">{{ t('customer.colName') }}</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ t('customer.colContact') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ t('customer.colGroup') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ t('customer.colPointsDebt') }}</th>
              <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ t('customer.colSpent') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap min-w-[110px]">{{ t('customer.colStatus') }}</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap min-w-[90px]">{{ t('customer.colActions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(customer, index) in customers"
              :key="customer.id"
              class="hover:bg-slate-50/70 transition-colors"
            >
              <td class="px-4 py-3.5 text-slate-400 font-mono text-xs">
                {{ (pagination.current - 1) * pagination.pageSize + index + 1 }}
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ customer.code }}
                </span>
              </td>

              <td class="px-4 py-3.5">
                <div class="cursor-pointer group" @click="openViewModal(customer)">
                  <span class="font-semibold text-slate-800 group-hover:text-sky-600 transition-colors">
                    {{ customer.name }}
                  </span>
                  <div v-if="customer.address || getProvinceName(customer)" class="text-xs text-slate-400 mt-0.5 truncate max-w-[240px]">
                    {{ [customer.address, getProvinceName(customer)].filter(Boolean).join(', ') }}
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <div class="space-y-0.5 text-xs">
                  <div v-if="customer.phone" class="flex items-center gap-1.5 text-slate-700 font-medium">
                    <PhoneOutlined class="text-slate-400 text-[11px]" />
                    <a :href="`tel:${customer.phone}`" class="hover:text-sky-600 hover:underline">{{ customer.phone }}</a>
                  </div>
                  <div v-if="customer.email" class="flex items-center gap-1.5 text-slate-500">
                    <MailOutlined class="text-slate-400 text-[11px]" />
                    <a :href="`mailto:${customer.email}`" class="hover:text-sky-600 hover:underline truncate max-w-[170px] inline-block">{{ customer.email }}</a>
                  </div>
                  <span v-if="!customer.phone && !customer.email" class="text-slate-400"></span>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border"
                  :class="getGroupBadge(customer.customer_group).classes"
                >
                  {{ getGroupBadge(customer.customer_group).label }}
                </span>
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap">
                <div class="text-xs space-y-0.5 tabular-nums">
                  <div class="font-semibold text-amber-600 inline-flex items-center justify-end gap-1">
                    <GiftOutlined class="text-[11px]" />
                    <span>{{ customer.points_formatted ?? '' }} đ</span>
                  </div>
                  <button
                    v-if="customer.debt > 0"
                    type="button"
                    @click="openEditModal(customer)"
                    class="block ml-auto text-rose-600 hover:underline font-medium cursor-pointer"
                  >
                    {{ t('customer.debtShort') }}: {{ customer.debt_formatted ?? '' }}
                  </button>
                </div>
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap">
                <div class="text-xs space-y-0.5 tabular-nums">
                  <div class="font-bold text-slate-800">{{ customer.total_spent_formatted ?? '' }}</div>
                  <div class="text-slate-400">{{ customer.total_orders_formatted ?? '' }} {{ t('customer.ordersUnit') }}</div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-switch
                  :checked="customer.is_active"
                  :loading="togglingId === customer.id"
                  size="small"
                  @change="() => handleToggleStatus(customer)"
                />
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <div class="flex items-center justify-center gap-1">
                  <a-tooltip :title="t('customer.editAction')">
                    <button
                      type="button"
                      @click="openEditModal(customer)"
                      class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                    >
                      <EditOutlined />
                    </button>
                  </a-tooltip>

                  <a-popconfirm
                    :title="t('customer.deleteConfirmTitle')"
                    :ok-text="t('customer.deleteConfirmOk')"
                    :cancel-text="t('customer.deleteConfirmCancel')"
                    ok-type="danger"
                    @confirm="() => handleDelete(customer)"
                  >
                    <a-tooltip :title="t('customer.deleteAction')">
                      <button
                        type="button"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                      >
                        <DeleteOutlined />
                      </button>
                    </a-tooltip>
                  </a-popconfirm>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Compact Card List -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="customer in customers"
          :key="customer.id"
          class="bg-white rounded-xl border border-slate-200/90 shadow-2xs p-3.5 hover:border-sky-300/80 transition-colors space-y-1.5"
        >
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 min-w-0 cursor-pointer flex-1" @click="openViewModal(customer)">
              <span class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded shrink-0">
                {{ customer.code }}
              </span>
              <span class="font-bold text-slate-800 text-xs truncate">{{ customer.name }}</span>
              <span
                class="inline-flex items-center px-1.5 py-0 rounded text-[10px] font-semibold border shrink-0"
                :class="getGroupBadge(customer.customer_group).classes"
              >
                {{ getGroupBadge(customer.customer_group).label }}
              </span>
            </div>

            <div class="flex items-center gap-1 shrink-0">
              <a-switch
                :checked="customer.is_active"
                :loading="togglingId === customer.id"
                size="small"
                @change="() => handleToggleStatus(customer)"
              />
              <button
                type="button"
                @click="openEditModal(customer)"
                class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 hover:text-sky-600 hover:bg-sky-50 cursor-pointer"
                :aria-label="t('customer.editAction')"
              >
                <EditOutlined class="text-xs" />
              </button>
              <a-popconfirm
                :title="t('customer.deleteConfirmTitle')"
                :ok-text="t('customer.deleteConfirmOk')"
                :cancel-text="t('customer.deleteConfirmCancel')"
                ok-type="danger"
                @confirm="() => handleDelete(customer)"
              >
                <button
                  type="button"
                  class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                  :aria-label="t('customer.deleteAction')"
                >
                  <DeleteOutlined class="text-xs" />
                </button>
              </a-popconfirm>
            </div>
          </div>

          <div
            class="flex items-center justify-between gap-2 text-[11px] text-slate-500 cursor-pointer"
            @click="openViewModal(customer)"
          >
            <div class="flex items-center gap-2 min-w-0 truncate">
              <span v-if="customer.phone" class="inline-flex items-center gap-1 text-slate-600 shrink-0">
                <PhoneOutlined class="text-[10px] text-slate-400" />
                {{ customer.phone }}
              </span>
              <span class="inline-flex items-center gap-1 text-amber-600 font-semibold shrink-0">
                <GiftOutlined class="text-[10px]" />
                {{ customer.points_formatted ?? '' }}
              </span>
            </div>
            <div class="flex items-center gap-2 shrink-0 tabular-nums">
              <span v-if="customer.debt > 0" class="text-rose-600 font-medium">
                {{ t('customer.debtShort') }}: {{ customer.debt_formatted ?? '' }}
              </span>
              <strong class="text-slate-800">{{ customer.total_spent_formatted ?? '' }}</strong>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-2.5 md:mt-0 bg-white rounded-xl border border-slate-200/90 md:border-0 md:border-t md:border-slate-100 md:rounded-none px-3 sm:px-4 py-2.5 sm:py-3 flex flex-wrap items-center justify-between gap-2 md:bg-slate-50/50">
        <span class="text-xs text-slate-500">
          {{ t('customer.totalCount', { count: pagination.total }) }}
        </span>
        <a-pagination
          v-model:current="pagination.current"
          v-model:pageSize="pagination.pageSize"
          :total="pagination.total"
          :show-size-changer="true"
          :page-size-options="['10', '20', '50']"
          size="small"
          @change="handlePageChange"
        />
      </div>
    </div>

    <!-- Form Drawer -->
    <CustomerFormModal
      v-model:visible="isModalVisible"
      :customer="selectedCustomer"
      :mode="modalMode"
      @success="handleModalSuccess"
      @debt-updated="loadData"
    />
  </div>
</template>
