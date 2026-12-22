<script setup>
import { onMounted, ref, watch } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useSession } from '../composables/useSession'
import {
  changeUserRole,
  deleteUser,
  errorText,
  getAdminStats,
  listUsers,
  toggleUserActive,
} from '../lib/accountApi'
import { formatDateTime, initials } from '../lib/formatters'

const { currentUser } = useSession()

const roleFilters = [
  { key: '', label: 'Semua peran' },
  { key: 'customer', label: 'Customer' },
  { key: 'freelancer', label: 'Freelancer' },
  { key: 'admin', label: 'Admin' },
]
const statusFilters = [
  { key: '', label: 'Semua status' },
  { key: 'aktif', label: 'Aktif' },
  { key: 'blokir', label: 'Diblokir' },
]

const stats = ref(null)
const users = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const filters = ref({ q: '', role: '', status: '', page: 1 })
const loading = ref(true)
const message = ref('')
const errorMessage = ref('')
let searchTimer = null

async function loadStats() {
  try {
    stats.value = await getAdminStats()
  } catch {
    stats.value = null
  }
}

async function loadUsers() {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await listUsers(filters.value)
    users.value = res?.data || []
    meta.value = res?.meta || meta.value
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal memuat pengguna.')
  } finally {
    loading.value = false
  }
}

watch(
  () => [filters.value.role, filters.value.status, filters.value.page],
  loadUsers,
)

watch(
  () => filters.value.q,
  () => {
    clearTimeout(searchTimer)
    searchTimer = setTimeout(() => {
      if (filters.value.page !== 1) filters.value.page = 1
      else loadUsers()
    }, 300)
  },
)

function setFilter(key, value) {
  filters.value[key] = value
  filters.value.page = 1
}

function replaceUser(updated) {
  users.value = users.value.map((user) => (user.id === updated.id ? updated : user))
}

async function act(action, successText) {
  message.value = ''
  errorMessage.value = ''
  try {
    await action()
    message.value = successText
    loadStats()
  } catch (error) {
    errorMessage.value = errorText(error, 'Aksi gagal.')
    loadUsers()
  }
}

function setRole(user, role) {
  act(async () => replaceUser((await changeUserRole(user.id, role)).data), `Peran ${user.name} diubah.`)
}

function toggleActive(user) {
  const verb = user.is_active ? 'Blokir' : 'Aktifkan'
  if (!window.confirm(`${verb} ${user.name}?`)) return
  act(
    async () => replaceUser((await toggleUserActive(user.id)).data),
    `${user.name} ${user.is_active ? 'diblokir' : 'diaktifkan kembali'}.`,
  )
}

function remove(user) {
  if (!window.confirm(`Hapus akun ${user.name}? Tindakan ini tidak bisa dibatalkan.`)) return
  act(async () => {
    await deleteUser(user.id)
    await loadUsers()
  }, `${user.name} dihapus.`)
}

function roleBadge(user) {
  if (user.is_admin) return { label: 'Admin', tone: 'accent' }
  if (user.is_freelancer) return { label: 'Freelancer', tone: 'primary' }
  return { label: 'Customer', tone: 'info' }
}

