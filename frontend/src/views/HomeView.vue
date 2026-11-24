<script setup>
import { onMounted, ref } from 'vue'
import { fetchHealth } from '../lib/api'

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL
const state = ref('loading')
const detail = ref('Memeriksa koneksi ke API backend...')

async function checkConnection() {
  state.value = 'loading'
  detail.value = 'Memeriksa koneksi ke API backend...'

  try {
    const result = await fetchHealth(apiBaseUrl)
    state.value = 'ok'
    detail.value = `Terhubung ke API backend (status: ${result.status}).`
  } catch (error) {
    state.value = 'error'
    detail.value = error instanceof Error ? error.message : 'Gagal menghubungi API backend.'
  }
}

onMounted(checkConnection)
</script>

<template>
  <main class="shell">
    <h1>Jasa Suruh</h1>
    <p class="subtitle">
      Draf awal setup frontend Vue 3 + Vite untuk aplikasi layanan Jasa Suruh.
    </p>

    <section class="status-panel" :data-state="state" aria-live="polite">
      <h2>Status Koneksi API</h2>
      <p class="status-text">{{ detail }}</p>
      <p v-if="state === 'error'" class="hint">
        Pastikan server Laravel berjalan di <code>{{ apiBaseUrl || '(belum diset)' }}</code>, lalu
        coba cek ulang.
      </p>
      <button type="button" class="retry-button" :disabled="state === 'loading'" @click="checkConnection">
        {{ state === 'loading' ? 'Memeriksa...' : 'Cek ulang koneksi' }}
      </button>
    </section>
  </main>
</template>

<style scoped>
.shell {
  max-width: 40rem;
  margin: 0 auto;
  padding: 2rem 1.25rem;
}

h1 {
  margin: 0 0 0.5rem;
  font-size: 1.75rem;
  line-height: 1.25;
}

.subtitle {
  margin: 0 0 1.5rem;
  color: #374151;
}

.status-panel {
  padding: 1.25rem;
  border: 1px solid #374151;
  border-radius: 0.375rem;
}

.status-panel[data-state='ok'] {
  color: #166534;
  background-color: #f0fdf4;
  border-color: #166534;
}

.status-panel[data-state='error'] {
  color: #991b1b;
  background-color: #fef2f2;
  border-color: #991b1b;
}

h2 {
  margin: 0 0 0.5rem;
  font-size: 1.125rem;
}

.status-text,
.hint {
  margin: 0 0 0.75rem;
}

.retry-button {
  min-height: 44px;
  padding: 0.625rem 1rem;
  font: inherit;
  font-weight: 600;
  color: #ffffff;
  background-color: #1f2937;
  border: 1px solid #1f2937;
  border-radius: 0.375rem;
}

.retry-button:hover:not(:disabled) {
  background-color: #111827;
}

.retry-button:active:not(:disabled) {
  background-color: #030712;
}

.retry-button:disabled {
  opacity: 0.65;
}
</style>
