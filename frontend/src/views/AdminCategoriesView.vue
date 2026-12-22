<script setup>
import { computed, onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import {
  createAdminCategory,
  deleteAdminCategory,
  listAdminCategories,
  toggleAdminCategory,
  updateAdminCategory,
} from '../lib/atnanApi'
import { formatRupiah } from '../lib/formatters'

const statusTabs = [
  { key: 'all', label: 'Semua' },
  { key: 'active', label: 'Aktif' },
  { key: 'inactive', label: 'Nonaktif' },
]

const categories = ref([])
const activeStatus = ref('all')
const searchQuery = ref('')
const loading = ref(true)
const saving = ref(false)
const busyId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')

const editingId = ref(null)
const form = ref({
  name: '',
  min_price: '5000',
  is_active: true,
})

const stats = computed(() => {
  const total = categories.value.length
  const active = categories.value.filter((item) => item.is_active).length
  const inactive = total - active
  const totalOrders = categories.value.reduce((sum, item) => sum + Number(item.orders_count || 0), 0)
  return { total, active, inactive, totalOrders }
})

function resetForm() {
  editingId.value = null
  form.value = {
    name: '',
    min_price: '5000',
    is_active: true,
  }
}

function startEdit(category) {
  editingId.value = category.id
  form.value = {
    name: category.name || '',
    min_price: String(category.min_price ?? 0),
    is_active: Boolean(category.is_active),
  }
  errorMessage.value = ''
  successMessage.value = ''
}

async function loadCategories() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await listAdminCategories({
      status: activeStatus.value,
      search: searchQuery.value.trim() || undefined,
    })
    categories.value = res?.data || []
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat daftar kategori jasa.'
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  saving.value = true
  errorMessage.value = ''
  successMessage.value = ''

  const payload = {
    name: form.value.name.trim(),
    min_price: Number(form.value.min_price || 0),
    is_active: Boolean(form.value.is_active),
  }

  try {
    if (editingId.value) {
      const res = await updateAdminCategory(editingId.value, payload)
      successMessage.value = res?.message || 'Kategori jasa berhasil diperbarui.'
    } else {
      const res = await createAdminCategory(payload)
      successMessage.value = res?.message || 'Kategori jasa berhasil ditambahkan.'
    }
    resetForm()
    await loadCategories()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyimpan kategori jasa.'
  } finally {
    saving.value = false
  }
}

async function handleToggle(category) {
  busyId.value = category.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await toggleAdminCategory(category.id)
    successMessage.value = res?.message || 'Status kategori diperbarui.'
    await loadCategories()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal mengubah status kategori.'
  } finally {
    busyId.value = null
  }
}

async function handleDelete(category) {
  if (!window.confirm(`Hapus kategori "${category.name}"?`)) return
  busyId.value = category.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await deleteAdminCategory(category.id)
    successMessage.value = res?.message || 'Kategori jasa berhasil dihapus.'
    if (editingId.value === category.id) {
      resetForm()
    }
    await loadCategories()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menghapus kategori.'
  } finally {
    busyId.value = null
  }
}

function selectTab(key) {
  activeStatus.value = key
  loadCategories()
}

