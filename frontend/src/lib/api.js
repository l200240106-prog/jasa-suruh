export async function fetchHealth(baseUrl, fetchImpl = fetch) {
  const trimmed = typeof baseUrl === 'string' ? baseUrl.trim() : ''
  if (!trimmed) {
    throw new Error('Konfigurasi VITE_API_BASE_URL belum diisi.')
  }

  const normalized = trimmed.replace(/\/+$/, '')
  const response = await fetchImpl(`${normalized}/health`, {
    headers: { Accept: 'application/json' },
  })

  if (!response.ok) {
    throw new Error(`API merespons dengan status HTTP ${response.status}.`)
  }

  const data = await response.json()
  if (!data || typeof data.status !== 'string') {
    throw new Error('Respons health check API tidak valid.')
  }

  return { status: data.status }
}
