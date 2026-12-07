import { useI18n } from '@/i18n'
import type { PurchasePaymentMethod, PurchaseStatus } from './types'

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
  const { t } = useI18n()
  switch (status) {
    case 'completed':
      return t('purchase.statusCompleted')
    case 'draft':
      return t('purchase.statusDraft')
    case 'cancelled':
      return t('purchase.statusCancelled')
    default:
      return status
  }
}

export function getPurchasePaymentLabel(method: PurchasePaymentMethod): string {
  const { t } = useI18n()
  switch (method) {
    case 'cash':
      return t('purchase.paymentCash')
    case 'transfer':
      return t('purchase.paymentTransfer')
    case 'card':
      return t('purchase.paymentCard')
    case 'debt':
      return t('purchase.paymentDebt')
    default:
      return method
  }
}
