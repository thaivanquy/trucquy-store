<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import {
  SearchOutlined,
  UserAddOutlined,
  CheckOutlined,
  PhoneOutlined,
} from '@ant-design/icons-vue'
import { useI18n } from '@/i18n'
import { usePosStore } from '../stores/posStore'
import { useToast } from '@/composables/useToast'
import type { PosCustomer } from '../types'

const { t } = useI18n()
const posStore = usePosStore()
const toast = useToast()

const activeTabKey = ref<'search' | 'create'>('search')
const searchKeyword = ref<string>('')
let searchDebounce: ReturnType<typeof setTimeout> | null = null

// Form state for creating customer
const newName = ref<string>('')
const newPhone = ref<string>('')
const newAddress = ref<string>('')
const newEmail = ref<string>('')

const searchResults = computed(() => posStore.customersList)

watch(
  () => posStore.isCustomerModalOpen,
  (isOpen) => {
    if (isOpen) {
      activeTabKey.value = 'search'
      posStore.loadCustomers(searchKeyword.value)
    }
  },
)

watch(searchKeyword, (val) => {
  if (searchDebounce) clearTimeout(searchDebounce)
  searchDebounce = setTimeout(() => {
    if (posStore.isCustomerModalOpen) {
      posStore.loadCustomers(val)
    }
  }, 300)
})

function handleSelectCustomer(customer: PosCustomer) {
  posStore.setCustomer(customer)
  posStore.isCustomerModalOpen = false
  toast.success(t('pos.customerSelectedToast', { name: customer.name }))
}

async function handleCreateCustomer() {
  if (!newName.value.trim()) {
    toast.error(t('pos.customerNameRequired'))
    return
  }
  if (!newPhone.value.trim()) {
    toast.error(t('pos.customerPhoneRequired'))
    return
  }

  const result = await posStore.addCustomer({
    name: newName.value.trim(),
    phone: newPhone.value.trim(),
    address: newAddress.value.trim() || undefined,
    email: newEmail.value.trim() || undefined,
  })

  if (!result.success || !result.data) {
    toast.error(result.message)
    return
  }

  // Reset form
  newName.value = ''
  newPhone.value = ''
  newAddress.value = ''
  newEmail.value = ''
  activeTabKey.value = 'search'

  posStore.isCustomerModalOpen = false
  toast.success(t('pos.customerCreatedToast', { name: result.data.name }))
}
</script>

<template>
  <a-modal
    v-model:open="posStore.isCustomerModalOpen"
    :title="null"
    :footer="null"
    :width="540"
    centered
    destroyOnClose
  >
    <div class="py-2">
      <!-- Modal Header -->
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-base font-bold text-slate-800">{{ t('pos.customerModalTitle') }}</h3>
        </div>
      </div>

      <!-- Segmented Tabs -->
      <div class="flex rounded-xl bg-slate-100 p-1 border border-slate-200 my-3">
        <button
          type="button"
          @click="activeTabKey = 'search'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer"
          :class="
            activeTabKey === 'search'
              ? 'bg-white shadow-xs text-sky-600'
              : 'text-slate-600 hover:text-slate-800'
          "
        >
          <SearchOutlined class="text-xs" />
          <span>{{ t('pos.findCustomerTab') }}</span>
        </button>

        <button
          type="button"
          @click="activeTabKey = 'create'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer"
          :class="
            activeTabKey === 'create'
              ? 'bg-white shadow-xs text-sky-600'
              : 'text-slate-600 hover:text-slate-800'
          "
        >
          <UserAddOutlined class="text-xs" />
          <span>{{ t('pos.createCustomerTab') }}</span>
        </button>
      </div>

      <!-- TAB 1: Search Customer -->
      <div v-if="activeTabKey === 'search'" class="space-y-3">
        <div class="relative">
          <input
            v-model="searchKeyword"
            type="text"
            :placeholder="t('pos.searchCustomerPlaceholder')"
            class="w-full h-10 pl-9 pr-4 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
          <SearchOutlined class="absolute left-3 top-3 text-slate-400 text-sm" />
        </div>

        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl">
          <div v-if="posStore.isLoadingCustomers" class="py-8 text-center">
            <a-spin size="small" />
          </div>

          <template v-else>
            <div
              v-for="c in searchResults"
              :key="c.id"
              @click="handleSelectCustomer(c)"
              class="p-2.5 flex items-center justify-between hover:bg-sky-50/60 cursor-pointer transition-colors"
            >
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center font-bold text-xs shrink-0">
                  {{ c.name.charAt(0) }}
                </div>
                <div>
                  <div class="flex items-center gap-1.5">
                    <p class="text-xs font-bold text-slate-800">{{ c.name }}</p>
                    <span v-if="c.code" class="text-[10px] font-mono text-slate-400">{{ c.code }}</span>
                  </div>
                  <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                    <span v-if="c.phone" class="flex items-center gap-1">
                      <PhoneOutlined class="text-[10px]" />
                      {{ c.phone }}
                    </span>
                    <span v-if="c.phone">•</span>
                    <span class="text-sky-600 font-semibold">{{ t('pos.pointsCount', { count: c.points || 0 }) }}</span>
                  </div>
                </div>
              </div>

              <div>
                <span
                  v-if="posStore.currentOrder.customer?.id === c.id"
                  class="px-2 py-1 rounded-md text-[10px] font-bold bg-sky-500 text-white flex items-center gap-1"
                >
                  <CheckOutlined class="text-[9px]" /> {{ t('pos.selectedBadge') }}
                </span>
                <span
                  v-else
                  class="text-xs text-sky-600 font-semibold opacity-0 hover:opacity-100 group-hover:opacity-100"
                >
                  {{ t('pos.selectBtn') }}
                </span>
              </div>
            </div>

            <div v-if="searchResults.length === 0" class="py-8 text-center text-slate-400 text-xs">
              {{ t('pos.noCustomerFound') }}
            </div>
          </template>
        </div>
      </div>

      <!-- TAB 2: Create Customer -->
      <div v-else class="space-y-3 py-1">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            {{ t('pos.fullNameLabel') }} <span class="text-rose-500">*</span>:
          </label>
          <input
            v-model="newName"
            type="text"
            :placeholder="t('pos.fullNamePlaceholder')"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            {{ t('pos.phoneLabel') }} <span class="text-rose-500">*</span>:
          </label>
          <input
            v-model="newPhone"
            type="text"
            :placeholder="t('pos.phonePlaceholder')"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">{{ t('pos.addressLabel') }}</label>
          <input
            v-model="newAddress"
            type="text"
            :placeholder="t('pos.addressPlaceholder')"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">{{ t('pos.emailLabel') }}</label>
          <input
            v-model="newEmail"
            type="email"
            placeholder="example@gmail.com"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div class="pt-2 flex justify-end gap-2">
          <button
            type="button"
            @click="activeTabKey = 'search'"
            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-100 font-semibold text-xs transition-colors"
          >
            {{ t('pos.backBtn') }}
          </button>
          <button
            type="button"
            :disabled="posStore.isCreatingCustomer"
            @click="handleCreateCustomer"
            class="px-5 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 disabled:opacity-60 text-white font-bold text-xs shadow-md shadow-sky-500/30 transition-all cursor-pointer inline-flex items-center gap-1.5"
          >
            <a-spin v-if="posStore.isCreatingCustomer" size="small" />
            <span>{{ t('pos.saveAndSelectBtn') }}</span>
          </button>
        </div>
      </div>
    </div>
  </a-modal>
</template>
