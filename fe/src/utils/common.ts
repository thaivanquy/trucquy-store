import { priceInputFormatter, priceInputParser } from './format'

export { priceInputFormatter, priceInputParser }

/**
 * Strip thousand-separator commas and non-numeric formatting so the value
 * can be sent directly to backend/MySQL as a clean number.
 */
export function stripNumberCommas(val: string | number | null | undefined, fallback = 0): number {
  if (val === null || val === undefined || val === '') return fallback
  if (typeof val === 'number') return Number.isFinite(val) ? val : fallback
  const cleaned = String(val).replace(/,/g, '').replace(/[^\d.-]/g, '')
  const parsed = Number(cleaned)
  return Number.isFinite(parsed) ? parsed : fallback
}

/**
 * Strip commas and return a clean non-negative integer for MySQL integer/quantity fields.
 */
export function toMysqlInt(val: string | number | null | undefined, fallback = 0): number {
  return Math.max(0, Math.round(stripNumberCommas(val, fallback)))
}

/**
 * Format a Date or date-string into MySQL DATETIME format: YYYY-MM-DD HH:mm:ss
 */
export function toMysqlDateTime(val?: Date | string | null): string {
  const d = val ? new Date(val) : new Date()
  if (Number.isNaN(d.getTime())) return ''
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
}

/**
 * Format a Date or date-string into MySQL DATE format: YYYY-MM-DD
 */
export function toMysqlDate(val?: Date | string | null): string {
  const d = val ? new Date(val) : new Date()
  if (Number.isNaN(d.getTime())) return ''
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
