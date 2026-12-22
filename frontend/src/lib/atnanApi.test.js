import test from 'node:test'
import assert from 'node:assert/strict'
import {
  apiMultipartRequest,
  createAdminCategory,
  getAdminJobDistribution,
  getOrderRecommendations,
  getPublicFreelancer,
  refreshOrderRecommendations,
  resolveMediaUrl,
  skipOrderRecommendation,
  toggleAdminCategory,
  updateFreelancerPortfolio,
} from './atnanApi.js'

test('apiMultipartRequest sends FormData without JSON Content-Type header', async () => {
  let capturedUrl = ''
  let capturedOptions = null

  const fakeFetch = async (url, options) => {
    capturedUrl = url
    capturedOptions = options
    return {
      ok: true,
      status: 201,
      headers: { get: () => 'application/json' },
      json: async () => ({ data: { id: 4, title: 'Poster' } }),
    }
  }

  const fd = new FormData()
  fd.append('title', 'Poster')

  const res = await apiMultipartRequest('/freelancer/portfolios', {
    baseUrl: 'http://localhost:8000/api/',
    fetchImpl: fakeFetch,
    formData: fd,
    token: 'secret-token',
  })

  assert.equal(capturedUrl, 'http://localhost:8000/api/freelancer/portfolios')
  assert.equal(capturedOptions.method, 'POST')
  assert.equal(capturedOptions.credentials, 'include')
  assert.equal(capturedOptions.headers.Accept, 'application/json')
  assert.equal(capturedOptions.headers.Authorization, 'Bearer secret-token')
  assert.equal('Content-Type' in capturedOptions.headers, false)
  assert.equal(capturedOptions.body, fd)
  assert.deepEqual(res, { data: { id: 4, title: 'Poster' } })
})

test('updateFreelancerPortfolio appends _method=PUT for Laravel multipart upload compatibility', async () => {
  let capturedUrl = ''
  let capturedOptions = null

  const fakeFetch = async (url, options) => {
    capturedUrl = url
    capturedOptions = options
    return {
      ok: true,
      status: 200,
      headers: { get: () => 'application/json' },
      json: async () => ({ data: { id: 7, title: 'Baru' } }),
    }
  }

  const fd = new FormData()
  fd.append('title', 'Baru')

  await updateFreelancerPortfolio(7, fd, {
    baseUrl: 'http://localhost:8000/api',
    fetchImpl: fakeFetch,
  })

  assert.equal(capturedUrl, 'http://localhost:8000/api/freelancer/portfolios/7')
  assert.equal(capturedOptions.method, 'POST')
  assert.equal(capturedOptions.body.get('_method'), 'PUT')
})

test('Atnan endpoint wrappers target expected paths, verbs, and queries', async () => {
  const calls = []
  const fakeFetch = async (url, options) => {
    calls.push({ url, method: options.method, body: options.body })
    return {
      ok: true,
      status: 200,
      headers: { get: () => 'application/json' },
      json: async () => ({ data: {} }),
    }
  }
  const opts = { baseUrl: 'http://localhost:8000/api', fetchImpl: fakeFetch }

  await createAdminCategory({ name: 'Desain', min_price: 15000 }, opts)
  await toggleAdminCategory(3, opts)
  await getPublicFreelancer(12, opts)
  await getOrderRecommendations(5, opts)
  await refreshOrderRecommendations(5, opts)
  await skipOrderRecommendation(5, 99, opts)
  await getAdminJobDistribution('2026-12', opts)

  assert.deepEqual(
    calls.map((c) => `${c.method} ${c.url}`),
    [
      'POST http://localhost:8000/api/admin/categories',
      'PATCH http://localhost:8000/api/admin/categories/3/toggle',
      'GET http://localhost:8000/api/freelancers/12',
      'GET http://localhost:8000/api/orders/5/recommendations',
      'POST http://localhost:8000/api/orders/5/recommendations/refresh',
      'PATCH http://localhost:8000/api/orders/5/recommendations/99/skip',
      'GET http://localhost:8000/api/admin/reports/job-distribution?month=2026-12',
    ],
  )
})

test('resolveMediaUrl resolves relative storage paths against API origin', () => {
  assert.equal(
    resolveMediaUrl('/storage/portfolios/a.png', 'http://localhost:8000/api'),
    'http://localhost:8000/storage/portfolios/a.png',
  )
  assert.equal(
    resolveMediaUrl('https://cdn.example.com/a.png', 'http://localhost:8000/api'),
    'https://cdn.example.com/a.png',
  )
  assert.equal(resolveMediaUrl('', 'http://localhost:8000/api'), '')
})
