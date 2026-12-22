<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import StatusBadge from '../components/StatusBadge.vue'
import { listFreelancerOrders } from '../lib/ordersApi'
import {
  formatDateTime,
  formatRupiah,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const statusTabs = [
  { key: 'all', label: 'Semua' },
  { key: 'in_progress', label: 'Dikerjakan' },
  { key: 'delivering', label: 'Diantar' },
  { key: 'completed', label: 'Selesai' },
  { key: 'cancelled', label: 'Dibatalkan' },
]

const activeStatus = ref('all')
const orders = ref([])
const loading = ref(true)
const errorMessage = ref('')

const completedTotal = computed(() =>
  orders.value
    .filter((o) => o.status === 'completed')
    .reduce((sum, o) => sum + Number(o.agreed_price || 0), 0),
)

async function loadOrders() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await listFreelancerOrders({ status: activeStatus.value, per_page: 50 })
    orders.value = res?.data || []
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat riwayat pekerjaan.'
  } finally {
    loading.value = false
  }
}

function selectTab(statusKey) {
  activeStatus.value = statusKey
  loadOrders()
}

onMounted(loadOrders)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Riwayat &amp; Penghasilan</h1>
        <p class="page-subtitle">
          Total penghasilan selesai pada tampilan ini:
          <strong style="color: var(--ink)">{{ formatRupiah(completedTotal) }}</strong>
        </p>
      </div>
      <RouterLink to="/freelancer" class="btn btn-secondary btn-sm">
        ← Kembali ke Dashboard
      </RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <div class="tabs">
      <button
        v-for="tab in statusTabs"
        :key="tab.key"
        type="button"
        class="tab-btn"
        :class="{ active: activeStatus === tab.key }"
        @click="selectTab(tab.key)"
      >
        {{ tab.label }}
      </button>
    </div>

    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title">Daftar Riwayat Pekerjaan</h2>
        <span class="count-pill">{{ formatRupiah(completedTotal) }}</span>
      </div>

      <div class="card-panel-body flush table-wrap">
        <div v-if="loading" class="empty-state">Memuat riwayat pekerjaan...</div>

        <div v-else-if="orders.length === 0" class="empty-state">
          Belum ada data pekerjaan untuk filter ini.
        </div>

        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Pesanan</th>
              <th>Customer</th>
              <th>Rute</th>
              <th>Status</th>
              <th>Harga</th>
              <th>Ulasan</th>
              <th>Waktu</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in orders" :key="order.id">
              <td data-l="Pesanan">
                <RouterLink :to="`/pesanan/${order.id}`" style="font-weight: 600; color: var(--brown)">
                  #TK{{ String(order.id).padStart(5, '0') }} {{ order.category?.name }}
                </RouterLink>
              </td>
              <td data-l="Customer">{{ order.customer?.name }}</td>
              <td data-l="Rute" class="muted">{{ order.pickup_name }} → {{ order.dropoff_name }}</td>
              <td data-l="Status">
                <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
              </td>
              <td data-l="Harga" style="font-weight: 600">{{ formatRupiah(order.agreed_price) }}</td>
              <td data-l="Ulasan">
                <span v-if="order.review" class="rating-chip">★ {{ order.review.rating }}/5</span>
                <span v-else class="muted">—</span>
              </td>
              <td data-l="Waktu" class="muted">{{ formatDateTime(order.completed_at ?? order.started_at ?? order.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
