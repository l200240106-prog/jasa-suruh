<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import MapPicker from '../components/MapPicker.vue'
import { useSession } from '../composables/useSession'
import { errorText, updateAvailability } from '../lib/accountApi'
import { getMapMarkers, toMarkers } from '../lib/mapApi'

const { currentUser, refreshSession } = useSession()

const markers = ref([])
const position = ref({ position_name: '', lat: null, lng: null })
const saving = ref(false)
const message = ref('')
const errorMessage = ref('')

const profile = computed(() => currentUser.value?.freelancer || null)
const isAvailable = computed(() => Boolean(profile.value?.is_available))
const hasPosition = computed(() => position.value.lat !== null && position.value.lng !== null && position.value.position_name)

onMounted(async () => {
  const p = profile.value
  if (p?.lat !== null && p?.lat !== undefined) {
    position.value = { position_name: p.position_name || '', lat: p.lat, lng: p.lng }
  }
  try {
    // Freelancer lain yang sedang siap ikut tampil supaya terlihat sebarannya
    markers.value = toMarkers(await getMapMarkers(), { freelancers: true })
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal memuat daftar tempat.')
  }
})

/** Titik dari peta; nama posisi diisi bila masih kosong atau masih isian otomatis. */
let autoName = ''
function handleMapPick(place) {
  const current = position.value.position_name
  const name = place.name && (!current || current === autoName) ? place.name : current
  if (name === place.name) autoName = place.name
  position.value = { position_name: name, lat: place.lat, lng: place.lng }
}

async function save(available) {
  saving.value = true
  message.value = ''
  errorMessage.value = ''
  try {
    await updateAvailability({ is_available: available, ...position.value })
    await refreshSession()
    message.value = available ? 'Kamu sekarang Siap Disuruh.' : 'Status Siap Disuruh dimatikan.'
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal menyimpan status.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Status Siap Disuruh</h1>
        <p class="page-subtitle">Hanya freelancer yang aktif muncul di rekomendasi customer.</p>
      </div>
    </div>

    <div v-if="message" class="alert alert-success">{{ message }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <section class="card-panel status-card" :class="{ on: isAvailable }">
      <div class="status-icon"><AppIcon name="power" :size="30" /></div>
      <div class="status-copy">
        <b>{{ isAvailable ? 'Siap Disuruh' : 'Sedang Istirahat' }}</b>
        <span v-if="isAvailable && profile?.position_name">Posisi: {{ profile.position_name }}</span>
        <span v-else>Nyalakan saat kamu punya waktu luang di sekitar kampus.</span>
      </div>
      <button
        type="button"
        class="btn"
        :class="isAvailable ? 'btn-secondary' : 'btn-success'"
        :disabled="saving || (!isAvailable && !hasPosition)"
        @click="save(!isAvailable)"
      >
        {{ saving ? 'Menyimpan...' : isAvailable ? 'Matikan' : 'Nyalakan' }}
      </button>
    </section>

    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="pin" :size="18" /> Posisi Saat Ini</h2>
      </div>
      <div class="card-panel-body position-body">
        <div class="form-group">
          <label class="form-label" for="pos-name">Nama posisi</label>
          <input id="pos-name" v-model.trim="position.position_name" class="form-input" placeholder="Contoh: Gedung J Kampus 2" />
          <span v-if="position.lat !== null" class="form-hint">Koordinat: {{ position.lat }}, {{ position.lng }}</span>
          <span v-else class="form-hint">Pilih posisimu di peta: klik, cari tempat, atau pakai lokasi perangkat.</span>
        </div>

        <MapPicker
          :lat="position.lat"
          :lng="position.lng"
          :markers="markers"
          label="Peta posisi freelancer"
          @pick="handleMapPick"
        />

        <button
          v-if="isAvailable"
          type="button"
          class="btn btn-primary"
          :disabled="saving || !hasPosition"
          @click="save(true)"
        >
          Perbarui Posisi
        </button>
      </div>
    </section>
  </main>
</template>

<style scoped>
.status-card {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 18px;
  padding: 22px;
}

.status-icon {
  display: grid;
  place-items: center;
  width: 64px;
  height: 64px;
  border-radius: 20px;
  background: var(--soft);
  color: var(--mute);
}

.status-card.on .status-icon {
  background: var(--ok-bg);
  color: var(--ok);
}

.status-copy {
  display: grid;
  flex: 1;
  gap: 2px;
}

.status-copy b {
  font-size: 20px;
  color: var(--brown);
}

.status-copy span {
  color: var(--mute);
}

.position-body {
  display: grid;
  gap: 16px;
}
</style>
