<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from './AppIcon.vue'
import MapPicker from './MapPicker.vue'
import { errorText } from '../lib/accountApi'

/**
 * CRUD titik lokasi. Dipakai untuk Titik Tersimpan (customer) dan Tempat Umum (admin);
 * keduanya hanya berbeda pada objek api yang dikirim.
 */
const props = defineProps({
  api: { type: Object, required: true },
  title: { type: String, required: true },
  emptyText: { type: String, default: 'Belum ada titik.' },
  namePlaceholder: { type: String, default: 'Contoh: Kos Putri Melati' },
})

const places = ref([])
const loading = ref(true)
const saving = ref(false)
const message = ref('')
const errorMessage = ref('')
const editingId = ref(null)
const form = ref(emptyForm())

// Titik lain di daftar ikut tampil di peta sebagai penanda kecil
const mapMarkers = computed(() =>
  places.value
    .filter((place) => place.id !== editingId.value)
    .map((place) => ({ key: place.id, kind: 'place', lat: place.lat, lng: place.lng, name: place.name, address: place.address, pickable: false })),
)

function emptyForm() {
  return { name: '', address: '', lat: '', lng: '' }
}

async function load() {
  loading.value = true
  try {
    places.value = (await props.api.list())?.data || []
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal memuat titik.')
  } finally {
    loading.value = false
  }
}

function startEdit(place) {
  editingId.value = place.id
  form.value = { name: place.name, address: place.address || '', lat: place.lat, lng: place.lng }
  message.value = ''
  errorMessage.value = ''
}

function resetForm() {
  editingId.value = null
  form.value = emptyForm()
  autoName = ''
}

let autoName = ''

/** Titik dari peta; nama dan alamat diisi bila masih kosong atau masih isian otomatis. */
function handleMapPick(place) {
  form.value.lat = place.lat
  form.value.lng = place.lng
  if (place.name && (!form.value.name || form.value.name === autoName)) {
    form.value.name = place.name
    autoName = place.name
  }
  if (place.address && !form.value.address) {
    form.value.address = place.address.slice(0, 255)
  }
}
async function save() {
  saving.value = true
  message.value = ''
  errorMessage.value = ''
  const payload = { ...form.value, lat: Number(form.value.lat), lng: Number(form.value.lng) }
  try {
    if (editingId.value) {
      await props.api.update(editingId.value, payload)
      message.value = `"${payload.name}" berhasil diperbarui.`
    } else {
      await props.api.create(payload)
      message.value = `"${payload.name}" berhasil ditambahkan.`
    }
    resetForm()
    await load()
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal menyimpan titik.')
  } finally {
    saving.value = false
  }
}

async function remove(place) {
  if (!window.confirm(`Hapus "${place.name}"?`)) return
  message.value = ''
  errorMessage.value = ''
  try {
    await props.api.remove(place.id)
    if (editingId.value === place.id) resetForm()
    places.value = places.value.filter((item) => item.id !== place.id)
    message.value = `"${place.name}" dihapus.`
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal menghapus titik.')
  }
}

onMounted(load)
</script>

<template>
  <div v-if="message" class="alert alert-success">{{ message }}</div>
  <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

  <div class="place-grid">
    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="pin" :size="18" /> {{ title }}</h2>
        <span class="count-pill">{{ places.length }} titik</span>
      </div>
      <div class="card-panel-body flush">
        <div v-if="loading" class="empty-state">Memuat...</div>
        <div v-else-if="places.length === 0" class="empty-state">{{ emptyText }}</div>
        <ul v-else class="place-list">
          <li v-for="place in places" :key="place.id" :class="{ editing: editingId === place.id }">
            <div class="place-pin"><AppIcon name="pin" :size="18" /></div>
            <div class="place-info">
              <b>{{ place.name }}</b>
              <small>{{ place.address || 'Tanpa alamat' }}</small>
              <small class="coords">{{ place.lat }}, {{ place.lng }}</small>
            </div>
            <div class="actions-row">
              <button type="button" class="btn-icon" title="Ubah" aria-label="Ubah" @click="startEdit(place)">
                <AppIcon name="edit" :size="15" />
              </button>
              <button type="button" class="btn-icon danger" title="Hapus" aria-label="Hapus" @click="remove(place)">
                <AppIcon name="trash" :size="15" />
              </button>
            </div>
          </li>
        </ul>
      </div>
    </section>

    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title">
          <AppIcon :name="editingId ? 'edit' : 'plus'" :size="18" /> {{ editingId ? 'Ubah Titik' : 'Tambah Titik' }}
        </h2>
      </div>
      <form class="card-panel-body form-body" @submit.prevent="save">
        <div class="form-group">
          <label class="form-label" for="place-name">Nama tempat</label>
          <input id="place-name" v-model.trim="form.name" class="form-input" :placeholder="namePlaceholder" required />
        </div>
        <div class="form-group">
          <label class="form-label" for="place-address">Alamat (opsional)</label>
          <input id="place-address" v-model.trim="form.address" class="form-input" />
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label" for="place-lat">Latitude</label>
            <input id="place-lat" v-model="form.lat" class="form-input" type="number" step="any" min="-90" max="90" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="place-lng">Longitude</label>
            <input id="place-lng" v-model="form.lng" class="form-input" type="number" step="any" min="-180" max="180" required />
          </div>
        </div>
        <MapPicker
          :lat="form.lat"
          :lng="form.lng"
          :markers="mapMarkers"
          :height="260"
          label="Peta titik lokasi"
          @pick="handleMapPick"
        />
        <div class="actions-row">
          <button type="submit" class="btn btn-primary" :disabled="saving">
            {{ saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Tambah' }}
          </button>
          <button v-if="editingId" type="button" class="btn btn-secondary" @click="resetForm">Batal</button>
        </div>
      </form>
    </section>
  </div>
</template>

<style scoped>
.place-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.form-body {
  display: grid;
  gap: 14px;
}

.form-body > .btn-sm {
  justify-self: start;
}

.place-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.place-list li {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 20px;
  border-bottom: 1px solid var(--line);
}

.place-list li:last-child {
  border-bottom: 0;
}

.place-list li.editing {
  background: var(--soft);
}

.place-pin {
  display: grid;
  place-items: center;
  width: 40px;
  height: 40px;
  flex: none;
  border-radius: 12px;
  background: var(--info-bg);
  color: var(--info);
}

.place-info {
  display: grid;
  flex: 1;
  min-width: 0;
}

.place-info small {
  color: var(--mute);
}

.coords {
  font-size: 11px;
}

@media (max-width: 900px) {
  .place-grid {
    grid-template-columns: 1fr;
  }
}
</style>
