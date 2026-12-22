export const campusPresets = [
  { name: 'Gedung FKI UMS', lat: '-7.5569800', lng: '110.7711000' },
  { name: 'Siti Walidah', lat: '-7.5568000', lng: '110.7709000' },
  { name: 'Perpustakaan Pusat', lat: '-7.5581000', lng: '110.7695000' },
  { name: 'Kantin Kampus 2', lat: '-7.5561200', lng: '110.7720500' },
]

export const findPreset = (name) =>
  campusPresets.find((preset) => preset.name.toLowerCase() === String(name).trim().toLowerCase())

export function emptyOrderForm() {
  return {
    category_id: '',
    description: '',
    pickup_name: '',
    pickup_lat: '-7.5567000',
    pickup_lng: '110.7712000',
    dropoff_name: '',
    dropoff_lat: '-7.5579000',
    dropoff_lng: '110.7720000',
    budget: '',
  }
}

export function applyPreset(form, target, preset) {
  form[`${target}_name`] = preset.name
  form[`${target}_lat`] = preset.lat
  form[`${target}_lng`] = preset.lng
}

export function toOrderPayload(form) {
  return {
    category_id: Number(form.category_id),
    description: form.description.trim(),
    pickup_name: form.pickup_name.trim(),
    pickup_lat: Number(form.pickup_lat),
    pickup_lng: Number(form.pickup_lng),
    dropoff_name: form.dropoff_name.trim(),
    dropoff_lat: Number(form.dropoff_lat),
    dropoff_lng: Number(form.dropoff_lng),
    budget: form.budget === '' ? null : Number(form.budget),
  }
}
