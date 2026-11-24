import test from 'node:test'
import assert from 'node:assert/strict'
import { fetchHealth } from './api.js'

test('normalizes trailing slash and returns status from /health', async () => {
  const calls = []
  const mockFetch = async (url, options) => {
    calls.push({ url, options })
    return {
      ok: true,
      status: 200,
      json: async () => ({ status: 'ok' }),
    }
  }

  const result = await fetchHealth('http://localhost:8000/api/', mockFetch)

  assert.deepEqual(result, { status: 'ok' })
  assert.equal(calls.length, 1)
  assert.equal(calls[0].url, 'http://localhost:8000/api/health')
  assert.equal(calls[0].options.headers.Accept, 'application/json')
})

test('throws with HTTP status code on non-ok response', async () => {
  const mockFetch = async () => ({
    ok: false,
    status: 500,
    json: async () => ({ message: 'Server error' }),
  })

  await assert.rejects(
    () => fetchHealth('http://localhost:8000/api', mockFetch),
    /500/,
  )
})

test('propagates network errors from fetch', async () => {
  const mockFetch = async () => {
    throw new TypeError('Failed to fetch')
  }

  await assert.rejects(
    () => fetchHealth('http://localhost:8000/api', mockFetch),
    /Failed to fetch/,
  )
})

test('throws configuration error when baseUrl is missing or blank', async () => {
  await assert.rejects(() => fetchHealth('   '), /VITE_API_BASE_URL/)
  await assert.rejects(() => fetchHealth(undefined), /VITE_API_BASE_URL/)
})
