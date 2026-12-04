<script setup lang="ts">
import { ref, reactive, onMounted, computed } from 'vue'
import { storeToRefs } from 'pinia'
import {
  SearchOutlined,
  EditOutlined,
  DeleteOutlined,
  PlusOutlined,
  UserOutlined,
  PhoneOutlined,
  MailOutlined,
  GiftOutlined,
} from '@ant-design/icons-vue'
import type { Customer, CustomerFilterParams, CustomerGroup } from '../types'
import { useCustomerStore } from '../stores/customerStore'
import CustomerFormModal from '../components/CustomerFormModal.vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from '@/i18n'
import { formatPrice, formatNumber } from '@/utils/format'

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

async function handleToggleStatus(record: Customer) {
  try {
    await customerStore.toggleStatus(record)
    toast.success(t('customer.toggleStatusSuccess', { name: record.name }))
  } catch (err: any) {
    toast.error(err.message || t('customer.toggleStatusError'))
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
  <div class="space-y-4">
    <!-- Page Header Bar -->
    <div class="flex items-center justify-end gap-3">
      <button
        type="button"
        @click="openCreateModal"
        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 h-9 rounded-xl bg-sky-600 hover:bg-sky-700 active:bg-sky-800 !text-white text-xs sm:text-sm font-semibold shadow-xs transition-all active:scale-[0.98] cursor-pointer select-none shrink-0"
      >
        <PlusOutlined class="text-xs text-white" />
        <span class="text-white leading-none">{{ t('customer.addButton') }}</span>
      </button>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-3 sm:p-3.5 shadow-2xs flex flex-wrap items-center gap-2 sm:gap-3">
      <div class="w-full sm:flex-1 sm:min-w-[200px] sm:max-w-xs md:max-w-sm">
        <a-input
          v-model:value="filters.search"
          :placeholder="t('customer.searchPlaceholder')"
          allow-clear
          size="middle"
          class="!rounded-lg !text-sm !bg-slate-50/70 hover:!bg-white focus:!bg-white transition-colors"
          @input="handleSearchInput"
          @change="handleSearchInput"
        >
          <template #prefix><SearchOutlined class="text-slate-400 text-sm" /></template>
        </a-input>
      </div>

      <a-select
        v-model:value="filters.customer_group"
        :placeholder="t('customer.filterGroup')"
        class="w-full sm:w-44 !rounded-lg !text-sm"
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
        class="w-full sm:w-44 !rounded-lg !text-sm"
        allow-clear
        size="middle"
        @change="handleFilterChange"
      >
        <a-select-option value="">{{ t('customer.allStatuses') }}</a-select-option>
        <a-select-option value="true">{{ t('customer.statusActive') }}</a-select-option>
        <a-select-option value="false">{{ t('customer.statusInactive') }}</a-select-option>
      </a-select>
    </div>

    <!-- Loading / Empty -->
    <div v-if="isLoading && customers.length === 0" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <div v-else-if="customers.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty />
    </div>

    <!-- Data Table + Mobile Cards -->
    <div v-else class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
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
                  <span v-if="!customer.phone && !customer.email" class="text-slate-400">—</span>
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
                    <span>{{ formatNumber(customer.points) }} đ</span>
                  </div>
                  <div v-if="customer.debt > 0" class="text-rose-600 font-medium">
                    {{ t('customer.debtShort') }}: {{ formatPrice(customer.debt) }}
                  </div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-right whitespace-nowrap">
                <div class="text-xs space-y-0.5 tabular-nums">
                  <div class="font-bold text-slate-800">{{ formatPrice(customer.total_spent) }}</div>
                  <div class="text-slate-400">{{ formatNumber(customer.total_orders) }} {{ t('customer.ordersUnit') }}</div>
                </div>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-switch
                  :checked="customer.is_active"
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

      <!-- Mobile Card View -->
      <div class="md:hidden divide-y divide-slate-100">
        <div
          v-for="customer in customers"
          :key="customer.id"
          class="p-4 space-y-3"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="cursor-pointer" @click="openViewModal(customer)">
              <div class="flex items-center gap-2">
                <span class="font-mono text-[11px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded">
                  {{ customer.code }}
                </span>
                <span
                  class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold border"
                  :class="getGroupBadge(customer.customer_group).classes"
                >
                  {{ getGroupBadge(customer.customer_group).label }}
                </span>
              </div>
              <p class="font-bold text-slate-800 text-sm mt-1">{{ customer.name }}</p>
            </div>
            <a-switch
              :checked="customer.is_active"
              size="small"
              @change="() => handleToggleStatus(customer)"
            />
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs text-slate-600">
            <div v-if="customer.phone" class="flex items-center gap-1.5">
              <PhoneOutlined class="text-slate-400" />
              <span>{{ customer.phone }}</span>
            </div>
            <div class="flex items-center gap-1.5 text-amber-600 font-semibold">
              <GiftOutlined />
              <span>{{ formatNumber(customer.points) }} {{ t('customer.pointsUnit') }}</span>
            </div>
            <div>
              {{ t('customer.colSpent') }}: <strong class="text-slate-800">{{ formatPrice(customer.total_spent) }}</strong>
            </div>
            <div v-if="customer.debt > 0" class="text-rose-600 font-medium">
              {{ t('customer.debtShort') }}: {{ formatPrice(customer.debt) }}
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-1 border-t border-slate-100">
            <button
              type="button"
              @click="openViewModal(customer)"
              class="px-2.5 py-1 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer"
            >
              <UserOutlined class="mr-1" />{{ t('customer.viewAction') }}
            </button>
            <button
              type="button"
              @click="openEditModal(customer)"
              class="px-2.5 py-1 rounded-lg text-xs font-semibold text-sky-600 hover:bg-sky-50 cursor-pointer"
            >
              <EditOutlined class="mr-1" />{{ t('customer.editAction') }}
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
                class="px-2.5 py-1 rounded-lg text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer"
              >
                <DeleteOutlined class="mr-1" />{{ t('customer.deleteAction') }}
              </button>
            </a-popconfirm>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between bg-slate-50/50">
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
    />
  </div>
</template>
