<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import {
  SearchOutlined,
  PlusOutlined,
  EditOutlined,
  DeleteOutlined,
  UserOutlined,
} from '@ant-design/icons-vue'
import { staffService } from '../services/staffService'
import type { StaffMember, StaffPayload } from '../types'
import StaffFormModal from '../components/StaffFormModal.vue'
import { useToast } from '@/composables/useToast'

const toast = useToast()

const staffList = ref<StaffMember[]>([])
const isLoading = ref(false)
const isSubmitting = ref(false)
const togglingId = ref<number | null>(null)
const isModalOpen = ref(false)
const editingStaff = ref<StaffMember | null>(null)

const filters = reactive({
  search: '',
  is_active: '' as string,
})

const pagination = reactive({
  current: 1,
  pageSize: 10,
  total: 0,
})

let searchTimeout: number | null = null

async function fetchStaff() {
  isLoading.value = true
  try {
    const res = await staffService.getAll({
      search: filters.search.trim() || undefined,
      is_active: filters.is_active !== '' ? filters.is_active : undefined,
      page: pagination.current,
      per_page: pagination.pageSize,
    })
    staffList.value = res.data
    pagination.total = res.total
    pagination.current = res.current_page
  } catch {
    toast.error('Không thể tải danh sách nhân viên')
  } finally {
    isLoading.value = false
  }
}

function handleSearchInput() {
  if (searchTimeout) window.clearTimeout(searchTimeout)
  searchTimeout = window.setTimeout(() => {
    pagination.current = 1
    fetchStaff()
  }, 300)
}

function handleFilterChange() {
  pagination.current = 1
  fetchStaff()
}

function handlePageChange(page: number) {
  pagination.current = page
  fetchStaff()
}

function openCreateModal() {
  editingStaff.value = null
  isModalOpen.value = true
}

function openEditModal(staff: StaffMember) {
  editingStaff.value = staff
  isModalOpen.value = true
}

async function handleSubmit(payload: StaffPayload) {
  isSubmitting.value = true
  try {
    if (editingStaff.value) {
      await staffService.update(editingStaff.value.id, payload)
      toast.success('Cập nhật tài khoản nhân viên thành công')
    } else {
      await staffService.create(payload)
      toast.success('Tạo tài khoản nhân viên thành công')
    }
    isModalOpen.value = false
    await fetchStaff()
  } catch (err: unknown) {
    const error = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
    const firstError = error.response?.data?.errors
      ? Object.values(error.response.data.errors)[0]?.[0]
      : undefined
    toast.error(firstError || error.response?.data?.message || 'Thao tác thất bại')
  } finally {
    isSubmitting.value = false
  }
}

async function handleToggleStatus(staff: StaffMember) {
  togglingId.value = staff.id
  try {
    const updated = await staffService.toggleStatus(staff.id)
    staff.is_active = updated.is_active
    toast.success(updated.is_active ? 'Đã mở khóa tài khoản nhân viên' : 'Đã khóa tài khoản nhân viên')
  } catch {
    toast.error('Không thể cập nhật trạng thái nhân viên')
  } finally {
    togglingId.value = null
  }
}

async function handleDelete(staff: StaffMember) {
  try {
    await staffService.remove(staff.id)
    toast.success('Đã xóa tài khoản nhân viên')
    if (staffList.value.length === 1 && pagination.current > 1) {
      pagination.current -= 1
    }
    await fetchStaff()
  } catch {
    toast.error('Không thể xóa tài khoản nhân viên')
  }
}

