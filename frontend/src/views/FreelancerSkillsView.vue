<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { useSession } from '../composables/useSession'
import { getCategories } from '../lib/ordersApi'
import {
  createFreelancerSkill,
  deleteFreelancerSkill,
  listFreelancerSkills,
  updateFreelancerSkill,
} from '../lib/atnanApi'
import { formatRupiah } from '../lib/formatters'

const { currentUser } = useSession()

const skills = ref([])
const categories = ref([])
const loading = ref(true)
const saving = ref(false)
const busyId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')

const editingSkill = ref(null)
const form = ref({
  category_id: '',
  start_price: '',
  experience: '',
})

const myProfileId = computed(() => currentUser.value?.freelancer_profile?.id || null)

const existingCategoryIds = computed(
  () => new Set(skills.value.map((item) => String(item.category_id))),
)

const availableCategories = computed(() =>
  categories.value.filter((cat) => !existingCategoryIds.value.has(String(cat.id))),
)

const selectedCategory = computed(() => {
  if (editingSkill.value) {
    return editingSkill.value.category || null
  }
  return categories.value.find((cat) => String(cat.id) === String(form.value.category_id)) || null
})

function resetForm() {
  editingSkill.value = null
  const firstAvailable = availableCategories.value[0]
  form.value = {
    category_id: firstAvailable ? String(firstAvailable.id) : '',
    start_price: firstAvailable ? String(firstAvailable.min_price) : '',
    experience: '',
  }
}

function startEdit(skill) {
  editingSkill.value = skill
  form.value = {
    category_id: String(skill.category_id),
    start_price: skill.start_price !== null && skill.start_price !== undefined ? String(skill.start_price) : '',
    experience: skill.experience || '',
  }
  errorMessage.value = ''
  successMessage.value = ''
}

function handleCategoryChange() {
  if (selectedCategory.value && !form.value.start_price) {
    form.value.start_price = String(selectedCategory.value.min_price)
  }
}

async function loadData() {
  loading.value = true
  errorMessage.value = ''

  try {
    const [skillRes, catRes] = await Promise.all([listFreelancerSkills(), getCategories()])
    skills.value = skillRes?.data || []
    categories.value = catRes?.data || []
    if (!editingSkill.value) {
      resetForm()
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat daftar keahlian.'
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  saving.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const parsedPrice = form.value.start_price === '' ? null : Number(form.value.start_price)
    const cleanExperience = form.value.experience.trim() || null

    if (editingSkill.value) {
      const res = await updateFreelancerSkill(editingSkill.value.id, {
        start_price: parsedPrice,
        experience: cleanExperience,
      })
      successMessage.value = res?.message || 'Keahlian berhasil diperbarui.'
    } else {
      const res = await createFreelancerSkill({
        category_id: Number(form.value.category_id),
        start_price: parsedPrice,
        experience: cleanExperience,
      })
      successMessage.value = res?.message || 'Keahlian berhasil ditambahkan.'
    }

    editingSkill.value = null
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyimpan keahlian.'
  } finally {
    saving.value = false
  }
}

async function handleDelete(skill) {
  const catName = skill.category?.name || 'kategori ini'
  if (!window.confirm(`Hapus keahlian "${catName}" dari profil Anda?`)) return

  busyId.value = skill.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await deleteFreelancerSkill(skill.id)
    successMessage.value = res?.message || 'Keahlian berhasil dihapus.'
    if (editingSkill.value?.id === skill.id) {
      editingSkill.value = null
    }
    await loadData()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menghapus keahlian.'
  } finally {
    busyId.value = null
  }
}

