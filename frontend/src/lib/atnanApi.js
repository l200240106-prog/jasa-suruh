import { apiRequest, extractErrorMessage, normalizeBaseUrl } from './ordersApi.js'

const DEFAULT_BASE_URL =
  (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.VITE_API_BASE_URL) ||
  'http://localhost:8000/api'

function readXsrfToken() {
  if (typeof document === 'undefined') return null
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/)
  return match ? decodeURIComponent(match[1]) : null
}

async function fetchXsrfToken(apiBaseUrl, fetchImpl) {
  const appUrl = apiBaseUrl.replace(/\/api$/, '')
  await fetchImpl(`${appUrl}/sanctum/csrf-cookie`, { credentials: 'include' })
  return readXsrfToken()
}

export function resolveMediaUrl(url, baseUrl = DEFAULT_BASE_URL) {
  if (!url || typeof url !== 'string') return ''
  const trimmed = url.trim()
  if (!trimmed) return ''
  if (/^https?:\/\//i.test(trimmed)) return trimmed
  const appOrigin = normalizeBaseUrl(baseUrl).replace(/\/api$/, '')
  return `${appOrigin}${trimmed.startsWith('/') ? trimmed : `/${trimmed}`}`
}

export async function apiMultipartRequest(path, options = {}) {
  const {
    baseUrl = DEFAULT_BASE_URL,
    fetchImpl = fetch,
    method = 'POST',
    formData,
    token,
  } = options

  const normalized = normalizeBaseUrl(baseUrl)
  const cleanPath = path.startsWith('/') ? path : `/${path}`
  const url = `${normalized}${cleanPath}`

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
    body: formData,
  }

  const needsCsrf = method !== 'GET' && typeof document !== 'undefined'
  if (needsCsrf) {
    const xsrf = readXsrfToken() || (await fetchXsrfToken(normalized, fetchImpl))
    if (xsrf) headers['X-XSRF-TOKEN'] = xsrf
  }

  let response = await fetchImpl(url, fetchOptions)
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

// 1. Admin: Kategori Jasa (CRUD)
export const listAdminCategories = (query = {}, opts = {}) =>
  apiRequest('/admin/categories', { ...opts, query })
export const createAdminCategory = (body, opts = {}) =>
  apiRequest('/admin/categories', { ...opts, method: 'POST', body })
export const updateAdminCategory = (id, body, opts = {}) =>
  apiRequest(`/admin/categories/${id}`, { ...opts, method: 'PUT', body })
export const toggleAdminCategory = (id, opts = {}) =>
  apiRequest(`/admin/categories/${id}/toggle`, { ...opts, method: 'PATCH' })
export const deleteAdminCategory = (id, opts = {}) =>
  apiRequest(`/admin/categories/${id}`, { ...opts, method: 'DELETE' })

// 2. Freelancer: Keahlian (CRUD)
export const listFreelancerSkills = (opts = {}) => apiRequest('/freelancer/skills', opts)
export const createFreelancerSkill = (body, opts = {}) =>
  apiRequest('/freelancer/skills', { ...opts, method: 'POST', body })
export const updateFreelancerSkill = (id, body, opts = {}) =>
  apiRequest(`/freelancer/skills/${id}`, { ...opts, method: 'PUT', body })
export const deleteFreelancerSkill = (id, opts = {}) =>
  apiRequest(`/freelancer/skills/${id}`, { ...opts, method: 'DELETE' })

// 3. Freelancer: Portofolio (CRUD + multipart upload)
export const listFreelancerPortfolios = (opts = {}) => apiRequest('/freelancer/portfolios', opts)
export const createFreelancerPortfolio = (formData, opts = {}) =>
  apiMultipartRequest('/freelancer/portfolios', { ...opts, method: 'POST', formData })
export const updateFreelancerPortfolio = (id, formData, opts = {}) => {
  // PHP hanya mengisi $_FILES pada request POST, sehingga metode PUT dikirim lewat _method.
  formData.set('_method', 'PUT')
  return apiMultipartRequest(`/freelancer/portfolios/${id}`, { ...opts, method: 'POST', formData })
}
export const deleteFreelancerPortfolio = (id, opts = {}) =>
  apiRequest(`/freelancer/portfolios/${id}`, { ...opts, method: 'DELETE' })

// 4. Publik: Profil Freelancer
export const getPublicFreelancer = (profileId, opts = {}) =>
  apiRequest(`/freelancers/${profileId}`, opts)

// 5 & 6. Customer: Rekomendasi Pemerataan Beban Kerja
export const getOrderRecommendations = (orderId, opts = {}) =>
  apiRequest(`/orders/${orderId}/recommendations`, opts)
export const refreshOrderRecommendations = (orderId, opts = {}) =>
  apiRequest(`/orders/${orderId}/recommendations/refresh`, { ...opts, method: 'POST' })
export const skipOrderRecommendation = (orderId, recommendationId, opts = {}) =>
  apiRequest(`/orders/${orderId}/recommendations/${recommendationId}/skip`, {
    ...opts,
    method: 'PATCH',
  })

// 7. Admin: Laporan Sebaran Job Bulanan
export const getAdminJobDistribution = (month, opts = {}) =>
  apiRequest('/admin/reports/job-distribution', {
    ...opts,
    query: month ? { month } : undefined,
  })
