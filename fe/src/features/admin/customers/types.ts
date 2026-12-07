import { z } from 'zod'
import type { Province, Ward } from '@/features/admin/suppliers/types'

export type { Province, Ward }

export type CustomerGroup = 'retail' | 'wholesale' | 'vip'
export type CustomerGender = 'male' | 'female' | 'other'

export interface Customer {
  id: number
  code: string
  name: string
  phone: string | null
  email: string | null
  gender: CustomerGender | null
  date_of_birth: string | null
  address: string | null
  province_id: number | null
  ward_id: number | null
  customer_group: CustomerGroup
  points: number
  points_formatted?: string
  debt: number
  debt_formatted?: string
  total_spent: number
  total_spent_formatted?: string
  total_orders: number
  total_orders_formatted?: string
  note: string | null
  is_active: boolean
  province?: { code: number; name: string; division_type?: string }
  ward?: { code: number; name: string; division_type?: string }
  created_at?: string
  updated_at?: string
  deleted_at?: string | null
}

export interface CustomerStats {
  total: number
  active: number
  vip: number
  total_debt: number
}

export const customerSchema = z.object({
  id: z.number().optional(),
  code: z.string().trim().max(50, 'Mã khách hàng không vượt quá 50 ký tự').nullable().optional().or(z.literal('')),
  name: z
    .string({ required_error: 'Vui lòng nhập tên khách hàng' })
    .trim()
    .min(1, 'Vui lòng nhập tên khách hàng')
    .max(200, 'Tên khách hàng tối đa 200 ký tự'),
  phone: z
    .string()
    .trim()
    .max(20, 'Số điện thoại không vượt quá 20 ký tự')
    .nullable()
    .optional()
    .or(z.literal('')),
  email: z
    .string()
    .trim()
    .max(150, 'Email không vượt quá 150 ký tự')
    .refine((val) => !val || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val), {
      message: 'Định dạng email không hợp lệ',
    })
    .nullable()
    .optional()
    .or(z.literal('')),
  gender: z.enum(['male', 'female', 'other']).nullable().optional(),
  date_of_birth: z.string().nullable().optional().or(z.literal('')),
  address: z.string().trim().max(255, 'Địa chỉ không vượt quá 255 ký tự').nullable().optional().or(z.literal('')),
  province_id: z.number().nullable().optional(),
  ward_id: z.number().nullable().optional(),
  customer_group: z.enum(['retail', 'wholesale', 'vip']).default('retail'),
  points: z.coerce.number().int().min(0, 'Điểm tích lũy không được nhỏ hơn 0').default(0),
  debt: z.coerce.number().min(0, 'Công nợ không được nhỏ hơn 0').default(0),
  note: z.string().trim().nullable().optional().or(z.literal('')),
  is_active: z.boolean().default(true),
})

export type CustomerFormData = {
  id?: number
  code?: string
  name: string
  phone?: string
  email?: string
  gender?: CustomerGender | null
  date_of_birth?: string | null
  address?: string
  province_id?: number | null
  ward_id?: number | null
  customer_group: CustomerGroup
  points?: number
  debt?: number
  note?: string | null
  is_active: boolean
}

export interface CustomerFilterParams {
  search?: string
  customer_group?: CustomerGroup | ''
  is_active?: boolean | string
  page?: number
  per_page?: number
  all?: boolean
}
