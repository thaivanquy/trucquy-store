export interface StaffMember {
  id: number
  name: string
  username: string
  email: string | null
  role: 'admin' | 'staff'
  is_active: boolean
  created_at?: string
  updated_at?: string
}

export interface StaffFilterParams {
  search?: string
  is_active?: string
  page?: number
  per_page?: number
}

export interface StaffPayload {
  name: string
  username: string
  email?: string | null
  password?: string
  is_active: boolean
}

export interface PaginatedStaff {
  data: StaffMember[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}
