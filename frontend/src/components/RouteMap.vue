<script setup>
import { computed } from 'vue'
import AppIcon from './AppIcon.vue'

const props = defineProps({
  order: { type: Object, required: true },
})

const shorten = (text) => {
  const value = text || '-'
  return value.length > 20 ? `${value.slice(0, 19)}…` : value
}
const labelWidth = (text) => text.length * 6.6 + 16

const pickup = computed(() => shorten(props.order.pickup_name))
const dropoff = computed(() => shorten(props.order.dropoff_name))
const pickupWidth = computed(() => labelWidth(pickup.value))
const dropoffWidth = computed(() => labelWidth(dropoff.value))
// Label tujuan berpusat di titiknya, tetapi tidak boleh keluar dari peta
const dropoffX = computed(() => Math.min(330 - dropoffWidth.value / 2, 402 - dropoffWidth.value))

const mapsUrl = computed(() => {
  const o = props.order
  const query = new URLSearchParams({
    api: '1',
    origin: `${o.pickup_lat},${o.pickup_lng}`,
    destination: `${o.dropoff_lat},${o.dropoff_lng}`,
  })
  return `https://www.google.com/maps/dir/?${query}`
})
</script>

<template>
  <div>
    <div class="map">
      <svg
        viewBox="0 0 410 166"
        role="img"
        :aria-label="`Ilustrasi rute dari ${order.pickup_name} ke ${order.dropoff_name}, ${order.distance_km} km`"
      >
        <rect width="410" height="166" fill="#F2E6D4" />
        <g fill="#E7D5BC">
          <rect x="20" y="16" width="90" height="50" rx="8" />
          <rect x="130" y="16" width="70" height="50" rx="8" />
          <rect x="290" y="16" width="100" height="40" rx="8" />
          <rect x="20" y="96" width="60" height="54" rx="8" />
          <rect x="230" y="100" width="70" height="50" rx="8" />
          <rect x="320" y="80" width="70" height="70" rx="8" />
        </g>
        <rect x="210" y="6" width="56" height="70" rx="10" fill="#D7E6C8" />
        <path d="M0 80h410M120 0v166M280 0v166" stroke="#fff" stroke-width="10" fill="none" />
        <path
          d="M60 130C60 80 120 82 170 82S280 70 330 40"
          stroke="#6E4127"
          stroke-width="4"
          fill="none"
          stroke-dasharray="2 8"
          stroke-linecap="round"
        />
        <circle cx="60" cy="130" r="9" fill="#E0A458" stroke="#fff" stroke-width="3" />
        <g transform="translate(330 40)">
          <circle r="12" fill="#6E4127" stroke="#fff" stroke-width="3" />
          <path d="M-4 1l3 3 6-7" stroke="#FFF6EA" stroke-width="2.4" fill="none" />
        </g>
        <g v-if="order.status === 'delivering'" transform="translate(190 80)">
          <circle r="14" fill="#fff" stroke="#E0A458" stroke-width="3" />
          <text y="5" text-anchor="middle" font-size="14">🛵</text>
        </g>
        <g font-size="11" font-weight="700" fill="#2B1B12" text-anchor="middle">
          <rect x="74" y="122" :width="pickupWidth" height="20" rx="6" fill="#fff" />
          <text :x="74 + pickupWidth / 2" y="136">{{ pickup }}</text>
          <rect :x="dropoffX" y="56" :width="dropoffWidth" height="20" rx="6" fill="#fff" />
          <text :x="dropoffX + dropoffWidth / 2" y="70">{{ dropoff }}</text>
          <rect x="166" y="98" width="48" height="18" rx="6" fill="#6E4127" />
          <text x="190" y="111" fill="#FFF6EA">{{ order.distance_km }} km</text>
        </g>
      </svg>
    </div>
    <a class="maps-link" :href="mapsUrl" target="_blank" rel="noopener">
      <AppIcon name="map" :size="16" />Lihat Rute di Google Maps
    </a>
  </div>
</template>

<style scoped>
.map {
  overflow: hidden;
  border-radius: 14px;
  background: #f2e6d4;
}

.map svg {
  display: block;
  width: 100%;
  height: auto;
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
