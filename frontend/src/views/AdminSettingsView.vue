<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import { useSession } from '../composables/useSession'
import { errorText, getSettings, saveSettings } from '../lib/accountApi'

const { refreshSession } = useSession()

const HINTS = {
  platform_fee: 'Ditambahkan ke setiap pesanan sebagai biaya layanan.',
  max_active_jobs: 'Freelancer tidak bisa menerima job baru setelah mencapai batas ini.',
  tier_1_max: 'Freelancer dengan job 30 hari ≤ nilai ini masuk prioritas paling atas.',
  tier_2_max: 'Batas prioritas kedua, harus ≥ batas prioritas 1.',
  nego_timeout_minutes: 'Negosiasi otomatis ditutup bila melewati batas waktu ini.',
}

const items = ref([])
const values = ref({})
const loading = ref(true)
const saving = ref(false)
const message = ref('')
const errorMessage = ref('')

function apply(list) {
  items.value = list || []
  values.value = Object.fromEntries(items.value.map((item) => [item.key, item.value]))
}

async function load() {
  loading.value = true
  try {
    apply(await getSettings())
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal memuat pengaturan.')
  } finally {
    loading.value = false
  }
}

async function save() {
  saving.value = true
  message.value = ''
  errorMessage.value = ''
  try {
    const payload = Object.fromEntries(Object.entries(values.value).map(([key, value]) => [key, Number(value)]))
    apply(await saveSettings(payload))
    message.value = 'Pengaturan disimpan.'
    refreshSession()
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal menyimpan pengaturan.')
  } finally {
    saving.value = false
  }
}

function resetDefaults() {
  values.value = Object.fromEntries(items.value.map((item) => [item.key, item.default]))
}

onMounted(load)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Pengaturan Sistem</h1>
        <p class="page-subtitle">Biaya layanan, batas job aktif, dan batas tingkat prioritas rekomendasi.</p>
      </div>
    </div>

    <div v-if="message" class="alert alert-success">{{ message }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="gear" :size="18" /> Nilai Pengaturan</h2>
      </div>
      <div v-if="loading" class="empty-state">Memuat...</div>
      <form v-else class="card-panel-body settings-form" @submit.prevent="save">
        <div v-for="item in items" :key="item.key" class="form-group">
          <label class="form-label" :for="`set-${item.key}`">{{ item.label }}</label>
          <input
            :id="`set-${item.key}`"
            v-model.number="values[item.key]"
            class="form-input"
            type="number"
            min="0"
            required
          />
          <span class="form-hint">{{ HINTS[item.key] }} Bawaan: {{ item.default }}.</span>
        </div>

        <div class="actions-row full">
          <button type="submit" class="btn btn-primary" :disabled="saving">
            {{ saving ? 'Menyimpan...' : 'Simpan Pengaturan' }}
          </button>
          <button type="button" class="btn btn-secondary" @click="resetDefaults">Kembalikan Bawaan</button>
        </div>
      </form>
    </section>
  </main>
</template>

<style scoped>
.settings-form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.full {
  grid-column: 1 / -1;
}

@media (max-width: 640px) {
  .settings-form {
    grid-template-columns: 1fr;
  }
}
</style>
