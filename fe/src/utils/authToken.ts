export function getStoredToken(): string | null {
  return localStorage.getItem('token') || sessionStorage.getItem('token')
}

export function getStoredUser<T = { role?: string }>(): T | null {
  try {
    const stored = localStorage.getItem('user') || sessionStorage.getItem('user')
    return stored ? (JSON.parse(stored) as T) : null
  } catch {
    return null
  }
}

export function clearAuthStorage(): void {
  localStorage.removeItem('token')
  sessionStorage.removeItem('token')
  localStorage.removeItem('user')
  sessionStorage.removeItem('user')
}

export function isTokenExpired(token: string): boolean {
  try {
    const parts = token.split('.')
    if (parts.length !== 3 || !parts[1]) {
      return false
    }

    const base64 = parts[1].replace(/-/g, '+').replace(/_/g, '/')
    const padded = base64.padEnd(base64.length + ((4 - (base64.length % 4)) % 4), '=')
    const payload = JSON.parse(atob(padded)) as { exp?: unknown }

    if (typeof payload.exp !== 'number') {
      return false
    }

    return payload.exp * 1000 <= Date.now()
  } catch {
    return false
  }
}
