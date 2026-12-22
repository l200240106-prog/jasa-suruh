<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import PaginationBar from '../components/PaginationBar.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { usePagedList } from '../composables/usePagedList'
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
const totalEarnings = ref(0)

const { items: orders, page, lastPage, total, loading, errorMessage, load } = usePagedList(async (targetPage) => {
  const res = await listFreelancerOrders({ status: activeStatus.value, page: targetPage })
  totalEarnings.value = res?.total_earnings ?? 0
  return res
}, 'Gagal memuat riwayat pekerjaan.')

function selectTab(statusKey) {
  activeStatus.value = statusKey
  load(1)
}

onMounted(() => load(1))
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Riwayat &amp; Penghasilan</h1>
        <p class="page-subtitle">
          Total penghasilan dari semua pekerjaan selesai:
          <strong style="color: var(--ink)">{{ formatRupiah(totalEarnings) }}</strong>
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
        <span class="count-pill">{{ total }} pekerjaan</span>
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
        <PaginationBar :page="page" :last-page="lastPage" @change="load" />
      </div>
    </section>
  </main>
</template>
