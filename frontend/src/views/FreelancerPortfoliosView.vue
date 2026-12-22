<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { useSession } from '../composables/useSession'
import { getCategories } from '../lib/ordersApi'
import {
  createFreelancerPortfolio,
  deleteFreelancerPortfolio,
  listFreelancerPortfolios,
  resolveMediaUrl,
  updateFreelancerPortfolio,
} from '../lib/atnanApi'

const { currentUser } = useSession()

const portfolios = ref([])
const categories = ref([])
const loading = ref(true)
const saving = ref(false)
const busyId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')

const editingItem = ref(null)
const fileInput = ref(null)
const selectedFile = ref(null)
const localPreviewUrl = ref('')

const form = ref({
  category_id: '',
  title: '',
  description: '',
  link_url: '',
})

const myProfileId = computed(() => currentUser.value?.freelancer_profile?.id || null)

const activePreviewUrl = computed(() => {
  if (localPreviewUrl.value) return localPreviewUrl.value
  if (editingItem.value?.image_url) return resolveMediaUrl(editingItem.value.image_url)
  return ''
})

function revokePreview() {
  if (localPreviewUrl.value) {
    URL.revokeObjectURL(localPreviewUrl.value)
    localPreviewUrl.value = ''
  }
}

function resetForm() {
  editingItem.value = null
  selectedFile.value = null
  revokePreview()
  if (fileInput.value) {
    fileInput.value.value = ''
  }
  form.value = {
    category_id: '',
    title: '',
    description: '',
    link_url: '',
  }
}

function startEdit(item) {
  editingItem.value = item
  selectedFile.value = null
  revokePreview()
  if (fileInput.value) {
    fileInput.value.value = ''
  }
  form.value = {
    category_id: item.category_id ? String(item.category_id) : '',
    title: item.title || '',
    description: item.description || '',
    link_url: item.link_url || '',
  }
  errorMessage.value = ''
  successMessage.value = ''
}

function handleFileChange(event) {
  const file = event.target?.files?.[0] || null
  revokePreview()
  selectedFile.value = file
  if (file) {
    localPreviewUrl.value = URL.createObjectURL(file)
  }
}

async function loadData() {
  loading.value = true
  errorMessage.value = ''

  try {
    const [portRes, catRes] = await Promise.all([listFreelancerPortfolios(), getCategories()])
    portfolios.value = portRes?.data || []
    categories.value = catRes?.data || []
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat daftar portofolio.'
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  errorMessage.value = ''
  successMessage.value = ''

  if (!editingItem.value && !selectedFile.value) {
    errorMessage.value = 'Silakan pilih file gambar portofolio (JPG, PNG, atau WEBP maksimal 2 MB).'
    return
  }

  saving.value = true

  try {
    const fd = new FormData()
    fd.append('title', form.value.title.trim())
    fd.append('description', form.value.description.trim())
    if (editingItem.value || form.value.category_id) {
      fd.append('category_id', form.value.category_id || '')
    }
    if (editingItem.value || form.value.link_url.trim()) {
      fd.append('link_url', form.value.link_url.trim())
    }
    if (selectedFile.value) {
      fd.append('image', selectedFile.value)
    }

    if (editingItem.value) {
      const res = await updateFreelancerPortfolio(editingItem.value.id, fd)
      successMessage.value = res?.message || 'Portofolio berhasil diperbarui.'
    } else {
      const res = await createFreelancerPortfolio(fd)
      successMessage.value = res?.message || 'Portofolio berhasil ditambahkan.'
    }

    resetForm()
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyimpan portofolio.'
  } finally {
    saving.value = false
  }
}

async function handleDelete(item) {
  if (!window.confirm(`Hapus portofolio "${item.title}"?`)) return
  busyId.value = item.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await deleteFreelancerPortfolio(item.id)
    successMessage.value = res?.message || 'Portofolio berhasil dihapus.'
    if (editingItem.value?.id === item.id) {
      resetForm()
    }
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menghapus portofolio.'
  } finally {
    busyId.value = null
  }
}