function formatDate(iso?: string): string {
  if (!iso) return ''
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return ''
  return date.toLocaleDateString('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  })
}

onMounted(() => {
  fetchStaff()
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
        <span class="text-white leading-none">Tạo tài khoản nhân viên</span>
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200/90 p-3 sm:p-3.5 shadow-2xs flex flex-wrap items-center gap-2 sm:gap-3">
      <div class="w-full sm:flex-1 sm:min-w-[200px] sm:max-w-xs md:max-w-sm">
        <a-input
          v-model:value="filters.search"
          placeholder="Tìm theo tên, tài khoản hoặc email..."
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
        v-model:value="filters.is_active"
        placeholder="Trạng thái"
        class="w-full sm:w-44 !rounded-lg !text-sm"
        allow-clear
        size="middle"
        @change="handleFilterChange"
      >
        <a-select-option value="">Tất cả trạng thái</a-select-option>
        <a-select-option value="1">Đang hoạt động</a-select-option>
        <a-select-option value="0">Đã khóa</a-select-option>
      </a-select>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="py-16 text-center bg-white rounded-xl border border-slate-200/90 shadow-2xs">
      <a-spin size="large" />
    </div>

    <!-- Empty -->
    <div v-else-if="staffList.length === 0" class="py-14 text-center bg-white rounded-xl border border-slate-200/90 p-6 shadow-2xs">
      <a-empty />
    </div>

    <!-- Table & Mobile Cards -->
    <div v-else class="md:bg-white md:rounded-xl md:border md:border-slate-200/90 md:shadow-2xs md:overflow-hidden">
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80">
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[160px]">Nhân viên</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-40">Tài khoản</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider min-w-[180px]">Email</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-36">Quyền hạn</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-28">Trạng thái</th>
              <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider w-32">Ngày tạo</th>
              <th class="px-4 py-3 text-center text-xs font-semibold text-slate-500 uppercase tracking-wider whitespace-nowrap w-28">Thao tác</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="staff in staffList" :key="staff.id" class="hover:bg-slate-50/70 transition-colors">
              <td class="px-4 py-3.5">
                <div class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded bg-slate-100 flex items-center justify-center text-slate-500 shrink-0">
                    <UserOutlined class="text-xs" />
                  </div>
                  <span class="font-semibold text-slate-800">{{ staff.name }}</span>
                </div>
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <span v-if="staff.username" class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-2 py-0.5 rounded">
                  {{ staff.username }}
                </span>
              </td>

              <td class="px-4 py-3.5 text-slate-600 text-xs">
                {{ staff.email || '' }}
              </td>

              <td class="px-4 py-3.5 whitespace-nowrap">
                <a-tag color="blue" class="!mr-0">Bán hàng POS</a-tag>
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <a-switch
                  :checked="staff.is_active"
                  :loading="togglingId === staff.id"
                  size="small"
                  @change="() => handleToggleStatus(staff)"
                  class="bg-slate-300"
                />
              </td>

              <td class="px-4 py-3.5 text-slate-500 text-xs whitespace-nowrap">
                {{ formatDate(staff.created_at) }}
              </td>

              <td class="px-4 py-3.5 text-center whitespace-nowrap">
                <div class="flex items-center justify-center gap-1">
                  <button
                    type="button"
                    @click="openEditModal(staff)"
                    class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition-colors cursor-pointer"
                    title="Chỉnh sửa"
                  >
                    <EditOutlined class="text-sm" />
                  </button>
                  <a-popconfirm
                    title="Bạn có chắc muốn xóa tài khoản nhân viên này?"
                    ok-text="Xóa"
                    cancel-text="Hủy"
                    @confirm="handleDelete(staff)"
                  >
                    <button
                      type="button"
                      class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                      title="Xóa"
                    >
                      <DeleteOutlined class="text-sm" />
                    </button>
                  </a-popconfirm>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Card View -->
      <div class="md:hidden space-y-2.5">
        <div
          v-for="staff in staffList"
          :key="staff.id"
          class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs space-y-2.5"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-semibold text-slate-800 text-sm truncate">{{ staff.name }}</p>
              <div class="flex flex-wrap items-center gap-1.5 mt-1">
                <span v-if="staff.username" class="font-mono text-[11px] font-bold text-sky-700 bg-sky-50 border border-sky-200/80 px-1.5 py-0.5 rounded">
                  {{ staff.username }}
                </span>
                <a-tag color="blue" class="!mr-0 !text-[11px]">Bán hàng POS</a-tag>
              </div>
              <p v-if="staff.email" class="text-xs text-slate-500 mt-1 truncate">{{ staff.email }}</p>
            </div>

            <a-switch
              :checked="staff.is_active"
              :loading="togglingId === staff.id"
              size="small"
              @change="() => handleToggleStatus(staff)"
              class="bg-slate-300 shrink-0"
            />
          </div>

          <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
            <span>{{ formatDate(staff.created_at) }}</span>
            <div class="flex items-center gap-1">
              <button
                type="button"
                @click="openEditModal(staff)"
                class="px-2.5 py-1 rounded-lg text-sky-600 hover:bg-sky-50 font-medium cursor-pointer"
              >
                Sửa
              </button>
              <a-popconfirm
                title="Bạn có chắc muốn xóa tài khoản nhân viên này?"
                ok-text="Xóa"
                cancel-text="Hủy"
                @confirm="handleDelete(staff)"
              >
                <button
                  type="button"
                  class="px-2.5 py-1 rounded-lg text-rose-600 hover:bg-rose-50 font-medium cursor-pointer"
                >
                  Xóa
                </button>
              </a-popconfirm>
            </div>
          </div>
        </div>
      </div>

      <div v-if="pagination.total > pagination.pageSize" class="px-4 py-3 border-t border-slate-100 flex justify-end bg-white rounded-b-xl">
        <a-pagination
          :current="pagination.current"
          :page-size="pagination.pageSize"
          :total="pagination.total"
          size="small"
          @change="handlePageChange"
        />
      </div>
    </div>

    <StaffFormModal
      v-model:open="isModalOpen"
      :staff="editingStaff"
      :submitting="isSubmitting"
      @submit="handleSubmit"
    />
  </div>
</template>
