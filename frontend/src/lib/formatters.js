export const ORDER_STATUS_META = {
  open: { label: 'Terbuka', tone: 'info' },
  negotiating: { label: 'Negosiasi', tone: 'warning' },
  in_progress: { label: 'Dikerjakan', tone: 'primary' },
  delivering: { label: 'Diantar', tone: 'accent' },
  completed: { label: 'Selesai', tone: 'success' },
  cancelled: { label: 'Dibatalkan', tone: 'danger' },
}

export const NEGOTIATION_STATUS_META = {
  open: { label: 'Berlangsung', tone: 'warning' },
  agreed: { label: 'Sepakat', tone: 'success' },
  failed: { label: 'Gagal / Ditutup', tone: 'danger' },
}

export function orderStatusLabel(status) {
  return ORDER_STATUS_META[status]?.label || status || '-'
}

export function orderStatusTone(status) {
  return ORDER_STATUS_META[status]?.tone || 'muted'
}

export function negotiationStatusLabel(status) {
  return NEGOTIATION_STATUS_META[status]?.label || status || '-'
}

export function negotiationStatusTone(status) {
  return NEGOTIATION_STATUS_META[status]?.tone || 'muted'
}

export function nextOrderStatus(status) {
  if (status === 'in_progress') {
    return { status: 'delivering', label: 'Mulai Antar' }
  }
  if (status === 'delivering') {
    return { status: 'completed', label: 'Tandai Selesai' }
  }
  return null
}

export function formatRupiah(amount) {
  if (amount === null || amount === undefined || amount === '') {
    return '-'
  }
  const numeric = Number(amount)
  if (Number.isNaN(numeric)) {
    return '-'
  }
  return `Rp${new Intl.NumberFormat('id-ID').format(Math.round(numeric))}`
}

export function formatDateTime(value) {
  if (!value) {
    return '-'
  }
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) {
    return '-'
  }
  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date)
}

export function estimateDistanceKm(lat1, lng1, lat2, lng2) {
  const nums = [lat1, lng1, lat2, lng2].map(Number)
  if (nums.some((n) => Number.isNaN(n))) {
    return 0
  }
  const [aLat, aLng, bLat, bLng] = nums
  const R = 6371
  const dLat = ((bLat - aLat) * Math.PI) / 180
  const dLng = ((bLng - aLng) * Math.PI) / 180
  const sinLat = Math.sin(dLat / 2)
  const sinLng = Math.sin(dLng / 2)
  const a =
    sinLat * sinLat +
    Math.cos((aLat * Math.PI) / 180) * Math.cos((bLat * Math.PI) / 180) * sinLng * sinLng
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(Math.max(0, 1 - a)))
  return Math.round(R * c * 10) / 10
}

export function orderCode(id) {
  return `#TK${String(id).padStart(5, '0')}`
}

export function initials(name) {
  const words = String(name || '').trim().split(/\s+/).filter(Boolean)
  return words.slice(0, 2).map((word) => word[0].toUpperCase()).join('') || '?'
}

export function formatRating(profile) {
  return Number(profile?.rating_count) > 0 ? Number(profile.rating_avg).toFixed(1) : 'Baru'
}
