<script setup>
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import StatusBadge from '../components/StatusBadge.vue'
import { cancelOrder, listOrders } from '../lib/ordersApi'
import {
  formatDateTime,
  formatRupiah,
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

const route = useRoute()
const router = useRouter()

// Tab aktif disimpan di URL agar menu Chat & Nego bisa langsung membuka filter negosiasi
const activeStatus = computed(() =>
  statusTabs.some((tab) => tab.key === route.query.status) ? route.query.status : 'all',
)
const searchQuery = ref('')
const orders = ref([])
const loading = ref(true)
const errorMessage = ref('')
const feedback = ref('')

const filteredOrders = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return orders.value
  return orders.value.filter((order) => {
    const haystack = [
      `#${order.id}`,
      order.category?.name || '',
      order.description || '',
      order.pickup_name || '',
      order.dropoff_name || '',
      order.freelancer_profile?.user?.name || '',
    ]
      .join(' ')
      .toLowerCase()
    return haystack.includes(q)
  })
})

async function loadOrders() {
  loading.value = true
  errorMessage.value = ''

  try {
    const requested = activeStatus.value
    const response = await listOrders({ status: requested })
    // Abaikan jawaban lama bila tab sudah berganti
    if (requested !== activeStatus.value) return
    orders.value = response?.data || []
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat daftar pesanan.'
  } finally {
    loading.value = false
  }
}

function selectTab(statusKey) {
  router.replace({ query: statusKey === 'all' ? {} : { status: statusKey } })
}

async function handleCancel(order) {
  if (!window.confirm(`Batalkan pesanan #${order.id}?`)) {
    return
  }
  feedback.value = ''
  errorMessage.value = ''
  try {
    await cancelOrder(order.id)
    feedback.value = `Pesanan #${order.id} berhasil dibatalkan.`
    await loadOrders()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal membatalkan pesanan.'
  }
}

watch(activeStatus, loadOrders, { immediate: true })
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Pesanan Saya</h1>
        <p class="page-subtitle">Semua pesanan yang pernah kamu buat.</p>
      </div>
    </div>

    <div v-if="feedback" class="alert alert-success">{{ feedback }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <div class="toolbar-row">
      <label class="search-bar" aria-label="Cari pesanan">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="7" />
          <path d="M20 20l-3.5-3.5" />
        </svg>
        <input v-model="searchQuery" type="search" placeholder="Cari pesanan..." />
      </label>
      <RouterLink to="/pesan" class="btn btn-primary">+ Buat Pesanan</RouterLink>
    </div>

    <div class="tabs" role="tablist" aria-label="Filter status pesanan">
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
        <h2 class="card-panel-title">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="4" y="4" width="16" height="16" rx="3" />
            <path d="M8 9h8M8 13h8M8 17h5" />
          </svg>
          Daftar Pesanan
        </h2>
        <span class="count-pill">{{ filteredOrders.length }} pesanan</span>
      </div>

      <div class="card-panel-body flush table-wrap">
        <div v-if="loading" class="empty-state">Memuat pesanan...</div>

        <div v-else-if="filteredOrders.length === 0" class="empty-state">
          <p style="margin: 0 0 0.75rem">Belum ada pesanan pada filter ini.</p>
          <RouterLink to="/pesan" class="btn btn-primary btn-sm">Buat pesanan pertama</RouterLink>
        </div>

        <table v-else class="data-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Kategori</th>
              <th>Freelancer</th>
              <th>Tanggal</th>
              <th>Harga</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in filteredOrders" :key="order.id">
              <td data-l="ID" class="id-cell">#TK{{ String(order.id).padStart(5, '0') }}</td>
              <td data-l="Kategori">
                <div>
                  <div class="cat-title">{{ order.category?.name || 'Kategori' }}</div>
                  <div class="cat-desc">{{ order.description }}</div>
                </div>
              </td>
              <td data-l="Freelancer">{{ order.freelancer_profile?.user?.name || '—' }}</td>
              <td data-l="Tanggal" class="muted nowrap">{{ formatDateTime(order.created_at) }}</td>
              <td data-l="Harga" class="price-cell">{{ formatRupiah(order.agreed_price ?? order.budget) }}</td>
              <td data-l="Status">
                <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
              </td>
              <td data-l="Aksi">
                <div class="actions-row" style="flex-wrap: nowrap">
                  <RouterLink :to="`/pesanan/${order.id}`" class="btn btn-secondary btn-sm">
                    Lihat
                  </RouterLink>
                  <RouterLink
                    v-if="order.status === 'completed'"
                    :to="`/pesanan/${order.id}/ulasan`"
                    class="btn btn-primary btn-sm"
                  >
                    ★ {{ order.review ? 'Ubah Ulasan' : 'Beri Ulasan' }}
                  </RouterLink>
                  <RouterLink
                    v-if="order.status === 'open'"
                    :to="`/pesanan/${order.id}/edit`"
                    class="btn-icon"
                    title="Ubah pesanan"
                    aria-label="Ubah pesanan"
                  >
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" /></svg>
                  </RouterLink>
                  <button
                    v-if="order.status === 'open' || order.status === 'negotiating'"
                    type="button"
                    class="btn-icon danger"
                    title="Batalkan pesanan"
                    aria-label="Batalkan pesanan"
                    @click="handleCancel(order)"
                  >
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12" /></svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>

<style scoped>
.toolbar-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}

.cat-title {
  font-weight: 600;
  color: var(--ink);
}

.cat-desc {
  font-size: 0.775rem;
  color: var(--mute);
  max-width: 240px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.price-cell {
  font-weight: 600;
  color: var(--ink);
  white-space: nowrap;
}

.nowrap {
  white-space: nowrap;
}
</style>
