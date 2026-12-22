<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import OrderSteps from '../components/OrderSteps.vue'
import RouteMap from '../components/RouteMap.vue'
import StatusBadge from '../components/StatusBadge.vue'
import {
  cancelOrder,
  getCurrentUser,
  getFreelancers,
  getOrder,
  startNegotiation,
  updateFreelancerOrderStatus,
} from '../lib/ordersApi'
import {
  formatDateTime,
  formatRating,
  formatRupiah,
  initials,
  negotiationStatusLabel,
  negotiationStatusTone,
  nextOrderStatus,
  orderCode,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const route = useRoute()
const router = useRouter()

const order = ref(null)
const currentUser = ref(null)
const freelancers = ref([])
const selectedFreelancerId = ref('')
const initialOffer = ref('')
const loading = ref(true)
const busy = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const isCustomer = computed(
  () => currentUser.value && order.value && Number(currentUser.value.id) === Number(order.value.customer_id),
)

const isAssignedFreelancer = computed(() => {
  const myProfileId = currentUser.value?.freelancer_profile?.id
  return myProfileId && order.value && Number(myProfileId) === Number(order.value.freelancer_profile_id)
})

const nextFreelancerAction = computed(() => (order.value ? nextOrderStatus(order.value.status) : null))

const totalPayable = computed(() => {
  if (!order.value) return null
  const base = order.value.agreed_price ?? order.value.budget
  if (base === null || base === undefined) return null
  return Number(base) + Number(order.value.platform_fee || 0)
})

async function loadData() {
  loading.value = true
  errorMessage.value = ''

  try {
    const [orderRes, userRes] = await Promise.all([
      getOrder(route.params.id),
      getCurrentUser().catch(() => null),
    ])
    order.value = orderRes?.data || null
    currentUser.value = userRes || null

    if (order.value && ['open', 'negotiating'].includes(order.value.status)) {
      const fRes = await getFreelancers().catch(() => ({ data: [] }))
      freelancers.value = fRes?.data || []
      if (!selectedFreelancerId.value && freelancers.value.length > 0) {
        // Freelancer yang dipilih dari rekomendasi beranda diutamakan
        const picked = freelancers.value.find((item) => String(item.id) === String(route.query.freelancer))
        const candidate = [picked, ...freelancers.value].find((item) => item && !item.is_full)
        selectedFreelancerId.value = candidate ? String(candidate.id) : ''
      }
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat detail pesanan.'
  } finally {
    loading.value = false
  }
}

async function handleStartNegotiation() {
  if (!selectedFreelancerId.value) return
  busy.value = true
  errorMessage.value = ''

  try {
    const payload = { freelancer_profile_id: Number(selectedFreelancerId.value) }
    if (initialOffer.value !== '') {
      payload.offer_amount = Number(initialOffer.value)
    }
    const res = await startNegotiation(order.value.id, payload)
    const negoId = res?.data?.id
    if (negoId) {
      router.push(`/nego/${negoId}`)
      return
    }
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memulai negosiasi.'
  } finally {
    busy.value = false
  }
}

async function handleAdvanceStatus() {
  if (!nextFreelancerAction.value) return
  busy.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await updateFreelancerOrderStatus(order.value.id, nextFreelancerAction.value.status)
    successMessage.value = res?.message || 'Status pesanan diperbarui.'
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memperbarui status pesanan.'
  } finally {
    busy.value = false
  }
}

async function handleCancelOrder() {
  if (!window.confirm('Yakin ingin membatalkan pesanan ini?')) return
  busy.value = true
  errorMessage.value = ''
  try {
    await cancelOrder(order.value.id)
    successMessage.value = 'Pesanan berhasil dibatalkan.'
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal membatalkan pesanan.'
  } finally {
    busy.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">
          Pelacakan Pesanan {{ order ? orderCode(order.id) : '' }}
        </h1>
        <p class="page-subtitle">Pantau progres pengerjaan, ruang negosiasi, dan ringkasan harga.</p>
      </div>
      <RouterLink to="/pesanan" class="btn btn-secondary btn-sm">← Kembali ke Pesanan</RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Memuat detail pesanan...</div>

    <template v-else-if="order">
      <div class="detail-grid">
        <div class="detail-main">
          <section class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Status Pengerjaan</h2>
              <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
            </div>

            <div class="card-panel-body">
              <OrderSteps v-if="order.status !== 'cancelled'" :status="order.status" class="detail-steps" />
              <div v-else class="alert alert-warning" style="margin-bottom: 1rem">
                Pesanan ini telah dibatalkan pada {{ formatDateTime(order.cancelled_at) }}.
              </div>

              <RouteMap :order="order" />

              <div class="route-box">
                <div class="route-item">
                  <span class="route-dot pickup" />
                  <div>
                    <div class="route-label">Pengambilan</div>
                    <strong>{{ order.pickup_name }}</strong>
                  </div>
                </div>
                <div class="route-distance">{{ order.distance_km }} km</div>
                <div class="route-item">
                  <span class="route-dot dropoff" />
                  <div>
                    <div class="route-label">Pengantaran</div>
                    <strong>{{ order.dropoff_name }}</strong>
                  </div>
                </div>
              </div>

              <div class="description-box">
                <div class="desc-label">{{ order.category?.name }}</div>
                <p style="margin: 0.2rem 0 0">{{ order.description }}</p>
              </div>

              <div class="actions-row" style="margin-top: 1rem">
                <RouterLink
                  v-if="isCustomer && (order.status === 'open' || order.status === 'negotiating')"
                  :to="`/pesanan/${order.id}/rekomendasi`"
                  class="btn btn-caramel btn-sm"
                >
                  Lihat Rekomendasi Freelancer
                </RouterLink>
                <RouterLink
                  v-if="isCustomer && order.status === 'open'"
                  :to="`/pesanan/${order.id}/edit`"
                  class="btn btn-secondary btn-sm"
                >
                  Ubah Pesanan
                </RouterLink>
                <button
                  v-if="isAssignedFreelancer && nextFreelancerAction"
                  type="button"
                  class="btn btn-primary btn-sm"
                  :disabled="busy"
                  @click="handleAdvanceStatus"
                >
                  {{ nextFreelancerAction.label }}
                </button>
                <RouterLink
                  v-if="isCustomer && order.status === 'completed'"
                  :to="`/pesanan/${order.id}/ulasan`"
                  class="btn btn-primary btn-sm"
                >
                  ★ {{ order.review ? 'Lihat / Ubah Ulasan' : 'Beri Ulasan' }}
                </RouterLink>
                <button
                  v-if="isCustomer && (order.status === 'open' || order.status === 'negotiating')"
                  type="button"
                  class="btn btn-danger btn-sm"
                  :disabled="busy"
                  @click="handleCancelOrder"
                >
                  Batalkan Pesanan
                </button>
              </div>
            </div>
          </section>

          <section v-if="isCustomer && (order.status === 'open' || order.status === 'negotiating')" class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Mulai Negosiasi Baru</h2>
            </div>
            <div class="card-panel-body">
              <div v-if="freelancers.length === 0" class="muted">
                Belum ada freelancer terverifikasi yang tersedia saat ini.
              </div>
              <form v-else class="start-nego-form" @submit.prevent="handleStartNegotiation">
                <div class="form-group">
                  <label class="form-label" for="freelancer_id">Pilih Freelancer</label>
                  <select id="freelancer_id" v-model="selectedFreelancerId" class="form-select" required>
                    <option v-for="fl in freelancers" :key="fl.id" :value="String(fl.id)" :disabled="fl.is_full">
                      {{ fl.user?.name }} — {{ fl.completed_count }} job selesai (★ {{ formatRating(fl) }}){{ fl.is_full ? ' · penuh' : '' }}
                    </option>
                  </select>
                </div>
                <div class="form-group">
                  <label class="form-label" for="initial_offer">Tawaran Awal (Rp)</label>
                  <input
                    id="initial_offer"
                    v-model="initialOffer"
                    type="number"
                    class="form-input"
                    :min="order.category?.min_price || 0"
                    step="500"
                    :placeholder="`Min. ${order.category?.min_price || 0}`"
                  />
                </div>
                <button type="submit" class="btn btn-primary" :disabled="busy">
                  Nego via Chat
                </button>
              </form>
            </div>
          </section>

          <section class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Ruang Negosiasi ({{ order.negotiations?.length || 0 }})</h2>
            </div>
            <div class="card-panel-body">
              <div v-if="!order.negotiations || order.negotiations.length === 0" class="muted">
                Belum ada negosiasi untuk pesanan ini.
              </div>
              <div v-else class="nego-list">
                <div v-for="nego in order.negotiations" :key="nego.id" class="nego-row">
                  <div class="nego-left">
                    <span class="avatar">{{ initials(nego.freelancer_profile?.user?.name) }}</span>
                    <div>
                      <div class="actions-row">
                        <RouterLink
                          v-if="nego.freelancer_profile?.id"
                          :to="`/profil-freelancer/${nego.freelancer_profile.id}`"
                          class="card-link"
                        >
                          <strong>{{ nego.freelancer_profile?.user?.name || 'Freelancer' }}</strong>
                        </RouterLink>
                        <strong v-else>{{ nego.freelancer_profile?.user?.name || 'Freelancer' }}</strong>
                        <StatusBadge
                          :label="negotiationStatusLabel(nego.status)"
                          :tone="negotiationStatusTone(nego.status)"
                        />
                      </div>
                      <div class="muted small-text">
                        {{ nego.messages_count ?? 0 }} pesan ·
                        Tawaran: {{ formatRupiah(nego.last_offer ?? nego.agreed_price) }}
                      </div>
                    </div>
                  </div>
                  <RouterLink :to="`/nego/${nego.id}`" class="btn btn-caramel btn-sm">
                    Chat Nego
                  </RouterLink>
                </div>
              </div>
            </div>
          </section>
        </div>

        <aside class="detail-side">
          <section class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Ringkasan Harga</h2>
            </div>
            <div class="card-panel-body">
              <div class="summary-line">
                <span class="muted">Anggaran awal</span>
                <strong>{{ formatRupiah(order.budget) }}</strong>
              </div>
              <div class="summary-line">
                <span class="muted">Harga disepakati</span>
                <strong>{{ formatRupiah(order.agreed_price) }}</strong>
              </div>
              <div class="summary-line">
                <span class="muted">Biaya layanan</span>
                <strong>{{ formatRupiah(order.platform_fee) }}</strong>
              </div>
              <div class="total-bar">
                <span>Total</span>
                <strong>{{ formatRupiah(totalPayable) }}</strong>
              </div>
            </div>
          </section>

          <section class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Informasi Pesanan</h2>
            </div>
            <div class="card-panel-body meta-list">
              <div>
                <span class="muted small-label">Freelancer Terpilih</span>
                <RouterLink
                  v-if="order.freelancer_profile?.id"
                  :to="`/profil-freelancer/${order.freelancer_profile.id}`"
                  class="card-link"
                >
                  <strong>{{ order.freelancer_profile?.user?.name || 'Freelancer' }}</strong>
                </RouterLink>
                <strong v-else>Belum disepakati</strong>
              </div>
              <div>
                <span class="muted small-label">Mulai Dikerjakan</span>
                <div>{{ formatDateTime(order.started_at) }}</div>
              </div>
              <div>
                <span class="muted small-label">Selesai</span>
                <div>{{ formatDateTime(order.completed_at) }}</div>
              </div>
            </div>
          </section>

          <section v-if="order.review" class="card-panel">
            <div class="card-panel-header">
              <h2 class="card-panel-title">Ulasan Customer</h2>
            </div>
            <div class="card-panel-body">
              <div class="review-stars">{{ '★'.repeat(order.review.rating) }}{{ '☆'.repeat(5 - order.review.rating) }}</div>
              <p style="margin: 0.35rem 0 0; font-size: 14px">
                {{ order.review.comment || '(Tanpa komentar)' }}
              </p>
            </div>
          </section>
        </aside>
      </div>
    </template>
  </main>
</template>

<style scoped>
.detail-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.detail-main,
.detail-side {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.detail-steps {
  margin-bottom: 16px;
}

.route-box {
  margin-top: 14px;
  display: grid;
  grid-template-columns: 1fr auto 1fr;
  align-items: center;
  gap: 0.75rem;
  padding: 0.9rem 1rem;
  background: var(--field);
  border: 1px solid var(--line);
  border-radius: 14px;
}

.route-item {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.86rem;
}

.route-label {
  font-size: 0.72rem;
  color: var(--mute);
}

.route-dot {
  width: 12px;
  height: 12px;
  border-radius: 999px;
  flex-shrink: 0;
}

.route-dot.pickup {
  background: var(--brown);
}

.route-dot.dropoff {
  background: var(--caramel);
  border: 2px solid var(--brown);
}

.route-distance {
  justify-self: start;
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  background: var(--soft);
  color: var(--brown);
  font-size: 0.74rem;
  font-weight: 700;
}

.description-box {
  margin-top: 0.95rem;
  padding: 0.85rem 1rem;
  border-radius: 14px;
  border: 1px solid var(--line);
  background: var(--card);
  font-size: 0.9rem;
}

.desc-label {
  font-size: 0.74rem;
  font-weight: 700;
  color: var(--brown);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}

.start-nego-form {
  display: grid;
  grid-template-columns: 2fr 1fr auto;
  gap: 0.75rem;
  align-items: end;
}

.nego-list {
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}

.nego-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.8rem 0.95rem;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.nego-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.small-text {
  font-size: 0.78rem;
}

.small-label {
  font-size: 0.74rem;
  display: block;
}

.meta-list {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
  font-size: 14px;
}

.review-stars {
  color: var(--caramel);
  font-size: 1.35rem;
  letter-spacing: 0.08em;
}

@media (max-width: 960px) {
  .detail-grid,
  .start-nego-form,
  .route-box {
    grid-template-columns: 1fr;
  }
}
</style>
