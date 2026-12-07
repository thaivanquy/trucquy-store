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
