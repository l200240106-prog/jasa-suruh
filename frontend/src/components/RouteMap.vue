<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import AppIcon from './AppIcon.vue'
import { L, createBaseMap, escapeHtml, pinIcon } from '../lib/leafletMap'
import { DEFAULT_CENTER, toLatLng } from '../lib/mapApi'

const props = defineProps({
  order: { type: Object, required: true },
})

const mapElement = ref(null)
let map = null
let routeLayer = null

const pickup = computed(() => toLatLng(props.order.pickup_lat, props.order.pickup_lng))
const dropoff = computed(() => toLatLng(props.order.dropoff_lat, props.order.dropoff_lng))

const mapsUrl = computed(() => {
  const o = props.order
  const query = new URLSearchParams({
    api: '1',
    origin: `${o.pickup_lat},${o.pickup_lng}`,
    destination: `${o.dropoff_lat},${o.dropoff_lng}`,
  })
  return `https://www.google.com/maps/dir/?${query}`
})

function drawRoute() {
  if (!map) return
  routeLayer?.remove()
  routeLayer = L.layerGroup().addTo(map)
  const points = []
  if (pickup.value) {
    points.push([pickup.value.lat, pickup.value.lng])
    L.marker(points.at(-1), { icon: pinIcon('pickup'), title: 'Titik ambil' })
      .bindTooltip(`<b>Ambil:</b> ${escapeHtml(props.order.pickup_name)}`, { permanent: true, direction: 'top', offset: [0, -26] })
      .addTo(routeLayer)
  }
  if (dropoff.value) {
    points.push([dropoff.value.lat, dropoff.value.lng])
    L.marker(points.at(-1), { icon: pinIcon('dropoff'), title: 'Titik antar' })
      .bindTooltip(`<b>Antar:</b> ${escapeHtml(props.order.dropoff_name)}`, { permanent: true, direction: 'top', offset: [0, -26] })
      .addTo(routeLayer)
  }
  if (points.length === 2) {
    L.polyline(points, { color: '#6E4127', weight: 4, dashArray: '2 10', lineCap: 'round' }).addTo(routeLayer)
    map.fitBounds(points, { padding: [48, 48], maxZoom: 17 })
  } else if (points.length === 1) {
    map.setView(points[0], 17)
  }
}

onMounted(() => {
  map = createBaseMap(mapElement.value, pickup.value || DEFAULT_CENTER, 16, { scrollWheelZoom: false })
  drawRoute()
})

onBeforeUnmount(() => {
  map?.remove()
  map = null
})

watch(() => [props.order.pickup_lat, props.order.pickup_lng, props.order.dropoff_lat, props.order.dropoff_lng], drawRoute)
</script>

<template>
  <div>
    <div class="map">
      <div
        ref="mapElement"
        class="map-canvas"
        role="img"
        :aria-label="`Peta rute dari ${order.pickup_name} ke ${order.dropoff_name}, ${order.distance_km} km`"
      />
      <span class="distance">{{ order.distance_km }} km</span>
      <span v-if="order.status === 'delivering'" class="delivering">🛵 Sedang diantar</span>
    </div>
    <a class="maps-link" :href="mapsUrl" target="_blank" rel="noopener">
      <AppIcon name="map" :size="16" />Lihat Rute di Google Maps
    </a>
  </div>
</template>

<style scoped>
.map {
  position: relative;
  overflow: hidden;
  border-radius: 14px;
  background: #f2e6d4;
}

.map-canvas {
  z-index: 0;
  height: 220px;
}

.distance,
.delivering {
  position: absolute;
  z-index: 500;
  padding: 4px 10px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 700;
}

.distance {
  right: 10px;
  bottom: 22px;
  background: var(--brown);
  color: var(--cream);
}

.delivering {
  top: 10px;
  right: 10px;
  border: 2px solid var(--caramel);
  background: #ffffff;
  color: var(--brown);
}

.maps-link {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 10px;
  font-size: 13px;
  font-weight: 700;
  color: var(--brown-2);
}

.maps-link:hover {
  color: var(--brown);
  text-decoration: underline;
}
</style>