onMounted(loadData)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Keahlian Freelancer</h1>
        <p class="page-subtitle">
          Tentukan kategori jasa yang Anda kuasai beserta tarif mulai agar muncul di rekomendasi pesanan customer.
        </p>
      </div>
      <div class="actions-row">
        <RouterLink v-if="myProfileId" :to="`/profil-freelancer/${myProfileId}`" class="btn btn-secondary btn-sm">
          Lihat Profil Publik
        </RouterLink>
        <RouterLink to="/freelancer/portofolio" class="btn btn-caramel btn-sm">
          Kelola Portofolio
        </RouterLink>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success" role="status">{{ successMessage }}</div>

    <div class="skills-layout">
      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="award" :size="18" />
            Daftar Keahlian Saya
          </h2>
          <span class="count-pill">{{ skills.length }} keahlian</span>
        </div>

        <div class="card-panel-body">
          <div v-if="loading" class="empty-state">Memuat daftar keahlian...</div>
          <div v-else-if="skills.length === 0" class="empty-state">
            Anda belum menambahkan keahlian. Pilih minimal satu kategori jasa di samping agar dapat direkomendasikan ke customer.
          </div>
          <div v-else class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Kategori Jasa</th>
                  <th>Tarif Mulai</th>
                  <th>Pengalaman</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="skill in skills" :key="skill.id">
                  <td data-l="Kategori Jasa">
                    <div class="cat-cell">
                      <strong>{{ skill.category?.name || 'Kategori' }}</strong>
                      <span class="sub-text">
                        Min. kategori {{ formatRupiah(skill.category?.min_price ?? 0) }}
                      </span>
                    </div>
                  </td>
                  <td data-l="Tarif Mulai" class="price-cell">
                    {{ skill.start_price !== null ? formatRupiah(skill.start_price) : 'Sesuai nego' }}
                  </td>
                  <td data-l="Pengalaman">
                    <span class="exp-text">{{ skill.experience || 'Belum ada catatan pengalaman.' }}</span>
                  </td>
                  <td data-l="Aksi">
                    <div class="actions-row">
                      <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        :disabled="busyId === skill.id"
                        @click="startEdit(skill)"
                      >
                        Ubah
                      </button>
                      <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        :disabled="busyId === skill.id"
                        @click="handleDelete(skill)"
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
            {{ editingSkill ? `Ubah Keahlian: ${editingSkill.category?.name}` : 'Tambah Keahlian Baru' }}
          </h2>
        </div>

        <form class="card-panel-body form-stack" @submit.prevent="handleSubmit">
          <div v-if="!editingSkill" class="form-group">
            <label class="form-label" for="skill_category">Kategori jasa *</label>
            <select
              id="skill_category"
              v-model="form.category_id"
              class="form-select"
              required
              :disabled="availableCategories.length === 0"
              @change="handleCategoryChange"
            >
              <option value="" disabled>
                {{ availableCategories.length === 0 ? 'Semua kategori aktif sudah dipilih' : 'Pilih kategori' }}
              </option>
              <option v-for="cat in availableCategories" :key="cat.id" :value="String(cat.id)">
                {{ cat.name }} (Min. {{ formatRupiah(cat.min_price) }})
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="skill_start_price">Tarif mulai (Rp)</label>
            <input
              id="skill_start_price"
              v-model="form.start_price"
              type="number"
              class="form-input"
              :min="selectedCategory?.min_price ?? 0"
              step="500"
              :placeholder="selectedCategory ? String(selectedCategory.min_price) : '5000'"
            />
            <span v-if="selectedCategory" class="form-hint">
              Minimal {{ formatRupiah(selectedCategory.min_price) }} sesuai batas kategori. Kosongkan jika fleksibel lewat nego.
            </span>
          </div>

          <div class="form-group">
            <label class="form-label" for="skill_experience">Catatan pengalaman singkat</label>
            <textarea
              id="skill_experience"
              v-model="form.experience"
              class="form-textarea"
              maxlength="255"
              placeholder="Contoh: Hafal area Kampus 1 dan 2, siap bawa pesanan dengan boks motor."
            />
            <span class="form-hint">{{ form.experience.length }}/255 karakter</span>
          </div>

          <div class="actions-row">
            <button
              type="submit"
              class="btn btn-primary"
              :disabled="saving || (!editingSkill && availableCategories.length === 0)"
            >
              {{ saving ? 'Menyimpan...' : editingSkill ? 'Simpan Perubahan' : 'Tambah Keahlian' }}
            </button>
            <button v-if="editingSkill" type="button" class="btn btn-secondary" @click="resetForm">
              Batal
            </button>
          </div>
        </form>
      </aside>
    </div>
  </main>
</template>

<style scoped>
.skills-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.cat-cell {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.sub-text {
  font-size: 12px;
  color: #6b4f3d;
}

.price-cell {
  font-weight: 700;
  color: var(--brown);
  white-space: nowrap;
}

.exp-text {
  font-size: 13.5px;
  color: var(--ink);
}

.form-stack {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

@media (max-width: 960px) {
  .skills-layout {
    grid-template-columns: 1fr;
  }
}
</style>
