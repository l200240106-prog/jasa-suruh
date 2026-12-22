<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import StatusBadge from '../components/StatusBadge.vue'
import { getFreelancerDashboard, updateFreelancerOrderStatus } from '../lib/ordersApi'
import {
  formatDateTime,
  formatRupiah,
  nextOrderStatus,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const dashboard = ref(null)
const loading = ref(true)
const busyOrderId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')

async function loadDashboard() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await getFreelancerDashboard()
    dashboard.value = res?.data || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat dashboard freelancer.'
  } finally {
    loading.value = false
  }
}

async function advanceStatus(order) {
  const next = nextOrderStatus(order.status)
  if (!next) return
  busyOrderId.value = order.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await updateFreelancerOrderStatus(order.id, next.status)
    successMessage.value = res?.message || 'Status pekerjaan diperbarui.'
    await loadDashboard()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memperbarui status pekerjaan.'
  } finally {
    busyOrderId.value = null
  }
}

onMounted(loadDashboard)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Dashboard Freelancer</h1>
        <p class="page-subtitle">Pantau negosiasi masuk, pekerjaan aktif, dan penghasilan kamu.</p>
      </div>
      <div class="actions-row">
        <button type="button" class="btn btn-secondary btn-sm" @click="loadDashboard">
          Muat Ulang
        </button>
        <RouterLink to="/freelancer/riwayat" class="btn btn-primary btn-sm">
          Riwayat &amp; Penghasilan
        </RouterLink>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Memuat dashboard freelancer...</div>

    <template v-else-if="dashboard">
      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Negosiasi Masuk</div>
          <div class="stat-value">{{ dashboard.stats.open_negotiations_count }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Pekerjaan Aktif</div>
          <div class="stat-value">{{ dashboard.stats.active_jobs_count }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Job Selesai</div>
          <div class="stat-value">{{ dashboard.stats.completed_jobs_count }}</div>
        </div>
        <div class="stat-card highlight-card">
          <div class="stat-label">Total Penghasilan</div>
          <div class="stat-value">{{ formatRupiah(dashboard.stats.total_earnings) }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Rating Rata-rata</div>
          <div class="stat-value">
            <span style="color: var(--caramel)">★</span> {{ dashboard.stats.rating_avg }}
            <span class="muted" style="font-size: 0.78rem; font-weight: 500">
              ({{ dashboard.stats.rating_count }})
            </span>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Negosiasi Masuk ({{ dashboard.incoming_negotiations.length }})</h2>
        </div>
        <div class="card-panel-body">
          <div v-if="dashboard.incoming_negotiations.length === 0" class="muted">
            Belum ada negosiasi yang sedang berlangsung.
          </div>
          <div v-else class="stack-list">
            <div v-for="nego in dashboard.incoming_negotiations" :key="nego.id" class="row-item">
              <div>
                <strong>#TK{{ String(nego.order_id).padStart(5, '0') }} — {{ nego.order?.category?.name }}</strong>
                <p class="row-desc">{{ nego.order?.description }}</p>
                <div class="muted row-meta">
                  Customer: {{ nego.order?.customer?.name }} ·
                  Tawaran terakhir: <strong>{{ formatRupiah(nego.last_offer) }}</strong> ·
                  {{ nego.messages_count }} pesan
                </div>
              </div>
              <RouterLink :to="`/nego/${nego.id}`" class="btn btn-caramel btn-sm">
                Buka Chat Nego
              </RouterLink>
            </div>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Pekerjaan Aktif ({{ dashboard.active_orders.length }})</h2>
        </div>
        <div class="card-panel-body">
          <div v-if="dashboard.active_orders.length === 0" class="muted">
            Tidak ada pekerjaan aktif saat ini.
          </div>
          <div v-else class="stack-list">
            <div v-for="order in dashboard.active_orders" :key="order.id" class="row-item">
              <div>
                <div class="actions-row">
                  <strong>#TK{{ String(order.id).padStart(5, '0') }} {{ order.category?.name }}</strong>
                  <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
                </div>
                <p class="row-desc">{{ order.description }}</p>
                <div class="muted row-meta">
                  {{ order.pickup_name }} → {{ order.dropoff_name }} ·
                  Harga sepakat: <strong>{{ formatRupiah(order.agreed_price) }}</strong>
                </div>
              </div>
              <div class="actions-row">
                <RouterLink :to="`/pesanan/${order.id}`" class="btn btn-secondary btn-sm">Detail</RouterLink>
                <button
                  v-if="nextOrderStatus(order.status)"
                  type="button"
                  class="btn btn-primary btn-sm"
                  :disabled="busyOrderId === order.id"
                  @click="advanceStatus(order)"
                >
                  {{ nextOrderStatus(order.status).label }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Riwayat Selesai Terbaru</h2>
        </div>
        <div class="card-panel-body flush table-wrap">
          <div v-if="dashboard.recent_completed_orders.length === 0" class="empty-state">
            Belum ada pekerjaan yang diselesaikan.
          </div>
          <table v-else class="data-table">
            <thead>
              <tr>
                <th>Pesanan</th>
                <th>Customer</th>
                <th>Selesai</th>
                <th>Harga Sepakat</th>
                <th>Rating</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in dashboard.recent_completed_orders" :key="order.id">
                <td data-l="Pesanan">
                  <RouterLink :to="`/pesanan/${order.id}`" style="font-weight: 600; color: var(--brown)">
                    #TK{{ String(order.id).padStart(5, '0') }} {{ order.category?.name }}
                  </RouterLink>
                </td>
                <td data-l="Customer">{{ order.customer?.name }}</td>
                <td data-l="Selesai" class="muted">{{ formatDateTime(order.completed_at) }}</td>
                <td data-l="Harga Sepakat" style="font-weight: 600">{{ formatRupiah(order.agreed_price) }}</td>
                <td data-l="Rating">
                  <span v-if="order.review" class="rating-chip">★ {{ order.review.rating }} / 5</span>
                  <span v-else class="muted">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </main>
</template>

<style scoped>
.highlight-card {
  border-color: transparent;
  background: linear-gradient(140deg, var(--brown) 0%, var(--brown-2) 100%);
}

.highlight-card .stat-label {
  color: var(--cream);
}

.highlight-card .stat-value {
  color: var(--caramel);
}

.stack-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.row-item {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.95rem 1.05rem;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.row-desc {
  margin: 0.25rem 0;
  font-size: 14px;
}

.row-meta {
  font-size: 0.8rem;
}
</style>
