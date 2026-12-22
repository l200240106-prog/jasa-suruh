import { apiRequest } from './ordersApi'

/** Titik tengah bawaan peta: UMS Kampus 1, Pabelan. */
export const DEFAULT_CENTER = { lat: -7.5575, lng: 110.771 }

export const getMapMarkers = (opts) => apiRequest('/map/markers', opts)
export const searchMap = (q, opts = {}) => apiRequest('/map/search', { ...opts, query: { q } })
export const reverseGeocode = (lat, lng, opts = {}) =>
  apiRequest('/map/reverse', { ...opts, query: { lat, lng } })

/**
 * Ubah jawaban /map/markers menjadi daftar penanda untuk MapPicker.
 * Tempat umum dan titik tersimpan bisa diklik untuk dipilih; freelancer hanya ditampilkan.
 */
export function toMarkers(payload, { freelancers = false } = {}) {
  const places = (list, kind) =>
    (list || []).map((place) => ({
      key: `${kind}-${place.id}`,
      kind,
      lat: place.lat,
      lng: place.lng,
      name: place.name,
      address: place.address,
      pickable: true,
    }))

  return [
    ...places(payload?.public_places, 'place'),
    ...places(payload?.saved_places, 'saved'),
    ...(freelancers
      ? (payload?.freelancers || []).map((f) => ({
          key: `freelancer-${f.id}`,
          kind: 'freelancer',
          lat: f.lat,
          lng: f.lng,
          name: f.name,
          address: f.position_name,
          pickable: false,
        }))
      : []),
  ]
}

/** Koordinat valid atau null. */
export function toLatLng(lat, lng) {
  const a = Number(lat)
  const b = Number(lng)
  if (lat === '' || lng === '' || lat === null || lng === null || Number.isNaN(a) || Number.isNaN(b)) return null
  if (a < -90 || a > 90 || b < -180 || b > 180) return null
  return { lat: a, lng: b }
}
