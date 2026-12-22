<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { createOrder, getCategories, getOrder, updateOrder } from '../lib/ordersApi'
import { applyPreset, campusPresets, emptyOrderForm, findPreset, toOrderPayload } from '../lib/orderForm'
import { estimateDistanceKm, formatRupiah } from '../lib/formatters'
import MapPicker from '../components/MapPicker.vue'
import { getMapMarkers, toMarkers } from '../lib/mapApi'

const route = useRoute()
const router = useRouter()

const isEditMode = computed(() => Boolean(route.params.id))
const categories = ref([])
const loading = ref(true)
const submitting = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const form = ref(emptyOrderForm())

// Peta: titik mana yang sedang diatur, plus penanda tempat umum dan titik tersimpan
const mapTarget = ref('pickup')
const placeMarkers = ref([])
const autoNames = { pickup: '', dropoff: '' }

const mapMarkers = computed(() => {
  const other = mapTarget.value === 'pickup' ? 'dropoff' : 'pickup'
  return [
    ...placeMarkers.value,
    {
      key: `order-${other}`,
      kind: other,
      lat: form.value[`${other}_lat`],
      lng: form.value[`${other}_lng`],
      name: (other === 'pickup' ? 'Ambil: ' : 'Antar: ') + (form.value[`${other}_name`] || '-'),
      pickable: false,
    },
  ]
})

function handleMapPick(place) {
  const target = mapTarget.value
  form.value[`${target}_lat`] = String(place.lat)
  form.value[`${target}_lng`] = String(place.lng)
  const current = form.value[`${target}_name`].trim()
  // Nama hanya diisi otomatis bila kosong atau masih hasil isian otomatis sebelumnya
  if (place.name && (!current || current === autoNames[target])) {
    form.value[`${target}_name`] = place.name
    autoNames[target] = place.name
  }
}

const selectedCategory = computed(() =>
  categories.value.find((cat) => String(cat.id) === String(form.value.category_id)),
)

const estimatedDistance = computed(() =>
  estimateDistanceKm(
    form.value.pickup_lat,
    form.value.pickup_lng,
    form.value.dropoff_lat,
    form.value.dropoff_lng,
  ),
)

