<script setup>
import { onMounted, ref } from 'vue'
import StatusBadge from '../components/StatusBadge.vue'
import { cancelAdminOrder, getAdminOrder, listAdminOrders } from '../lib/ordersApi'
import {
  formatDateTime,
  formatRupiah,
  negotiationStatusLabel,
  negotiationStatusTone,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const statusTabs = [
  { key: 'all', label: 'Semua' },
  { key: 'open', label: 'Terbuka' },
  { key: 'negotiating', label: 'Negosiasi' },
  { key: 'in_progress', label: 'Dikerjakan' },
  { key: 'delivering', label: 'Diantar' },
  { key: 'completed', label: 'Selesai' },
  { key: 'cancelled', label: 'Dibatalkan' },
]

const activeStatus = ref('all')
const searchQuery = ref('')
const orders = ref([])
const summary = ref({})
const selectedOrder = ref(null)
const loading = ref(true)
const detailLoading = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

async function loadOrders() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await listAdminOrders({
      status: activeStatus.value,
      search: searchQuery.value.trim() || undefined,
    })
    orders.value = res?.data || []
    summary.value = res?.summary || {}
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat daftar pesanan admin.'
  } finally {
    loading.value = false
  }
}

async function inspectOrder(orderId) {
  detailLoading.value = true
  errorMessage.value = ''

  try {
    const res = await getAdminOrder(orderId)
    selectedOrder.value = res?.data || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat detail pesanan.'
  } finally {
    detailLoading.value = false
  }
}