onMounted(() => {
  loadStats()
  loadUsers()
})
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Manajemen Pengguna</h1>
        <p class="page-subtitle">Cari, ubah peran, blokir, atau hapus akun.</p>
      </div>
    </div>

    <div v-if="stats" class="stats-grid">
      <div class="stat-card"><div class="stat-label">Total pengguna</div><div class="stat-value">{{ stats.users }}</div></div>
      <div class="stat-card"><div class="stat-label">Freelancer aktif</div><div class="stat-value">{{ stats.freelancers }}</div></div>
      <div class="stat-card"><div class="stat-label">Menunggu verifikasi</div><div class="stat-value">{{ stats.pending }}</div></div>
      <div class="stat-card"><div class="stat-label">Diblokir</div><div class="stat-value">{{ stats.blocked }}</div></div>
    </div>

    <div v-if="message" class="alert alert-success">{{ message }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <div class="toolbar">
      <label class="search-bar" aria-label="Cari pengguna">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7" /><path d="M20 20l-3.5-3.5" /></svg>
        <input v-model="filters.q" type="search" placeholder="Cari nama atau email..." />
      </label>
      <select class="form-select" :value="filters.role" aria-label="Filter peran" @change="setFilter('role', $event.target.value)">
        <option v-for="item in roleFilters" :key="item.key" :value="item.key">{{ item.label }}</option>
      </select>
      <select class="form-select" :value="filters.status" aria-label="Filter status" @change="setFilter('status', $event.target.value)">
        <option v-for="item in statusFilters" :key="item.key" :value="item.key">{{ item.label }}</option>
      </select>
    </div>

    <section class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="users" :size="18" /> Daftar Pengguna</h2>
        <span class="count-pill">{{ meta.total }} pengguna</span>
      </div>
      <div class="card-panel-body flush table-wrap">
        <div v-if="loading" class="empty-state">Memuat pengguna...</div>
        <div v-else-if="users.length === 0" class="empty-state">Tidak ada pengguna yang cocok.</div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Pengguna</th>
              <th>WhatsApp</th>
              <th>Peran</th>
              <th>Status</th>
              <th>Bergabung</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td data-l="Pengguna">
                <div class="person">
                  <div class="avatar sm">
                    <img v-if="user.photo_url" :src="user.photo_url" alt="" />
                    <template v-else>{{ initials(user.name) }}</template>
                  </div>
                  <div>
                    <b>{{ user.name }}</b>
                    <small>{{ user.email }}</small>
                  </div>
                </div>
              </td>
              <td data-l="WhatsApp">{{ user.phone || '—' }}</td>
              <td data-l="Peran">
                <StatusBadge :label="roleBadge(user).label" :tone="roleBadge(user).tone" />
              </td>
              <td data-l="Status">
                <StatusBadge :label="user.is_active ? 'Aktif' : 'Diblokir'" :tone="user.is_active ? 'success' : 'danger'" />
              </td>
              <td data-l="Bergabung" class="muted nowrap">{{ formatDateTime(user.created_at) }}</td>
              <td data-l="Aksi">
                <span v-if="user.id === currentUser?.id" class="muted">Akun kamu</span>
                <div v-else class="actions-row" style="flex-wrap: nowrap">
                  <select
                    class="form-select sm"
                    :value="user.role"
                    aria-label="Ubah peran"
                    @change="setRole(user, $event.target.value)"
                  >
                    <option value="user">Pengguna</option>
                    <option value="admin">Admin</option>
                  </select>
                  <button
                    type="button"
                    class="btn btn-sm"
                    :class="user.is_active ? 'btn-secondary' : 'btn-success'"
                    @click="toggleActive(user)"
                  >
                    {{ user.is_active ? 'Blokir' : 'Aktifkan' }}
                  </button>
                  <button type="button" class="btn-icon danger" title="Hapus" aria-label="Hapus" @click="remove(user)">
                    <AppIcon name="trash" :size="15" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div v-if="meta.last_page > 1" class="pager">
      <button type="button" class="btn btn-secondary btn-sm" :disabled="filters.page <= 1" @click="filters.page--">
        ‹ Sebelumnya
      </button>
      <span class="muted">Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
      <button
        type="button"
        class="btn btn-secondary btn-sm"
        :disabled="filters.page >= meta.last_page"
        @click="filters.page++"
      >
        Berikutnya ›
      </button>
    </div>
  </main>
</template>

<style scoped>
.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.toolbar .search-bar {
  flex: 1;
  min-width: 220px;
}

.toolbar .form-select {
  width: auto;
}

.form-select.sm {
  width: auto;
  padding: 6px 10px;
  font-size: 13px;
}

.person {
  display: flex;
  align-items: center;
  gap: 10px;
}

.person small {
  display: block;
  color: var(--mute);
}

.avatar.sm {
  width: 36px;
  height: 36px;
  overflow: hidden;
  font-size: 13px;
}

.avatar.sm img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.pager {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
}

.nowrap {
  white-space: nowrap;
}
</style>
