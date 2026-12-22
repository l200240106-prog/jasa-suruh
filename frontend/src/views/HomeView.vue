<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import courierImage from '../assets/courier.webp'
import AppIcon from '../components/AppIcon.vue'
import OrderSteps from '../components/OrderSteps.vue'
import RouteMap from '../components/RouteMap.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useSession } from '../composables/useSession'
import { createOrder, getCategories, getFreelancers, getOrder, listOrders } from '../lib/ordersApi'
import { applyPreset, campusPresets, emptyOrderForm, findPreset, toOrderPayload } from '../lib/orderForm'
import {
  estimateDistanceKm,
  formatRating,
  formatRupiah,
  initials,
  orderCode,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const router = useRouter()
const { currentUser } = useSession()

const categories = ref([])
const orders = ref([])
const ordersTotal = ref(0)
const trackedOrder = ref(null)
const freelancers = ref([])
const loading = ref(true)
const needsLogin = ref(false)
const loadError = ref('')

const form = ref(emptyOrderForm())
const formElement = ref(null)
const submitting = ref(false)
const formError = ref('')

const ACTIVE_STATUSES = ['delivering', 'in_progress', 'negotiating', 'open']

const activeOrders = computed(() => orders.value.filter((order) => ACTIVE_STATUSES.includes(order.status)))
const recentOrders = computed(() => orders.value.slice(0, 5))
const recommended = computed(() => freelancers.value.slice(0, 3))
const readyCount = computed(() => freelancers.value.filter((item) => item.is_available && !item.is_full).length)
const firstName = computed(() => currentUser.value?.name?.trim().split(/\s+/)[0] || '')

const selectedCategory = computed(() =>
  categories.value.find((item) => String(item.id) === String(form.value.category_id)),
)

const pickupPreset = computed(() => findPreset(form.value.pickup_name))
const dropoffPreset = computed(() => findPreset(form.value.dropoff_name))

// Koordinat hanya pasti untuk titik kampus. Lokasi lain dilengkapi di formulir penuh.
const needsCoordinates = computed(
  () =>
    Boolean(form.value.pickup_name.trim() && !pickupPreset.value) ||
    Boolean(form.value.dropoff_name.trim() && !dropoffPreset.value),
)

const budgetText = computed({
  get: () => (form.value.budget ? formatRupiah(form.value.budget) : ''),
  set: (value) => {
    form.value.budget = value.replace(/\D/g, '')
  },
})

const draftDistance = computed(() => {
  if (!pickupPreset.value || !dropoffPreset.value) return null
  return estimateDistanceKm(
    pickupPreset.value.lat,
    pickupPreset.value.lng,
    dropoffPreset.value.lat,
    dropoffPreset.value.lng,
  )
})

const trackedNegotiation = computed(() => {
  const list = trackedOrder.value?.negotiations || []
  return (
    list.find((item) => item.status === 'agreed') || list.find((item) => item.status === 'open') || null
  )
})

const trackedFreelancer = computed(
  () => trackedOrder.value?.freelancer_profile || trackedNegotiation.value?.freelancer_profile || null,
)

const trackedPrice = computed(() => {
  const order = trackedOrder.value
  if (!order) return null
  return order.agreed_price ?? trackedNegotiation.value?.last_offer ?? order.budget
})

// Pesanan yang masih bisa dinegosiasikan dengan freelancer rekomendasi
const negotiableOrder = computed(() =>
  activeOrders.value.find((order) => ['open', 'negotiating'].includes(order.status)),
)

const categoryIcons = [
  [/berkas|dokumen/i, 'doc'],
  [/print|fotokopi|cetak/i, 'print'],
  [/antre|antri/i, 'clock'],
  [/antar|kirim/i, 'box'],
  [/beli|belanja/i, 'cart'],
  [/desain|design|edit/i, 'palette'],
  [/les|tutor/i, 'cap'],
  [/pindah|bersih|kos/i, 'house'],
]
const iconFor = (name) => categoryIcons.find(([pattern]) => pattern.test(name))?.[1] || 'bag'

function goToForm() {
  formElement.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function pickCategory(category) {
  form.value.category_id = String(category.id)
  goToForm()
}

async function loadHome() {
  loading.value = true
  loadError.value = ''
  needsLogin.value = false

  const [categoryRes, orderRes, freelancerRes] = await Promise.allSettled([
    getCategories(),
    listOrders({ per_page: 100 }),
    getFreelancers(),
  ])

  if (categoryRes.status === 'fulfilled') categories.value = categoryRes.value?.data || []
  if (freelancerRes.status === 'fulfilled') freelancers.value = freelancerRes.value?.data || []
  if (orderRes.status === 'fulfilled') {
    orders.value = orderRes.value?.data || []
    ordersTotal.value = orderRes.value?.total ?? orders.value.length
  }

  const failures = [categoryRes, orderRes, freelancerRes].filter((res) => res.status === 'rejected')
  needsLogin.value = failures.some((res) => res.reason?.status === 401)
  if (failures.some((res) => res.reason?.status !== 401)) {
    loadError.value = 'Sebagian data belum bisa dimuat. Pastikan server API menyala, lalu coba lagi.'
  }

  const candidate = ACTIVE_STATUSES.map((status) =>
    activeOrders.value.find((order) => order.status === status),
  ).find(Boolean)
  if (candidate) {
    const detail = await getOrder(candidate.id).catch(() => null)
    trackedOrder.value = detail?.data || candidate
  } else {
    trackedOrder.value = null
  }

  loading.value = false
}

async function handleSubmit() {
  formError.value = ''

  if (needsCoordinates.value) {
    const { category_id, description, budget, pickup_name, dropoff_name } = form.value
    router.push({
      path: '/pesan',
      query: { category_id, description, budget, pickup_name, dropoff_name },
    })
    return
  }

  applyPreset(form.value, 'pickup', pickupPreset.value)
  applyPreset(form.value, 'dropoff', dropoffPreset.value)
  submitting.value = true
  try {
    const res = await createOrder(toOrderPayload(form.value))
    router.push(res?.data?.id ? `/pesanan/${res.data.id}/rekomendasi` : '/pesanan')
  } catch (error) {
    formError.value = error instanceof Error ? error.message : 'Gagal membuat pesanan.'
  } finally {
    submitting.value = false
  }
}

onMounted(loadHome)
</script>

<template>
  <main class="page-container">
    <div v-if="loadError" class="alert alert-error" role="alert">
      {{ loadError }}
      <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="loadHome">
        {{ loading ? 'Memuat...' : 'Coba lagi' }}
      </button>
    </div>

    <!-- Baris 1: hero dan pelacakan -->
    <section class="row r1">
      <div class="hero">
        <div>
          <div class="card headline">
            <h1>Ada yang bisa dibantu<br />apa hari ini?</h1>
            <p>Dibantu sesama mahasiswa, cepat &amp; terpercaya.</p>
            <span class="location"><AppIcon name="pin" :size="18" />Kampus UMS Pabelan</span>
          </div>
          <div v-if="categories.length" class="cats">
            <button
              v-for="category in categories"
              :key="category.id"
              type="button"
              class="cat"
              :aria-pressed="String(category.id) === form.category_id"
              @click="pickCategory(category)"
            >
              <AppIcon :name="iconFor(category.name)" :size="26" :stroke="1.8" />
              {{ category.name }}
            </button>
          </div>
        </div>

        <div class="art">
          <span v-if="readyCount" class="pill top"><i />{{ readyCount }} freelancer siap</span>
          <img
            :src="courierImage"
            width="900"
            height="588"
            alt="Kurir mahasiswa mengendarai skuter cokelat dengan tas antar di depan gedung kampus"
          />
          <span class="pill bottom"><AppIcon name="chat" :size="14" />Harga bisa dinego</span>
        </div>
      </div>

      <article class="card track">
        <template v-if="trackedOrder">
          <div class="head">
            <h2>Pelacakan Pesanan · {{ orderCode(trackedOrder.id) }}</h2>
            <RouterLink :to="`/pesanan/${trackedOrder.id}`" class="card-link">Detail</RouterLink>
          </div>
          <StatusBadge
            class="track-status"
            :label="orderStatusLabel(trackedOrder.status)"
            :tone="orderStatusTone(trackedOrder.status)"
          />
          <RouteMap :order="trackedOrder" />
          <OrderSteps :status="trackedOrder.status" />
          <div v-if="trackedFreelancer" class="worker">
            <div class="avatar">{{ initials(trackedFreelancer.user?.name) }}</div>
            <div>
              <b>{{ trackedFreelancer.user?.name || 'Freelancer' }}</b>
              <small>★ {{ formatRating(trackedFreelancer) }} · {{ trackedFreelancer.completed_count }} job selesai</small>
            </div>
            <div class="worker-price">
              <small>{{ trackedOrder.agreed_price ? 'Harga terkunci' : 'Tawaran' }}</small>
              <b>{{ formatRupiah(trackedPrice) }}</b>
            </div>
            <RouterLink
              v-if="trackedNegotiation"
              :to="`/nego/${trackedNegotiation.id}`"
              class="btn btn-primary btn-sm"
            >
              Chat
            </RouterLink>
          </div>
          <RouterLink v-else :to="`/pesanan/${trackedOrder.id}`" class="btn btn-primary btn-block">
            Pilih Freelancer
          </RouterLink>
        </template>

        <template v-else>
          <div class="head"><h2>Pelacakan Pesanan</h2></div>
          <div class="track-empty">
            <AppIcon name="box" :size="36" :stroke="1.6" />
            <p v-if="loading">Memuat pesanan...</p>
            <p v-else-if="needsLogin">Masuk dulu untuk melihat pesanan yang sedang berjalan.</p>
            <p v-else-if="loadError">Data pesanan belum bisa dimuat.</p>
            <p v-else>Belum ada pesanan aktif. Pesanan yang sedang berjalan akan tampil di sini.</p>
            <button type="button" class="btn btn-secondary btn-sm" @click="goToForm">Buat Pesanan</button>
          </div>
        </template>
      </article>
    </section>

    <!-- Baris 2: formulir, rekomendasi, harga -->
    <section class="row r2">
      <form ref="formElement" class="card order-form" @submit.prevent="handleSubmit">
        <div class="head"><h2>Buat Pesanan</h2></div>
        <div v-if="formError" class="alert alert-error form-alert" role="alert">{{ formError }}</div>
        <div class="form-grid">
          <div class="form-col">
            <div class="form-group">
              <label class="form-label" for="home_category">Kategori jasa <span class="req">*</span></label>
              <select id="home_category" v-model="form.category_id" class="form-select" required>
                <option value="" disabled>Pilih kategori</option>
                <option v-for="category in categories" :key="category.id" :value="String(category.id)">
                  {{ category.name }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="home_description">Deskripsi <span class="req">*</span></label>
              <textarea
                id="home_description"
                v-model="form.description"
                class="form-textarea"
                required
                minlength="5"
                placeholder="Contoh: titip beli 2 air mineral dan roti"
              />
              <span v-if="selectedCategory" class="form-hint">
                Harga minimal kategori ini {{ formatRupiah(selectedCategory.min_price) }}
              </span>
            </div>
            <div class="form-group">
              <label class="form-label" for="home_budget">Anggaran</label>
              <input
                id="home_budget"
                v-model.lazy="budgetText"
                class="form-input"
                inputmode="numeric"
                placeholder="Kosongkan untuk nego"
              />
            </div>
          </div>

          <div class="form-col">
            <div v-for="target in ['pickup', 'dropoff']" :key="target" class="form-group">
              <label class="form-label" :for="`home_${target}`">
                {{ target === 'pickup' ? 'Titik pengambilan' : 'Titik pengantaran' }}
                <span class="req">*</span>
              </label>
              <input :id="`home_${target}`" v-model="form[`${target}_name`]" class="form-input" required />
              <div class="chips">
                <button
                  v-for="preset in campusPresets"
                  :key="preset.name"
                  type="button"
                  class="chip"
                  :aria-pressed="form[`${target}_name`] === preset.name"
                  @click="applyPreset(form, target, preset)"
                >
                  {{ preset.name }}
                </button>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block" :disabled="submitting">
              <template v-if="submitting">Menyimpan...</template>
              <template v-else-if="needsCoordinates">Lanjut Atur Koordinat</template>
              <template v-else>Buat Pesanan &amp; Cari Freelancer</template>
            </button>
            <span v-if="needsCoordinates" class="form-hint">
              Lokasi di luar daftar perlu koordinat. Isianmu ikut terbawa ke formulir lengkap.
            </span>
          </div>
        </div>
      </form>

      <article class="card">
        <div class="head"><h2>Rekomendasi Freelancer</h2></div>
        <p class="note">Diprioritaskan yang masih sepi job</p>
        <div v-if="recommended.length" class="workers">
          <div v-for="item in recommended" :key="item.id" class="worker-card">
            <div class="avatar">{{ initials(item.user?.name) }}</div>
            <span class="ready" :class="{ off: !item.is_available || item.is_full }">
              {{ !item.is_available ? 'Istirahat' : item.is_full ? 'Job penuh' : 'Siap disuruh' }}
            </span>
            <RouterLink :to="`/profil-freelancer/${item.id}`" class="worker-name-link">
              <b>{{ item.user?.name }}</b>
            </RouterLink>
            <small>★ {{ formatRating(item) }} · {{ item.monthly_jobs_count }} job/bln</small>
            <small v-if="item.position_name" class="position">{{ item.position_name }}</small>
            <RouterLink
              v-if="negotiableOrder && !item.is_full"
              :to="{ path: `/pesanan/${negotiableOrder.id}`, query: { freelancer: item.id } }"
              class="btn btn-secondary"
            >
              Ajak Nego
            </RouterLink>
            <button v-else type="button" class="btn btn-secondary" :disabled="item.is_full" @click="goToForm">{{ item.is_full ? 'Penuh' : 'Pesan Dulu' }}</button>
          </div>
        </div>
        <p v-else class="empty-state">
          <template v-if="loading">Memuat freelancer...</template>
          <template v-else-if="needsLogin">Masuk dulu untuk melihat freelancer yang siap membantu.</template>
          <template v-else-if="loadError">Data freelancer belum bisa dimuat.</template>
          <template v-else>Belum ada freelancer yang tersedia.</template>
        </p>
      </article>

      <aside class="card price">
        <h2>Ringkasan Harga</h2>
        <template v-if="trackedOrder && !form.budget">
          <p class="price-source">Pesanan {{ orderCode(trackedOrder.id) }}</p>
          <div class="summary-line">
            <span class="muted">Anggaran awal</span><strong>{{ formatRupiah(trackedOrder.budget) }}</strong>
          </div>
          <div v-if="trackedNegotiation?.last_offer" class="summary-line">
            <span class="muted">Tawaran terakhir</span>
            <strong>{{ formatRupiah(trackedNegotiation.last_offer) }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Harga disepakati</span>
            <strong>{{ trackedOrder.agreed_price ? formatRupiah(trackedOrder.agreed_price) : 'Belum' }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Biaya layanan</span><strong>{{ formatRupiah(trackedOrder.platform_fee) }}</strong>
          </div>
          <div class="total-bar">
            <span>{{ trackedOrder.agreed_price ? 'Total' : 'Perkiraan' }}</span>
            <strong>
              {{ trackedPrice === null ? '-' : formatRupiah(Number(trackedPrice) + Number(trackedOrder.platform_fee || 0)) }}
            </strong>
          </div>
        </template>
        <template v-else>
          <p class="price-source">Pesanan baru</p>
          <div class="summary-line">
            <span class="muted">Kategori</span><strong>{{ selectedCategory?.name || '-' }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Harga minimal</span><strong>{{ formatRupiah(selectedCategory?.min_price) }}</strong>
          </div>
          <div class="summary-line">
            <span class="muted">Estimasi jarak</span>
            <strong>{{ draftDistance === null ? '-' : `${draftDistance} km` }}</strong>
          </div>
          <div class="total-bar">
            <span>Anggaran</span><strong>{{ form.budget ? formatRupiah(form.budget) : 'Via nego' }}</strong>
          </div>
          <p class="price-note">Biaya layanan ditambahkan saat pesanan dibuat.</p>
        </template>
        <p class="price-note">Belum termasuk uang belanja barang titipan.</p>
      </aside>
    </section>

    <!-- Baris 3: pesanan terbaru dan sapaan -->
    <section class="row r3">
      <article class="card">
        <div class="head">
          <h2>Pesanan Terbaru</h2>
          <RouterLink to="/pesanan" class="card-link">Lihat Semua →</RouterLink>
        </div>
        <div v-if="recentOrders.length" class="table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>ID</th><th>Kategori</th><th>Freelancer</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <tr v-for="order in recentOrders" :key="order.id">
                <td data-l="ID" class="id-cell">{{ orderCode(order.id) }}</td>
                <td data-l="Kategori">{{ order.category?.name }}</td>
                <td data-l="Freelancer">{{ order.freelancer_profile?.user?.name || '—' }}</td>
                <td data-l="Status">
                  <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
                </td>
                <td data-l="Aksi">
                  <RouterLink
                    v-if="order.status === 'completed' && !order.review"
                    :to="`/pesanan/${order.id}/ulasan`"
                    class="btn btn-primary btn-sm"
                  >
                    Beri Ulasan
                  </RouterLink>
                  <RouterLink v-else :to="`/pesanan/${order.id}`" class="btn btn-secondary btn-sm">Lihat</RouterLink>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="empty-state">
          <template v-if="loading">Memuat pesanan...</template>
          <template v-else-if="needsLogin">Masuk dulu untuk melihat pesananmu.</template>
          <template v-else-if="loadError">Data pesanan belum bisa dimuat.</template>
          <template v-else>Belum ada pesanan. Buat yang pertama lewat formulir di atas.</template>
        </p>
      </article>

      <article class="card hello">
        <div>
          <h2>Halo{{ firstName ? `, ${firstName}` : '' }} 👋</h2>
          <p>Mau coba cari penghasilan tambahan? Jadi freelancer di Taskora.</p>
          <div v-if="currentUser" class="hello-stats">
            <div><b>{{ ordersTotal }}</b><span>Total Pesanan</span></div>
            <div><b>{{ activeOrders.length }}</b><span>Pesanan Aktif</span></div>
          </div>
        </div>
        <div>
          <img :src="courierImage" width="900" height="588" alt="" />
          <RouterLink to="/freelancer" class="btn btn-caramel btn-block">Mode Freelancer</RouterLink>
        </div>
      </article>
    </section>
  </main>
</template>

<style scoped>
.row {
  display: grid;
  gap: 20px;
}

.r1 {
  grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
}

.r2 {
  grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr) minmax(0, 0.72fr);
}

.r3 {
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
}

.head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 12px;
}

.head h2,
.price h2 {
  font-size: 17px;
  font-weight: 800;
}

.card-link {
  flex: none;
}

/* Hero */
.hero {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
  gap: 16px;
  align-items: start;
}

.headline {
  padding: 28px 30px;
  background: linear-gradient(135deg, #ffffff 0%, #fff8ee 100%);
}

.headline h1 {
  font-size: clamp(30px, 3.2vw, 46px);
  font-weight: 800;
  letter-spacing: -0.03em;
  color: var(--brown);
}

.headline p {
  margin: 10px 0 16px;
  font-weight: 500;
  color: var(--brown-2);
}

.location {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 44px;
  padding: 9px 14px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--card);
  font-weight: 700;
}

/* Empat kategori di baris pertama, sisanya tiga per baris seperti desain */
.cats {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  gap: 12px;
  margin-top: 14px;
}

.cat {
  grid-column: span 4;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 96px;
  padding: 14px 8px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--card);
  box-shadow: var(--sh);
  font-size: 13px;
  font-weight: 600;
  line-height: 1.3;
  transition: transform 0.15s, border-color 0.15s;
}

.cat:nth-child(-n + 4) {
  grid-column: span 3;
}

.cat svg {
  color: var(--brown);
}

.cat:hover {
  transform: translateY(-2px);
  border-color: var(--caramel);
}

.cat[aria-pressed='true'] {
  border-color: var(--brown);
  background: var(--cream);
}

.art {
  position: relative;
  align-self: center;
}

.art::before {
  content: '';
  position: absolute;
  inset: 8% 2% 10% 8%;
  background: radial-gradient(closest-side, #f3d9b6, rgba(243, 217, 182, 0));
}

.art img {
  position: relative;
  display: block;
  width: 100%;
  height: auto;
  filter: drop-shadow(0 18px 22px rgba(80, 45, 20, 0.18));
}

.pill {
  position: absolute;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 7px 12px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--card);
  box-shadow: var(--sh);
  font-size: 12px;
  font-weight: 700;
}

.pill.top {
  top: 6%;
  left: 0;
}

.pill.bottom {
  right: 2%;
  bottom: 4%;
}

.pill i {
  width: 8px;
  height: 8px;
  border-radius: 99px;
  background: var(--ok);
}

/* Pelacakan */
.track {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.track .head {
  margin-bottom: -4px;
}

.track-status {
  align-self: flex-start;
}

.track-empty {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 24px;
  border-radius: 14px;
  background: var(--field);
  text-align: center;
  color: var(--mute);
}

.track-empty p {
  max-width: 30ch;
  margin: 0;
}

.worker {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px;
  border-radius: 14px;
  background: var(--soft);
}

.worker b {
  display: block;
  font-size: 14px;
}

.worker small {
  display: block;
  font-size: 12px;
  color: #7a5b47;
}

.worker-price {
  flex: none;
  margin-left: auto;
  text-align: right;
}

.worker-price b {
  color: var(--brown);
}

/* Formulir cepat */
.order-form {
  scroll-margin-top: 16px;
}

.form-alert {
  margin-bottom: 14px;
}

.form-col {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.req {
  color: #c0392b;
}

/* Rekomendasi */
.note {
  margin: -6px 0 12px;
  font-size: 12.5px;
  color: var(--mute);
}

.workers {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(92px, 1fr));
  gap: 10px;
}

.worker-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 12px 10px;
  border: 1px solid var(--line);
  border-radius: 16px;
  font-size: 12px;
  text-align: center;
}

.worker-card .avatar {
  width: 48px;
  height: 48px;
}

.worker-card b {
  font-size: 13px;
  line-height: 1.25;
}

.worker-card small {
  color: var(--mute);
}

.worker-card .position {
  font-weight: 700;
  color: var(--brown);
}

.worker-card .btn {
  width: 100%;
  min-height: 36px;
  margin-top: auto;
  padding: 0 6px;
  font-size: 12px;
}

.ready {
  padding: 2px 8px;
  border-radius: 99px;
  background: var(--ok-bg);
  color: var(--ok);
  font-size: 10.5px;
  font-weight: 700;
}

.ready.off {
  background: var(--soft);
  color: var(--mute);
}

/* Harga */
.price-source {
  margin: 4px 0 6px;
  font-size: 12.5px;
  color: var(--mute);
}

.price-note {
  margin: 10px 0 0;
  font-size: 12px;
  color: var(--mute);
}

/* Sapaan */
.hello {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr);
  gap: 12px;
  align-items: center;
  padding: 22px;
  border: 0;
  background: linear-gradient(140deg, var(--brown) 0%, var(--brown-2) 100%);
  color: var(--cream);
}

.hello h2 {
  font-size: 28px;
  font-weight: 800;
}

.hello p {
  margin: 6px 0 14px;
  font-size: 13.5px;
}

.hello img {
  display: block;
  width: 100%;
  height: auto;
  transform: scaleX(-1);
  filter: drop-shadow(0 12px 14px rgba(0, 0, 0, 0.25));
}

.hello-stats {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.hello-stats div {
  padding: 12px;
  border-radius: 14px;
  background: rgba(255, 246, 234, 0.1);
}

.hello-stats b {
  display: block;
  font-size: 26px;
  font-weight: 800;
  color: var(--caramel);
}

.hello-stats span {
  font-size: 12px;
}

@media (max-width: 1180px) {
  .r1,
  .r3 {
    grid-template-columns: minmax(0, 1fr);
  }

  .r2 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .order-form {
    grid-column: 1 / -1;
  }
}

@media (max-width: 900px) {
  .hero {
    grid-template-columns: minmax(0, 1fr);
  }

  .art {
    order: -1;
    max-width: 440px;
    margin: 0 auto;
  }
}

@media (max-width: 640px) {
  .r2,
  .hello {
    grid-template-columns: minmax(0, 1fr);
  }

  .headline {
    padding: 22px;
  }

  .cat,
  .cat:nth-child(-n + 4) {
    grid-column: span 6;
  }

  .worker {
    flex-wrap: wrap;
  }

  .worker .btn {
    width: 100%;
  }

  .hello img {
    max-width: 260px;
    margin: 0 auto;
  }
}
</style>