onMounted(loadData)
onBeforeUnmount(revokePreview)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Portofolio Freelancer</h1>
        <p class="page-subtitle">
          Unggah bukti hasil pekerjaan atau karya terbaik Anda untuk meningkatkan kepercayaan customer.
        </p>
      </div>
      <div class="actions-row">
        <RouterLink v-if="myProfileId" :to="`/profil-freelancer/${myProfileId}`" class="btn btn-secondary btn-sm">
          Lihat Profil Publik
        </RouterLink>
        <RouterLink to="/freelancer/keahlian" class="btn btn-caramel btn-sm">
          Kelola Keahlian
        </RouterLink>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success" role="status">{{ successMessage }}</div>

    <div class="portfolio-layout">
      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="image" :size="18" />
            Galeri Karya Saya
          </h2>
          <span class="count-pill">{{ portfolios.length }} karya</span>
        </div>

        <div class="card-panel-body">
          <div v-if="loading" class="empty-state">Memuat galeri portofolio...</div>
          <div v-else-if="portfolios.length === 0" class="empty-state">
            Belum ada portofolio yang diunggah. Tambahkan karya pertama Anda di formulir sebelah kanan.
          </div>
          <div v-else class="gallery-grid">
            <article v-for="item in portfolios" :key="item.id" class="portfolio-card">
              <div class="cover-wrap">
                <img
                  :src="resolveMediaUrl(item.image_url)"
                  :alt="`Portofolio ${item.title}`"
                  loading="lazy"
                />
                <span v-if="item.category?.name" class="cat-badge">{{ item.category.name }}</span>
              </div>

              <div class="card-content">
                <h3>{{ item.title }}</h3>
                <p class="card-desc">{{ item.description }}</p>

                <a
                  v-if="item.link_url"
                  :href="item.link_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="card-link ext-link"
                >
                  Buka Tautan Karya ↗
                </a>

                <div class="actions-row card-actions">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="busyId === item.id"
                    @click="startEdit(item)"
                  >
                    Ubah
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="busyId === item.id"
                    @click="handleDelete(item)"
                  >
                    Hapus
                  </button>
                </div>
              </div>
            </article>
          </div>
        </div>
      </section>

      <aside class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            {{ editingItem ? 'Ubah Portofolio' : 'Tambah Portofolio Baru' }}
          </h2>
        </div>

        <form class="card-panel-body form-stack" @submit.prevent="handleSubmit">
          <div class="form-group">
            <label class="form-label" for="portfolio_title">Judul karya *</label>
            <input
              id="portfolio_title"
              v-model="form.title"
              type="text"
              class="form-input"
              required
              minlength="3"
              maxlength="150"
              placeholder="Contoh: Desain Poster Seminar FKI"
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="portfolio_category">Kategori terkait</label>
            <select id="portfolio_category" v-model="form.category_id" class="form-select">
              <option value="">Umum / Tanpa kategori khusus</option>
              <option v-for="cat in categories" :key="cat.id" :value="String(cat.id)">
                {{ cat.name }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="portfolio_desc">Deskripsi singkat *</label>
            <textarea
              id="portfolio_desc"
              v-model="form.description"
              class="form-textarea"
              required
              minlength="5"
              maxlength="2000"
              placeholder="Jelaskan hasil pekerjaan, alat/metode, atau kecepatan penyelesaian."
            />
          </div>

          <div class="form-group">
            <label class="form-label" for="portfolio_image">
              Foto / gambar karya {{ editingItem ? '(opsional untuk mengganti)' : '*' }}
            </label>
            <input
              id="portfolio_image"
              ref="fileInput"
              type="file"
              class="form-input file-input"
              accept="image/jpeg,image/png,image/webp"
              @change="handleFileChange"
            />
            <span class="form-hint">Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.</span>
          </div>

          <div v-if="activePreviewUrl" class="preview-box">
            <img :src="activePreviewUrl" alt="Pratinjau gambar portofolio" />
          </div>

          <div class="form-group">
            <label class="form-label" for="portfolio_link">Tautan eksternal (opsional)</label>
            <input
              id="portfolio_link"
              v-model="form.link_url"
              type="url"
              class="form-input"
              maxlength="500"
              placeholder="https://drive.google.com/..."
            />
          </div>

          <div class="actions-row">
            <button type="submit" class="btn btn-primary" :disabled="saving">
              {{ saving ? 'Mengunggah...' : editingItem ? 'Simpan Perubahan' : 'Unggah Portofolio' }}
            </button>
            <button v-if="editingItem" type="button" class="btn btn-secondary" @click="resetForm">
              Batal
            </button>
          </div>
        </form>
      </aside>
    </div>
  </main>
</template>

<style scoped>
.portfolio-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.gallery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 16px;
}

.portfolio-card {
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--field);
}

.cover-wrap {
  position: relative;
  aspect-ratio: 16 / 10;
  background: var(--soft);
  overflow: hidden;
}

.cover-wrap img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cat-badge {
  position: absolute;
  top: 10px;
  left: 10px;
  padding: 4px 10px;
  border-radius: 99px;
  background: rgba(110, 65, 39, 0.92);
  color: var(--cream);
  font-size: 11.5px;
  font-weight: 700;
}

.card-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 14px;
}

.card-content h3 {
  font-size: 15px;
  font-weight: 800;
  color: var(--ink);
}

.card-desc {
  margin: 0;
  font-size: 13.5px;
  color: #5c4333;
  line-height: 1.45;
}

.ext-link {
  font-size: 13px;
  align-self: flex-start;
}

.card-actions {
  margin-top: auto;
  padding-top: 6px;
}

.form-stack {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.file-input {
  padding: 9px 12px;
  font-size: 14px;
}

.preview-box {
  border: 1px solid var(--line);
  border-radius: 12px;
  overflow: hidden;
  aspect-ratio: 16 / 10;
  background: var(--soft);
}

.preview-box img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

@media (max-width: 980px) {
  .portfolio-layout {
    grid-template-columns: 1fr;
  }
}
</style>