onMounted(loadCategories)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Kategori Jasa (Admin)</h1>
        <p class="page-subtitle">Atur jenis layanan kampus, batas harga minimal, serta status aktif kategori.</p>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">
      {{ errorMessage }}
      <button type="button" class="btn btn-secondary btn-sm" @click="loadCategories">Muat Ulang</button>
    </div>
    <div v-if="successMessage" class="alert alert-success" role="status">{{ successMessage }}</div>

    <section class="stats-grid" aria-label="Ringkasan kategori">
      <div class="stat-card">
        <div class="stat-label">Kategori Ditampilkan</div>
        <div class="stat-value">{{ stats.total }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Kategori Aktif</div>
        <div class="stat-value">{{ stats.active }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Kategori Nonaktif</div>
        <div class="stat-value">{{ stats.inactive }}</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Pesanan Terhubung</div>
        <div class="stat-value">{{ stats.totalOrders }}</div>
      </div>
    </section>

    <div class="category-layout">
      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="tag" :size="18" />
            Daftar Kategori Jasa
          </h2>
          <span class="count-pill">{{ categories.length }} kategori</span>
        </div>

        <div class="card-panel-body">
          <div class="toolbar">
            <form class="search-bar" @submit.prevent="loadCategories">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="M20 20l-3.5-3.5" />
              </svg>
              <input
                v-model="searchQuery"
                type="search"
                aria-label="Cari nama kategori"
                placeholder="Cari nama kategori..."
              />
              <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            </form>

            <div class="tabs" role="tablist" aria-label="Filter status kategori">
              <button
                v-for="tab in statusTabs"
                :key="tab.key"
                type="button"
                role="tab"
                :aria-selected="activeStatus === tab.key"
                class="tab-btn"
                :class="{ active: activeStatus === tab.key }"
                @click="selectTab(tab.key)"
              >
                {{ tab.label }}
              </button>
            </div>
          </div>

          <div v-if="loading" class="empty-state">Memuat daftar kategori jasa...</div>
          <div v-else-if="categories.length === 0" class="empty-state">
            Belum ada kategori yang sesuai filter. Tambahkan kategori baru melalui formulir di samping.
          </div>
          <div v-else class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Kategori</th>
                  <th>Harga Minimal</th>
                  <th>Status</th>
                  <th>Freelancer</th>
                  <th>Pesanan</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="category in categories" :key="category.id">
                  <td data-l="Kategori" class="name-cell">{{ category.name }}</td>
                  <td data-l="Harga Minimal">{{ formatRupiah(category.min_price) }}</td>
                  <td data-l="Status">
                    <span class="pill-status" :class="category.is_active ? 'pill-active' : 'pill-inactive'">
                      {{ category.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td data-l="Freelancer">{{ category.skills_count ?? 0 }}</td>
                  <td data-l="Pesanan">{{ category.orders_count ?? 0 }}</td>
                  <td data-l="Aksi">
                    <div class="actions-row">
                      <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="busyId === category.id"
                        @click="startEdit(category)"
                      >
                        Ubah
                      </button>
                      <button
                        type="button"
                        class="btn btn-caramel btn-sm"
                        :disabled="busyId === category.id"
                        @click="handleToggle(category)"
                      >
                        {{ category.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                      </button>
                      <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        :disabled="busyId === category.id || Number(category.orders_count) > 0"
                        :title="Number(category.orders_count) > 0 ? 'Kategori sudah dipakai di pesanan, nonaktifkan saja.' : 'Hapus kategori'"
                        @click="handleDelete(category)"
                      >
                        Hapus
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <aside class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            {{ editingId ? 'Ubah Kategori' : 'Tambah Kategori Baru' }}
          </h2>
        </div>

        <form class="card-panel-body form-stack" @submit.prevent="handleSubmit">
          <div class="form-group">
            <label class="form-label" for="category_name">Nama kategori *</label>
            <input
              id="category_name"
              v-model="form.name"
              type="text"
              class="form-input"
              required
              minlength="2"
              maxlength="100"
              placeholder="Contoh: Desain Poster"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="category_min_price">Harga minimal (Rp) *</label>
            <input
              id="category_min_price"
              v-model="form.min_price"
              type="number"
              class="form-input"
              required
              min="0"
              step="500"
              placeholder="5000"
            />
            <span class="form-hint">Menjadi batas bawah anggaran pesanan dan tarif mulai freelancer.</span>
          </div>

          <label class="checkbox-row" for="category_active">
            <input id="category_active" v-model="form.is_active" type="checkbox" />
            <span>Aktif untuk pesanan baru</span>
          </label>

          <div class="actions-row form-actions">
            <button type="submit" class="btn btn-primary" :disabled="saving">
              {{ saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Tambah Kategori' }}
            </button>
            <button v-if="editingId" type="button" class="btn btn-secondary" @click="resetForm">
              Batal
            </button>
          </div>
        </form>
      </aside>
    </div>
  </main>
</template>

<style scoped>
.category-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.75fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  margin-bottom: 16px;
}

.name-cell {
  font-weight: 700;
  color: var(--ink);
}

.pill-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 99px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
}

.pill-status::before {
  content: '';
  width: 6px;
  height: 6px;
  border-radius: 99px;
  background: currentColor;
}

.pill-active {
  background: #e3f3e9;
  color: #166534;
}

.pill-inactive {
  background: #fbe4e1;
  color: #99261b;
}

.form-stack {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.checkbox-row {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  padding: 8px 12px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--field);
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.checkbox-row input {
  width: 18px;
  height: 18px;
  accent-color: var(--brown);
}

.form-actions {
  margin-top: 4px;
}

@media (max-width: 980px) {
  .category-layout {
    grid-template-columns: 1fr;
  }
}
</style>
