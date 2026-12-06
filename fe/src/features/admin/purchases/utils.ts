import type { PurchasePaymentMethod, PurchaseStatus } from './types'

export function formatPurchaseDateTime(iso?: string | null): string {
  if (!iso) return ''
  const date = new Date(iso)
  if (Number.isNaN(date.getTime())) return iso
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${pad(date.getDate())}-${pad(date.getMonth() + 1)}-${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())}`
}

export function formatPurchaseDate(ymd?: string | null): string {
  if (!ymd) return ''
  const datePart = ymd.split(' ')[0]?.split('T')[0] || ''
  const parts = datePart.split('-')
  if (parts.length === 3) {
    return `${parts[2]}-${parts[1]}-${parts[0]}`
  }
  return ymd
}

export function getPurchaseStatusColor(status: PurchaseStatus): string {
  switch (status) {
    case 'completed':
      return 'success'
    case 'draft':
      return 'warning'
    case 'cancelled':
      return 'error'
    default:
      return 'default'
  }
}

export function getPurchaseStatusLabel(status: PurchaseStatus): string {
  switch (status) {
    case 'completed':
      return 'Đã nhập kho'
    case 'draft':
      return 'Phiếu tạm'
    case 'cancelled':
      return 'Đã hủy'
    default:
      return status
  }
}

export function getPurchasePaymentLabel(method: PurchasePaymentMethod): string {
  switch (method) {
    case 'cash':
      return 'Tiền mặt'
    case 'transfer':
      return 'Chuyển khoản'
    case 'card':
      return 'Thẻ'
    case 'debt':
      return 'Ghi nợ NCC'
    default:
      return method
  }
}
