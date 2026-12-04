<script setup lang="ts">
import { usePosStore } from '../stores/posStore'

const posStore = usePosStore()

const hotkeys = [
  { key: 'F2', desc: 'Đưa con trỏ vào ô quét mã vạch / Tìm kiếm sản phẩm' },
  { key: 'F8', desc: 'Chọn hoặc tạo nhanh khách hàng' },
  { key: 'F9', desc: 'Thanh toán nhanh đơn hàng (tiền mặt)' },
  { key: 'Enter', desc: 'Thêm sản phẩm sau khi quét / Xác nhận thanh toán' },
  { key: 'ESC', desc: 'Đóng các hộp thoại đang mở' },
]
</script>

<template>
  <a-modal
    v-model:open="posStore.isHotkeysModalOpen"
    :title="null"
    :footer="null"
    :width="480"
    centered
    destroyOnClose
  >
    <div class="py-2">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
        <div>
          <h3 class="text-base font-bold text-slate-800">Phím tắt thu ngân POS</h3>
          <p class="text-xs text-slate-400 mt-0.5">Thao tác nhanh trên bàn phím không cần dùng chuột</p>
        </div>
      </div>

      <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
        <div
          v-for="hk in hotkeys"
          :key="hk.key"
          class="flex items-center justify-between p-3 text-xs"
        >
          <span class="text-slate-600 font-medium">{{ hk.desc }}</span>
          <kbd
            class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 border border-slate-300 shadow-2xs font-mono font-bold text-xs"
          >
            {{ hk.key }}
          </kbd>
        </div>
      </div>

      <div class="mt-4 flex justify-end">
        <button
          type="button"
          @click="posStore.isHotkeysModalOpen = false"
          class="px-5 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs shadow-md shadow-sky-500/30 transition-all cursor-pointer"
        >
          Đã hiểu
        </button>
      </div>
    </div>
  </a-modal>
</template>
