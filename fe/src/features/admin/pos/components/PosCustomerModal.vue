<script setup lang="ts">
import { ref, computed } from 'vue'
import {
  SearchOutlined,
  UserAddOutlined,
  UserOutlined,
  CheckOutlined,
  PhoneOutlined,
  HomeOutlined,
} from '@ant-design/icons-vue'
import { usePosStore } from '../stores/posStore'
import { useToast } from '@/composables/useToast'
import type { PosCustomer } from '../types'

const posStore = usePosStore()
const toast = useToast()

const activeTabKey = ref<'search' | 'create'>('search')
const searchKeyword = ref<string>('')

// Form state for creating customer
const newName = ref<string>('')
const newPhone = ref<string>('')
const newAddress = ref<string>('')
const newEmail = ref<string>('')

const searchResults = computed(() => {
  const q = searchKeyword.value.trim().toLowerCase()
  if (!q) return posStore.customersList
  return posStore.customersList.filter(
    (c) => c.name.toLowerCase().includes(q) || c.phone.includes(q)
  )
})

function handleSelectCustomer(customer: PosCustomer) {
  posStore.setCustomer(customer)
  posStore.isCustomerModalOpen = false
  toast.success(`Đã chọn khách hàng: ${customer.name}`)
}

function handleCreateCustomer() {
  if (!newName.value.trim()) {
    toast.error('Vui lòng nhập họ tên khách hàng')
    return
  }
  if (!newPhone.value.trim()) {
    toast.error('Vui lòng nhập số điện thoại')
    return
  }

  const created = posStore.addCustomer({
    name: newName.value.trim(),
    phone: newPhone.value.trim(),
    address: newAddress.value.trim() || undefined,
    email: newEmail.value.trim() || undefined,
  })

  // Reset form
  newName.value = ''
  newPhone.value = ''
  newAddress.value = ''
  newEmail.value = ''
  activeTabKey.value = 'search'

  posStore.isCustomerModalOpen = false
  toast.success(`Đã tạo và chọn khách hàng: ${created.name}`)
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
          <h3 class="text-base font-bold text-slate-800">Quản lý khách hàng</h3>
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
          <span>Tìm khách hàng</span>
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
          <span>Thêm khách hàng mới</span>
        </button>
      </div>

      <!-- TAB 1: Search Customer -->
      <div v-if="activeTabKey === 'search'" class="space-y-3">
        <div class="relative">
          <input
            v-model="searchKeyword"
            type="text"
            placeholder="Tìm theo tên hoặc số điện thoại..."
            class="w-full h-10 pl-9 pr-4 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
          <SearchOutlined class="absolute left-3 top-3 text-slate-400 text-sm" />
        </div>

        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl">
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
                <p class="text-xs font-bold text-slate-800">{{ c.name }}</p>
                <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                  <span class="flex items-center gap-1">
                    <PhoneOutlined class="text-[10px]" />
                    {{ c.phone }}
                  </span>
                  <span>•</span>
                  <span class="text-sky-600 font-semibold">{{ c.points || 0 }} điểm</span>
                </div>
              </div>
            </div>

            <div>
              <span
                v-if="posStore.currentOrder.customer?.id === c.id"
                class="px-2 py-1 rounded-md text-[10px] font-bold bg-sky-500 text-white flex items-center gap-1"
              >
                <CheckOutlined class="text-[9px]" /> Đang chọn
              </span>
              <span
                v-else
                class="text-xs text-sky-600 font-semibold opacity-0 hover:opacity-100 group-hover:opacity-100"
              >
                Chọn
              </span>
            </div>
          </div>

          <div v-if="searchResults.length === 0" class="py-8 text-center text-slate-400 text-xs">
            Không tìm thấy khách hàng phù hợp. Bạn có thể bấm "Thêm khách hàng mới".
          </div>
        </div>
      </div>

      <!-- TAB 2: Create Customer -->
      <div v-else class="space-y-3 py-1">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Họ và tên khách hàng <span class="text-rose-500">*</span>:
          </label>
          <input
            v-model="newName"
            type="text"
            placeholder="Ví dụ: Nguyễn Văn A"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Số điện thoại <span class="text-rose-500">*</span>:
          </label>
          <input
            v-model="newPhone"
            type="text"
            placeholder="Ví dụ: 0912345678"
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Địa chỉ (tùy chọn):</label>
          <input
            v-model="newAddress"
            type="text"
            placeholder="Số nhà, đường, quận/huyện..."
            class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Email (tùy chọn):</label>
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
            Quay lại
          </button>
          <button
            type="button"
            @click="handleCreateCustomer"
            class="px-5 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs shadow-md shadow-sky-500/30 transition-all cursor-pointer"
          >
            Lưu & Chọn khách này
          </button>
        </div>
      </div>
    </div>
  </a-modal>
</template>