async function loadData() {
  loading.value = true
  errorMessage.value = ''

  try {
    const catRes = await getCategories()
    categories.value = catRes?.data || []

    if (isEditMode.value) {
      const orderRes = await getOrder(route.params.id)
      const order = orderRes?.data
      if (order) {
        if (order.status !== 'open') {
          errorMessage.value = 'Pesanan hanya dapat diubah selama masih berstatus Terbuka.'
        }
        form.value = {
          category_id: String(order.category_id),
          description: order.description || '',
          pickup_name: order.pickup_name || '',
          pickup_lat: String(order.pickup_lat ?? ''),
          pickup_lng: String(order.pickup_lng ?? ''),
          dropoff_name: order.dropoff_name || '',
          dropoff_lat: String(order.dropoff_lat ?? ''),
          dropoff_lng: String(order.dropoff_lng ?? ''),
          budget: order.budget !== null && order.budget !== undefined ? String(order.budget) : '',
        }
      }
    } else if (categories.value.length > 0) {
      form.value.category_id = String(categories.value[0].id)
      // Isian dari formulir cepat di beranda
      for (const key of ['category_id', 'description', 'budget', 'pickup_name', 'dropoff_name']) {
        if (typeof route.query[key] === 'string' && route.query[key]) form.value[key] = route.query[key]
      }
      for (const target of ['pickup', 'dropoff']) {
        const preset = findPreset(form.value[`${target}_name`])
        if (preset) applyPreset(form.value, target, preset)
      }
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat data formulir.'
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  submitting.value = true
  errorMessage.value = ''
  successMessage.value = ''

  const payload = toOrderPayload(form.value)

  try {
    if (isEditMode.value) {
      await updateOrder(route.params.id, payload)
      successMessage.value = 'Pesanan berhasil diperbarui.'
      router.push(`/pesanan/${route.params.id}`)
    } else {
      const response = await createOrder(payload)
      const createdId = response?.data?.id
      successMessage.value = 'Pesanan berhasil dibuat.'
      router.push(createdId ? `/pesanan/${createdId}/rekomendasi` : '/pesanan')
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyimpan pesanan.'
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  loadData()
  getMapMarkers()
    .then((res) => {
      placeMarkers.value = toMarkers(res)
    })
    .catch(() => {})
})
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ isEditMode ? 'Ubah Pesanan' : 'Buat Pesanan' }}</h1>
        <p class="page-subtitle">Isi detail kebutuhan, titik pengambilan/pengantaran, dan anggaran.</p>
      </div>
      <RouterLink :to="isEditMode ? `/pesanan/${route.params.id}` : '/pesanan'" class="btn btn-secondary btn-sm">
        ← Kembali
      </RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Memuat data formulir...</div>

    <div v-else class="order-layout">
      <form class="card-panel" @submit.prevent="handleSubmit">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><path d="M14 2v6h6M12 18v-6M9 15h6" /></svg>
            {{ isEditMode ? 'Perbarui Detail Pesanan' : 'Formulir Buat Pesanan' }}
          </h2>
        </div>

        <div class="card-panel-body">
          <div class="form-grid">
            <div class="form-group">
              <label class="form-label" for="category_id">Kategori jasa *</label>
              <select id="category_id" v-model="form.category_id" class="form-select" required>
                <option value="" disabled>Pilih kategori</option>
                <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                  {{ category.name }} (Min. {{ formatRupiah(category.min_price) }})
                </option>
              </select>
              <span v-if="selectedCategory" class="form-hint">
                Harga minimal kategori ini {{ formatRupiah(selectedCategory.min_price) }}
              </span>
            </div>

            <div class="form-group">
              <label class="form-label" for="budget">Anggaran (Rp)</label>
              <input
                id="budget"
                v-model="form.budget"
                type="number"
                class="form-input"
                :min="selectedCategory?.min_price || 0"
                step="500"
                placeholder="Rp 15.000"
              />
              <span class="form-hint">Kosongkan bila ingin langsung negosiasi di chat.</span>
            </div>

            <div class="form-group full-width">
              <label class="form-label" for="description">Deskripsi *</label>
              <textarea
                id="description"
                v-model="form.description"
                class="form-textarea"
                required
                minlength="5"
                placeholder="Contoh: titip beli 2 air mineral dan roti di Indomaret."
              />
            </div>

            <div class="form-group full-width">
              <div class="location-header">
                <label class="form-label" for="pickup_name">Titik pengambilan *</label>
                <div class="chips">
                  <button
                    v-for="preset in campusPresets"
                    :key="`p-${preset.name}`"
                    type="button"
                    class="chip"
                    :aria-pressed="form.pickup_name === preset.name"
                    @click="applyPreset(form, 'pickup', preset)"
                  >
                    {{ preset.name }}
                  </button>
                </div>
              </div>
              <input id="pickup_name" v-model="form.pickup_name" type="text" class="form-input" required placeholder="Indomaret Pabelan" />
            </div>

            <div class="form-group">
              <label class="form-label" for="pickup_lat">Latitude Pengambilan</label>
              <input id="pickup_lat" v-model="form.pickup_lat" type="number" step="0.0000001" class="form-input" required />
            </div>

            <div class="form-group">
              <label class="form-label" for="pickup_lng">Longitude Pengambilan</label>
              <input id="pickup_lng" v-model="form.pickup_lng" type="number" step="0.0000001" class="form-input" required />
            </div>

            <div class="form-group full-width">
              <div class="location-header">
                <label class="form-label" for="dropoff_name">Titik pengantaran *</label>
                <div class="chips">
                  <button
                    v-for="preset in campusPresets"
                    :key="`d-${preset.name}`"
                    type="button"
                    class="chip"
                    :aria-pressed="form.dropoff_name === preset.name"
                    @click="applyPreset(form, 'dropoff', preset)"
                  >
                    {{ preset.name }}
                  </button>
                </div>
              </div>
              <input id="dropoff_name" v-model="form.dropoff_name" type="text" class="form-input" required placeholder="Gedung FKI Lantai 2" />
            </div>

            <div class="form-group">
              <label class="form-label" for="dropoff_lat">Latitude Pengantaran</label>
              <input id="dropoff_lat" v-model="form.dropoff_lat" type="number" step="0.0000001" class="form-input" required />
            </div>

            <div class="form-group">
              <label class="form-label" for="dropoff_lng">Longitude Pengantaran</label>
              <input id="dropoff_lng" v-model="form.dropoff_lng" type="number" step="0.0000001" class="form-input" required />
            </div>

            <div class="form-group full-width">
              <div class="location-header">
                <span class="form-label">Atur titik lewat peta</span>
                <div class="chips" role="group" aria-label="Titik yang diatur di peta">
                  <button type="button" class="chip" :aria-pressed="mapTarget === 'pickup'" @click="mapTarget = 'pickup'">
                    Pengambilan
                  </button>
                  <button type="button" class="chip" :aria-pressed="mapTarget === 'dropoff'" @click="mapTarget = 'dropoff'">
                    Pengantaran
                  </button>
                </div>
              </div>
              <MapPicker
                :lat="form[`${mapTarget}_lat`]"
                :lng="form[`${mapTarget}_lng`]"
                :pin-kind="mapTarget"
                :markers="mapMarkers"
                :label="`Peta titik ${mapTarget === 'pickup' ? 'pengambilan' : 'pengantaran'}`"
                @pick="handleMapPick"
              />
            </div>
          </div>

          <div class="submit-row">
            <button type="submit" class="btn btn-primary" :disabled="submitting">
              {{ submitting ? 'Menyimpan...' : isEditMode ? 'Simpan Perubahan' : 'Buat Pesanan & Cari Freelancer' }}
            </button>
          </div>
        </div>
      </form>

      <aside class="card-panel summary-card">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Ringkasan Harga</h2>
        </div>
        <div class="card-panel-body">
          <div class="summary-line">
            <span class="muted">Kategori</span>
            <strong>{{ selectedCategory?.name || '-' }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Harga minimal</span>
            <strong>{{ formatRupiah(selectedCategory?.min_price ?? 0) }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Anggaran awal</span>
            <strong>{{ form.budget ? formatRupiah(form.budget) : 'Negosiasi' }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Estimasi jarak</span>
            <strong>{{ estimatedDistance }} km</strong>
          </div>

          <div class="total-bar">
            <span>Estimasi Budget</span>
            <strong>{{ form.budget ? formatRupiah(form.budget) : 'Via Nego' }}</strong>
          </div>
          <p class="form-hint" style="margin: 0.65rem 0 0">
            Biaya layanan platform akan otomatis ditambahkan sesuai pengaturan sistem.
          </p>
        </div>
      </aside>
    </div>
  </main>
</template>

<style scoped>
.order-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.location-header {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.45rem;
  align-items: center;
}

.submit-row {
  margin-top: 1.25rem;
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 960px) {
  .order-layout {
    grid-template-columns: 1fr;
  }
}
</style>
