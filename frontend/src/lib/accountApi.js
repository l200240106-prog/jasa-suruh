import { apiRequest } from './ordersApi'

// Autentikasi (fitur 1)
export const getSession = (opts) => apiRequest('/me', opts)
export const login = (body, opts = {}) => apiRequest('/login', { ...opts, method: 'POST', body })
export const register = (body, opts = {}) => apiRequest('/register', { ...opts, method: 'POST', body })
export const logout = (opts = {}) => apiRequest('/logout', { ...opts, method: 'POST' })

// Profil & password (fitur 1–2). Profil dikirim sebagai FormData karena bisa berisi foto.
export const updateProfile = (formData, opts = {}) =>
  apiRequest('/profile', { ...opts, method: 'POST', body: formData })
export const updatePassword = (body, opts = {}) =>
  apiRequest('/profile/password', { ...opts, method: 'PUT', body })

// Freelancer (fitur 3–4)
export const registerFreelancer = (formData, opts = {}) =>
  apiRequest('/freelancer/profile', { ...opts, method: 'POST', body: formData })
export const updateAvailability = (body, opts = {}) =>
  apiRequest('/freelancer/availability', { ...opts, method: 'PUT', body })

// Titik tersimpan & tempat umum (fitur 7)
export const savedPlacesApi = {
  list: (opts) => apiRequest('/places', opts),
  create: (body, opts = {}) => apiRequest('/places', { ...opts, method: 'POST', body }),
  update: (id, body, opts = {}) => apiRequest(`/places/${id}`, { ...opts, method: 'PUT', body }),
  remove: (id, opts = {}) => apiRequest(`/places/${id}`, { ...opts, method: 'DELETE' }),
}
export const listPublicPlaces = (opts) => apiRequest('/places/public', opts)

// Admin (fitur 5, 6, 8, 9)
export const getAdminStats = (opts) => apiRequest('/admin/stats', opts)
export const listUsers = (query = {}, opts = {}) => apiRequest('/admin/users', { ...opts, query })
export const changeUserRole = (id, role, opts = {}) =>
  apiRequest(`/admin/users/${id}`, { ...opts, method: 'PATCH', body: { role } })
export const toggleUserActive = (id, opts = {}) =>
  apiRequest(`/admin/users/${id}/active`, { ...opts, method: 'PATCH' })
export const deleteUser = (id, opts = {}) => apiRequest(`/admin/users/${id}`, { ...opts, method: 'DELETE' })

export const listVerifications = (status, opts = {}) =>
  apiRequest('/admin/verifications', { ...opts, query: { status } })
export const getVerificationCounts = (opts) => apiRequest('/admin/verifications/counts', opts)
export const setVerificationStatus = (id, status, opts = {}) =>
  apiRequest(`/admin/verifications/${id}`, { ...opts, method: 'PATCH', body: { status } })
export const rejectVerification = (id, opts = {}) =>
  apiRequest(`/admin/verifications/${id}`, { ...opts, method: 'DELETE' })

export const publicPlacesApi = {
  list: (opts) => apiRequest('/admin/places', opts),
  create: (body, opts = {}) => apiRequest('/admin/places', { ...opts, method: 'POST', body }),
  update: (id, body, opts = {}) => apiRequest(`/admin/places/${id}`, { ...opts, method: 'PUT', body }),
  remove: (id, opts = {}) => apiRequest(`/admin/places/${id}`, { ...opts, method: 'DELETE' }),
}

export const getSettings = (opts) => apiRequest('/admin/settings', opts)
export const saveSettings = (body, opts = {}) => apiRequest('/admin/settings', { ...opts, method: 'PUT', body })

export function errorText(error, fallback) {
  return error instanceof Error && error.message ? error.message : fallback
}
