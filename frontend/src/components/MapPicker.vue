<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import { L, createBaseMap, escapeHtml, pinIcon } from '../lib/leafletMap'
import { DEFAULT_CENTER, reverseGeocode, searchMap, toLatLng } from '../lib/mapApi'

/**
 * Peta untuk memilih satu titik: klik peta, seret pin, klik penanda tempat, cari alamat,
 * atau pakai lokasi perangkat.
 *
 * Event `pick` berisi { lat, lng, name, address }. name/address diisi dari tempat yang diklik,
 * hasil pencarian, atau pencarian nama otomatis (reverse geocoding) setelah peta diklik.
 */
const props = defineProps({
  lat: { type: [Number, String], default: null },
  lng: { type: [Number, String], default: null },
  markers: { type: Array, default: () => [] },
  pinKind: { type: String, default: 'selected' },
  height: { type: Number, default: 300 },
  label: { type: String, default: 'Peta pemilihan titik' },
})

const emit = defineEmits(['pick'])

const mapElement = ref(null)
const query = ref('')
const results = ref([])
const searching = ref(false)
const locating = ref(false)
const notice = ref('')

let map = null
let selectedMarker = null
let markerLayer = null
let pickSeq = 0

function round(value) {
  return Number(Number(value).toFixed(7))
}

function placeSelected(point, pan = true) {
  if (!map) return
  if (!point) {
    selectedMarker?.remove()
    selectedMarker = null
    return
  }
  if (!selectedMarker) {
    selectedMarker = L.marker([point.lat, point.lng], {
      icon: pinIcon(props.pinKind),
      draggable: true,
      zIndexOffset: 1000,
      keyboard: true,
      title: 'Titik terpilih, seret untuk memindahkan',
    }).addTo(map)
    selectedMarker.on('dragend', () => {
      const { lat, lng } = selectedMarker.getLatLng()
      pickCoordinate(lat, lng)
    })
  } else {
    selectedMarker.setLatLng([point.lat, point.lng])
    selectedMarker.setIcon(pinIcon(props.pinKind))
  }
  if (pan) map.panTo([point.lat, point.lng])
}

function drawMarkers() {
  if (!map) return
  markerLayer?.remove()
  markerLayer = L.layerGroup().addTo(map)
  for (const item of props.markers) {
    const point = toLatLng(item.lat, item.lng)
    if (!point) continue
    const marker = L.marker([point.lat, point.lng], { icon: pinIcon(item.kind), title: item.name })
    const hint = item.pickable ? '<br><small>Klik untuk memilih titik ini</small>' : ''
    marker.bindTooltip(`<b>${escapeHtml(item.name)}</b>${item.address ? `<br>${escapeHtml(item.address)}` : ''}${hint}`)
    if (item.pickable) {
      marker.on('click', () => choose({ lat: point.lat, lng: point.lng, name: item.name, address: item.address || '' }))
    }
    marker.addTo(markerLayer)
  }
}

function choose(place) {
  pickSeq++
  const point = { lat: round(place.lat), lng: round(place.lng) }
  placeSelected(point)
  map?.setView([point.lat, point.lng], Math.max(map.getZoom(), 17))
  emit('pick', { ...point, name: place.name || '', address: place.address || '' })
}

/** Titik bebas: kirim koordinat dulu, lalu nama tempatnya bila berhasil ditemukan. */
async function pickCoordinate(lat, lng) {
  const seq = ++pickSeq
  const point = { lat: round(lat), lng: round(lng) }
  placeSelected(point, false)
  emit('pick', { ...point, name: '', address: '' })
  try {
    const res = await reverseGeocode(point.lat, point.lng)
    if (seq === pickSeq && res?.data) {
      emit('pick', { ...point, name: res.data.name, address: res.data.address })
    }
  } catch {
    // nama tempat hanya pelengkap; koordinat sudah terkirim
  }
}

