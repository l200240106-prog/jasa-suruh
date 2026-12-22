import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

/** Peta dasar OpenStreetMap dengan atribusi yang diwajibkan. */
export function createBaseMap(element, center, zoom = 16, options = {}) {
  const map = L.map(element, { zoomControl: true, ...options }).setView([center.lat, center.lng], zoom)
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map)
  // Peta di dalam grid/kartu sering diukur sebelum ukurannya final
  setTimeout(() => map.invalidateSize(), 120)
  return map
}

/**
 * Penanda bergaya Taskora. kind: selected, place, saved, freelancer, pickup, dropoff.
 * Memakai divIcon agar tidak bergantung pada gambar ikon bawaan Leaflet.
 */
export function pinIcon(kind = 'selected', label = '') {
  return L.divIcon({
    className: 'tk-pin-wrap',
    html: `<span class="tk-pin tk-pin-${kind}">${label}</span>`,
    iconSize: [30, 30],
    iconAnchor: [15, 30],
    popupAnchor: [0, -28],
  })
}

export function escapeHtml(text) {
  return String(text ?? '').replace(/[&<>"']/g, (ch) => `&#${ch.charCodeAt(0)};`)
}

export { L }
