import test from 'node:test'
import assert from 'node:assert/strict'
import { apiRequest, extractErrorMessage, normalizeBaseUrl } from './ordersApi.js'
import {
  estimateDistanceKm,
  formatRupiah,
  negotiationStatusLabel,
  nextOrderStatus,
  orderStatusLabel,
} from './formatters.js'

test('normalizeBaseUrl strips trailing slashes and validates empty string', () => {
  assert.equal(normalizeBaseUrl('http://localhost:8000/api///'), 'http://localhost:8000/api')
  assert.throws(() => normalizeBaseUrl('   '), /VITE_API_BASE_URL/)
})

test('extractErrorMessage prioritizes first Laravel validation error', () => {
  const message = extractErrorMessage(
    {
      message: 'The given data was invalid.',
      errors: { budget: ['Anggaran minimal Rp5.000.'] },
    },
    422,
  )
  assert.equal(message, 'Anggaran minimal Rp5.000.')
})

test('apiRequest sends query params, JSON body, and returns parsed JSON', async () => {
  let capturedUrl = ''
  let capturedOptions = null

  const fakeFetch = async (url, options) => {
    capturedUrl = url
    capturedOptions = options
    return {
      ok: true,
      status: 201,
      headers: { get: () => 'application/json' },
      json: async () => ({ data: { id: 9, status: 'open' } }),
    }
  }

  const result = await apiRequest('/orders', {
    baseUrl: 'http://localhost:8000/api/',
    fetchImpl: fakeFetch,
    method: 'POST',
    query: { status: 'open', empty: '' },
    body: { description: 'Titip kopi' },
    token: 'test-token',
  })

  assert.equal(capturedUrl, 'http://localhost:8000/api/orders?status=open')
  assert.equal(capturedOptions.method, 'POST')
  assert.equal(capturedOptions.headers.Authorization, 'Bearer test-token')
  assert.equal(capturedOptions.headers['Content-Type'], 'application/json')
  assert.equal(capturedOptions.body, JSON.stringify({ description: 'Titip kopi' }))
  assert.deepEqual(result, { data: { id: 9, status: 'open' } })
})

test('apiRequest throws Error with status and payload on non-ok response', async () => {
  const fakeFetch = async () => ({
    ok: false,
    status: 403,
    headers: { get: () => 'application/json' },
    json: async () => ({ message: 'Akses khusus admin.' }),
  })

  await assert.rejects(
    () =>
      apiRequest('/admin/orders', {
        baseUrl: 'http://localhost:8000/api',
        fetchImpl: fakeFetch,
      }),
    (err) => err.status === 403 && err.message === 'Akses khusus admin.',
  )
})

test('formatters return expected labels, transitions, currency, and distance', () => {
  assert.equal(orderStatusLabel('in_progress'), 'Dikerjakan')
  assert.equal(negotiationStatusLabel('agreed'), 'Sepakat')
  assert.deepEqual(nextOrderStatus('in_progress'), {
    status: 'delivering',
    label: 'Mulai Antar',
  })
  assert.deepEqual(nextOrderStatus('delivering'), {
    status: 'completed',
    label: 'Tandai Selesai',
  })
  assert.equal(nextOrderStatus('completed'), null)
  assert.equal(formatRupiah(12000), 'Rp12.000')
  assert.equal(formatRupiah(null), '-')
  assert.ok(estimateDistanceKm(-7.5567, 110.7712, -7.5579, 110.772) > 0)
})