async function handleCancel(order) {
  if (!window.confirm(`Batalkan pesanan #TK${String(order.id).padStart(5, '0')} sebagai admin?`)) return
  errorMessage.value = ''
  successMessage.value = ''

  try {
    await cancelAdminOrder(order.id)
    successMessage.value = `Pesanan #TK${String(order.id).padStart(5, '0')} berhasil dibatalkan oleh admin.`
    await loadOrders()
    if (selectedOrder.value?.id === order.id) {
      await inspectOrder(order.id)
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal membatalkan pesanan.'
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
        <h1 class="page-title">Semua Pesanan (Admin)</h1>
        <p class="page-subtitle">Pantau seluruh pesanan, periksa isi chat negosiasi, dan batalkan pesanan bermasalah.</p>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <section class="stats-grid">
      <div v-for="tab in statusTabs" :key="`s-${tab.key}`" class="stat-card">
        <div class="stat-label">{{ tab.label }}</div>
        <div class="stat-value">{{ summary[tab.key] ?? 0 }}</div>
      </div>
    </section>

    <div class="filter-row">
      <form class="search-bar" @submit.prevent="loadOrders">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="7" />
          <path d="M20 20l-3.5-3.5" />
        </svg>
        <input
          v-model="searchQuery"
          type="search"
          placeholder="Cari deskripsi, lokasi, atau customer..."
        />
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      </form>
    </div>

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

    <div class="admin-layout">
      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Daftar Pengawasan Pesanan</h2>
        </div>
        <div class="card-panel-body flush table-wrap">
          <div v-if="loading" class="empty-state">Memuat data pesanan...</div>
          <div v-else-if="orders.length === 0" class="empty-state">Tidak ada pesanan yang cocok.</div>
          <table v-else class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td data-l="ID" class="id-cell">#TK{{ String(order.id).padStart(5, '0') }}</td>
                <td data-l="Customer">
                  <div>
                    <div style="font-weight: 600">{{ order.customer?.name }}</div>
                    <div class="muted" style="font-size: 0.75rem">{{ order.customer?.email }}</div>
                  </div>
                </td>
                <td data-l="Kategori">{{ order.category?.name }}</td>
                <td data-l="Status">
                  <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
                </td>
                <td data-l="Harga" style="font-weight: 600">{{ formatRupiah(order.agreed_price ?? order.budget) }}</td>
                <td data-l="Aksi">
                  <div class="actions-row" style="flex-wrap: nowrap">
                    <button type="button" class="btn btn-secondary btn-sm" @click="inspectOrder(order.id)">
                      Detail &amp; Chat
                    </button>
                    <button
                      v-if="order.status !== 'completed' && order.status !== 'cancelled'"
                      type="button"
                      class="btn btn-danger btn-sm"
                      @click="handleCancel(order)"
                    >
                      Batalkan
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <aside class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Inspeksi &amp; Transkrip Chat</h2>
        </div>
        <div class="card-panel-body">
          <div v-if="detailLoading" class="muted">Memuat detail pesanan...</div>
          <div v-else-if="!selectedOrder" class="muted" style="font-size: 14px">
            Pilih salah satu pesanan untuk melihat detail lengkap beserta seluruh isi chat negosiasi.
          </div>
          <div v-else>
            <div class="actions-row">
              <strong>#TK{{ String(selectedOrder.id).padStart(5, '0') }}</strong>
              <StatusBadge
                :label="orderStatusLabel(selectedOrder.status)"
                :tone="orderStatusTone(selectedOrder.status)"
              />
            </div>
            <p style="margin: 0.5rem 0; font-size: 14px">{{ selectedOrder.description }}</p>
            <div class="muted small-meta">
              <div>Customer: {{ selectedOrder.customer?.name }} ({{ selectedOrder.customer?.email }})</div>
              <div>Freelancer: {{ selectedOrder.freelancer_profile?.user?.name || '—' }}</div>
              <div>Rute: {{ selectedOrder.pickup_name }} → {{ selectedOrder.dropoff_name }}</div>
              <div>Harga: {{ formatRupiah(selectedOrder.agreed_price ?? selectedOrder.budget) }}</div>
            </div>

            <h3 class="sub-heading">Negosiasi ({{ selectedOrder.negotiations?.length || 0 }})</h3>
            <div v-if="!selectedOrder.negotiations || selectedOrder.negotiations.length === 0" class="muted small-meta">
              Belum ada negosiasi.
            </div>
            <div v-for="nego in selectedOrder.negotiations" :key="nego.id" class="chat-thread">
              <div class="thread-header">
                <strong>{{ nego.freelancer_profile?.user?.name || 'Freelancer' }}</strong>
                <StatusBadge
                  :label="negotiationStatusLabel(nego.status)"
                  :tone="negotiationStatusTone(nego.status)"
                />
              </div>
              <div v-if="!nego.messages || nego.messages.length === 0" class="muted small-meta">
                Belum ada pesan.
              </div>
              <div v-for="msg in nego.messages" :key="msg.id" class="chat-line">
                <div class="chat-line-top">
                  <strong>{{ msg.sender?.name }}</strong>
                  <span class="muted">({{ msg.type }}) · {{ formatDateTime(msg.created_at) }}</span>
                </div>
                <div v-if="msg.offer_amount !== null && msg.offer_amount !== undefined" class="offer-chip">
                  Tawaran: {{ formatRupiah(msg.offer_amount) }}
                </div>
                <div v-if="msg.body">{{ msg.body }}</div>
              </div>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </main>
</template>

<style scoped>
.filter-row {
  display: flex;
  gap: 0.75rem;
}

.admin-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.small-meta {
  font-size: 0.8rem;
  line-height: 1.55;
}

.sub-heading {
  margin: 1rem 0 0.5rem;
  font-size: 0.9rem;
  color: var(--ink);
}

.chat-thread {
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 0.75rem;
  margin-bottom: 0.75rem;
  background: var(--field);
}

.thread-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.5rem;
  font-size: 0.85rem;
}

.chat-line {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 0.5rem;
  padding: 0.5rem 0.65rem;
  margin-top: 0.45rem;
  font-size: 0.8rem;
}

.chat-line-top {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.25rem;
  font-size: 0.72rem;
  margin-bottom: 0.2rem;
}

.offer-chip {
  font-weight: 700;
  color: var(--brown);
}

@media (max-width: 1280px) {
  .admin-layout {
    grid-template-columns: 1fr;
  }
}
</style>
