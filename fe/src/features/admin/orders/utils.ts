import type { OrderPaymentMethod, OrderType } from './types'

export function getPaymentMethodColor(method: OrderPaymentMethod): string {
  const colorMap: Record<OrderPaymentMethod, string> = {
    cash: 'green',
    transfer: 'blue',
    card: 'purple',
    qr: 'cyan',
    debt: 'orange',
  }
  return colorMap[method] || 'default'
}

export function getOrderTypeColor(type: OrderType): string {
  return type === 'pos' ? 'green' : 'blue'
}

export function formatOrderDateTime(dateStr?: string | null): string {
  if (!dateStr) return '—'
  const date = new Date(dateStr)
  if (Number.isNaN(date.getTime())) return dateStr
  return new Intl.DateTimeFormat('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}
