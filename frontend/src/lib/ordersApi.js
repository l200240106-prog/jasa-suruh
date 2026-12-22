const DEFAULT_BASE_URL =
  (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.VITE_API_BASE_URL) ||
  'http://localhost:8000/api'

export function normalizeBaseUrl(baseUrl) {
  const trimmed = typeof baseUrl === 'string' ? baseUrl.trim() : ''
  if (!trimmed) {
    throw new Error('Konfigurasi VITE_API_BASE_URL belum diisi.')
  }
  return trimmed.replace(/\/+$/, '')
}

export function extractErrorMessage(payload, fallbackStatus) {
  if (payload && typeof payload === 'object') {
    if (payload.errors && typeof payload.errors === 'object') {
      const firstKey = Object.keys(payload.errors)[0]
      const firstList = firstKey ? payload.errors[firstKey] : null
      if (Array.isArray(firstList) && firstList[0]) {
        return String(firstList[0])
      }
    }
    if (typeof payload.message === 'string' && payload.message.trim()) {
      return payload.message
    }
  }
  return `Permintaan gagal dengan status HTTP ${fallbackStatus}.`
}

function readXsrfToken() {
  if (typeof document === 'undefined') return null
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

// Sanctum mewajibkan token CSRF untuk setiap permintaan yang mengubah data dari SPA.
async function fetchXsrfToken(apiBaseUrl, fetchImpl) {
  const appUrl = apiBaseUrl.replace(/\/api$/, '')
  await fetchImpl(`${appUrl}/sanctum/csrf-cookie`, { credentials: 'include' })
  return readXsrfToken()
}

export async function apiRequest(path, options = {}) {
  const {
    baseUrl = DEFAULT_BASE_URL,
    fetchImpl = fetch,
    method = 'GET',
    body,
    query,
    token,
  } = options

  const normalized = normalizeBaseUrl(baseUrl)
  const cleanPath = path.startsWith('/') ? path : `/${path}`
  let url = `${normalized}${cleanPath}`

  if (query && typeof query === 'object') {
    const params = new URLSearchParams()
    for (const [key, value] of Object.entries(query)) {
      if (value !== undefined && value !== null && value !== '') {
        params.set(key, String(value))
      }
    }
    const qs = params.toString()
    if (qs) {
      url += `?${qs}`
    }
  }

  const headers = {
    Accept: 'application/json',
  }

  const resolvedToken =
    token || (typeof localStorage !== 'undefined' ? localStorage.getItem('auth_token') : null)
  if (resolvedToken) {
    headers.Authorization = `Bearer ${resolvedToken}`
  }

  const fetchOptions = {
    method,
    headers,
    credentials: 'include',
  }

  if (typeof FormData !== 'undefined' && body instanceof FormData) {
    // Unggahan file: browser yang mengisi Content-Type beserta boundary-nya
    fetchOptions.body = body
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
    fetchOptions.body = JSON.stringify(body)
  }

  const needsCsrf = method !== 'GET' && typeof document !== 'undefined'
  if (needsCsrf) {
    const xsrf = readXsrfToken() || (await fetchXsrfToken(normalized, fetchImpl))
    if (xsrf) headers['X-XSRF-TOKEN'] = xsrf
  }

  let response = await fetchImpl(url, fetchOptions)
  // 419: sesi kedaluwarsa. Ambil token baru lalu coba sekali lagi.
  if (needsCsrf && response.status === 419) {
    const xsrf = await fetchXsrfToken(normalized, fetchImpl)
    if (xsrf) headers['X-XSRF-TOKEN'] = xsrf
    response = await fetchImpl(url, fetchOptions)
  }
  let payload = null
  const contentType = response.headers?.get?.('content-type') || ''
  if (contentType.includes('application/json')) {
    payload = await response.json()
  }

  if (!response.ok) {
    const error = new Error(extractErrorMessage(payload, response.status))
    error.status = response.status
    error.payload = payload
    throw error
  }

  return payload
}

// Reference endpoints
export const getCurrentUser = (opts) => apiRequest('/user', opts)
export const getCategories = (opts) => apiRequest('/categories', opts)
export const getFreelancers = (opts) => apiRequest('/freelancers', opts)

// Orders (Customer CRUD)
export const listOrders = (query = {}, opts = {}) => apiRequest('/orders', { ...opts, query })
export const getOrder = (id, opts = {}) => apiRequest(`/orders/${id}`, opts)
export const createOrder = (body, opts = {}) =>
  apiRequest('/orders', { ...opts, method: 'POST', body })
export const updateOrder = (id, body, opts = {}) =>
  apiRequest(`/orders/${id}`, { ...opts, method: 'PUT', body })
export const cancelOrder = (id, opts = {}) =>
  apiRequest(`/orders/${id}`, { ...opts, method: 'DELETE' })

// Negotiations & Chat
export const listOrderNegotiations = (orderId, opts = {}) =>
  apiRequest(`/orders/${orderId}/negotiations`, opts)
export const startNegotiation = (orderId, body, opts = {}) =>
  apiRequest(`/orders/${orderId}/negotiations`, { ...opts, method: 'POST', body })
export const getNegotiation = (negotiationId, opts = {}) =>
  apiRequest(`/negotiations/${negotiationId}`, opts)
export const sendNegotiationMessage = (negotiationId, body, opts = {}) =>
  apiRequest(`/negotiations/${negotiationId}/messages`, { ...opts, method: 'POST', body })
export const acceptNegotiationOffer = (negotiationId, opts = {}) =>
  apiRequest(`/negotiations/${negotiationId}/accept`, { ...opts, method: 'POST' })
export const rejectNegotiationOffer = (negotiationId, body = {}, opts = {}) =>
  apiRequest(`/negotiations/${negotiationId}/reject`, { ...opts, method: 'POST', body })
export const closeNegotiation = (negotiationId, body = {}, opts = {}) =>
  apiRequest(`/negotiations/${negotiationId}/close`, { ...opts, method: 'POST', body })

// Freelancer Dashboard & Status
export const getFreelancerDashboard = (opts = {}) => apiRequest('/freelancer/dashboard', opts)
export const listFreelancerOrders = (query = {}, opts = {}) =>
  apiRequest('/freelancer/orders', { ...opts, query })
export const updateFreelancerOrderStatus = (orderId, status, opts = {}) =>
  apiRequest(`/freelancer/orders/${orderId}/status`, {
    ...opts,
    method: 'PATCH',
    body: { status },
  })

// Reviews (CRUD)
export const listReviews = (query = {}, opts = {}) => apiRequest('/reviews', { ...opts, query })
export const createOrderReview = (orderId, body, opts = {}) =>
  apiRequest(`/orders/${orderId}/review`, { ...opts, method: 'POST', body })
export const updateReview = (reviewId, body, opts = {}) =>
  apiRequest(`/reviews/${reviewId}`, { ...opts, method: 'PUT', body })
export const deleteReview = (reviewId, opts = {}) =>
  apiRequest(`/reviews/${reviewId}`, { ...opts, method: 'DELETE' })

// Admin Order Supervision
export const listAdminOrders = (query = {}, opts = {}) =>
  apiRequest('/admin/orders', { ...opts, query })
export const getAdminOrder = (orderId, opts = {}) => apiRequest(`/admin/orders/${orderId}`, opts)
export const cancelAdminOrder = (orderId, opts = {}) =>
  apiRequest(`/admin/orders/${orderId}/cancel`, { ...opts, method: 'POST' })