async function runSearch() {
  const q = query.value.trim()
  if (q.length < 3) {
    notice.value = 'Ketik minimal 3 huruf.'
    return
  }
  searching.value = true
  notice.value = ''
  try {
    results.value = (await searchMap(q))?.data || []
    if (results.value.length === 0) notice.value = 'Tempat tidak ditemukan. Coba kata lain atau klik langsung di peta.'
  } catch (error) {
    results.value = []
    notice.value = error instanceof Error ? error.message : 'Pencarian gagal.'
  } finally {
    searching.value = false
  }
}

function chooseResult(result) {
  results.value = []
  query.value = result.name
  choose(result)
}

function useMyLocation() {
  if (!navigator.geolocation) {
    notice.value = 'Browser ini tidak mendukung lokasi.'
    return
  }
  locating.value = true
  notice.value = ''
  navigator.geolocation.getCurrentPosition(
    ({ coords }) => {
      locating.value = false
      map?.setView([coords.latitude, coords.longitude], 17)
      pickCoordinate(coords.latitude, coords.longitude)
    },
    () => {
      locating.value = false
      notice.value = 'Lokasi tidak bisa dibaca. Klik titik di peta saja.'
    },
    { enableHighAccuracy: true, timeout: 10000 },
  )
}

onMounted(() => {
  const start = toLatLng(props.lat, props.lng)
  map = createBaseMap(mapElement.value, start || DEFAULT_CENTER, start ? 17 : 16)
  map.on('click', (event) => pickCoordinate(event.latlng.lat, event.latlng.lng))
  drawMarkers()
  placeSelected(start, false)
})

onBeforeUnmount(() => {
  map?.remove()
  map = null
})

watch(
  () => [props.lat, props.lng],
  () => placeSelected(toLatLng(props.lat, props.lng)),
)
watch(() => props.markers, drawMarkers, { deep: true })
watch(() => props.pinKind, () => placeSelected(toLatLng(props.lat, props.lng)))
</script>

<template>
  <div class="map-picker">
    <div class="map-tools">
      <form class="map-search" role="search" @submit.prevent="runSearch">
        <input v-model="query" type="search" class="form-input" placeholder="Cari tempat, mis. Stasiun Purwosari" aria-label="Cari tempat di peta" />
        <button type="submit" class="btn btn-secondary btn-sm" :disabled="searching">
          {{ searching ? 'Mencari...' : 'Cari' }}
        </button>
      </form>
      <button type="button" class="btn btn-secondary btn-sm" :disabled="locating" @click="useMyLocation">
        <AppIcon name="locate" :size="16" /> {{ locating ? 'Membaca...' : 'Lokasi saya' }}
      </button>
    </div>

    <ul v-if="results.length" class="map-results">
      <li v-for="result in results" :key="`${result.lat},${result.lng}`">
        <button type="button" @click="chooseResult(result)">
          <b>{{ result.name }}</b>
          <small>{{ result.address }}</small>
        </button>
      </li>
    </ul>
    <p v-if="notice" class="form-hint">{{ notice }}</p>

    <div ref="mapElement" class="map-canvas" :style="{ height: `${height}px` }" role="application" :aria-label="label" />
    <p class="form-hint">Klik peta atau seret pin untuk memindahkan titik. Penanda kecil: oranye tempat umum, hijau titik tersimpanmu, ungu freelancer lain.</p>
  </div>
</template>

<style scoped>
.map-picker {
  display: grid;
  gap: 8px;
}

.map-tools {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.map-search {
  display: flex;
  flex: 1;
  min-width: 220px;
  gap: 8px;
}

.map-search .form-input {
  flex: 1;
}

.map-results {
  display: grid;
  margin: 0;
  padding: 4px;
  list-style: none;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--card);
}

.map-results button {
  display: grid;
  width: 100%;
  padding: 8px 10px;
  border: 0;
  border-radius: 8px;
  background: none;
  text-align: left;
}

.map-results button:hover {
  background: var(--soft);
}

.map-results small {
  color: var(--mute);
}

.map-canvas {
  z-index: 0;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--soft);
}
</style>
