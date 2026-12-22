<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useSession } from '../composables/useSession'
import { errorText, registerFreelancer } from '../lib/accountApi'

const { currentUser, refreshSession } = useSession()

const bio = ref('')
const photoFile = ref(null)
const photoPreview = ref('')
const submitting = ref(false)
const errorMessage = ref('')

const profile = computed(() => currentUser.value?.freelancer || null)
const bioLength = computed(() => bio.value.trim().length)

const STATUS_INFO = {
  pending: {
    tone: 'warning',
    label: 'Menunggu verifikasi',
    text: 'Pengajuanmu sedang diperiksa admin. Kamu bisa menerima suruhan setelah disetujui.',
  },
  approved: {
    tone: 'success',
    label: 'Terverifikasi',
    text: 'Selamat, kamu sudah jadi freelancer Taskora. Nyalakan status Siap Disuruh agar muncul di rekomendasi.',
  },
  suspended: {
    tone: 'danger',
    label: 'Ditangguhkan',
    text: 'Akun freelancer kamu sedang ditangguhkan admin. Hubungi admin untuk informasi lebih lanjut.',
  },
}

function revokePreview() {
  if (photoPreview.value) URL.revokeObjectURL(photoPreview.value)
}

function pickPhoto(event) {
  const [file] = event.target.files || []
  revokePreview()
  photoFile.value = file || null
  photoPreview.value = file ? URL.createObjectURL(file) : ''
}

onBeforeUnmount(revokePreview)

async function submit() {
  if (!photoFile.value) {
    errorMessage.value = 'Foto wajib diunggah.'
    return
  }
  submitting.value = true
  errorMessage.value = ''
  const data = new FormData()
  data.append('bio', bio.value.trim())
  data.append('photo', photoFile.value)
  try {
    await registerFreelancer(data)
    await refreshSession()
  } catch (error) {
    errorMessage.value = errorText(error, 'Pendaftaran freelancer gagal.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Daftar Jadi Freelancer</h1>
        <p class="page-subtitle">Bantu teman kampus sambil dapat penghasilan tambahan.</p>
      </div>
    </div>

    <section v-if="profile" class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="star" :size="18" /> Status Pendaftaran</h2>
        <StatusBadge :label="STATUS_INFO[profile.status]?.label || profile.status" :tone="STATUS_INFO[profile.status]?.tone" />
      </div>
      <div class="card-panel-body status-body">
        <img v-if="profile.photo_url" :src="profile.photo_url" alt="Foto freelancer" class="photo" />
        <div class="status-text">
          <p>{{ STATUS_INFO[profile.status]?.text }}</p>
          <blockquote>{{ profile.bio }}</blockquote>
          <RouterLink v-if="profile.status === 'approved'" to="/freelancer/status" class="btn btn-primary">
            Atur Status Siap Disuruh
          </RouterLink>
        </div>
      </div>
    </section>

    <section v-else class="card-panel">
      <div class="card-panel-header">
        <h2 class="card-panel-title"><AppIcon name="doc" :size="18" /> Formulir Pendaftaran</h2>
      </div>
      <form class="card-panel-body form-body" @submit.prevent="submit">
        <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

        <div class="form-group">
          <label class="form-label" for="fl-bio">Bio singkat</label>
          <textarea
            id="fl-bio"
            v-model="bio"
            class="form-textarea"
            rows="5"
            minlength="20"
            maxlength="1000"
            placeholder="Contoh: Mahasiswa Informatika semester 5, biasa di Kampus 2. Siap bantu titip beli dan antar dokumen."
            required
          />
          <span class="form-hint">{{ bioLength }}/1000 karakter, minimal 20.</span>
        </div>

        <div class="form-group">
          <span class="form-label">Foto wajah</span>
          <div class="photo-row">
            <img v-if="photoPreview" :src="photoPreview" alt="Pratinjau foto" class="photo" />
            <label class="btn btn-secondary btn-sm">
              <AppIcon name="camera" :size="16" /> {{ photoFile ? 'Ganti foto' : 'Pilih foto' }}
              <input type="file" accept="image/*" hidden @change="pickPhoto" />
            </label>
          </div>
          <span class="form-hint">Foto jelas membantu customer mengenali kamu. Maksimal 2 MB.</span>
        </div>

        <div class="alert alert-warning">
          Setelah dikirim, status pendaftaranmu <b>pending</b> sampai disetujui admin.
        </div>

        <button type="submit" class="btn btn-primary" :disabled="submitting || bioLength < 20">
          {{ submitting ? 'Mengirim...' : 'Kirim Pendaftaran' }}
        </button>
      </form>
    </section>
  </main>
</template>

<style scoped>
.form-body {
  display: grid;
  gap: 16px;
}

.photo-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
}

.photo {
  width: 96px;
  height: 96px;
  flex: none;
  border-radius: 18px;
  object-fit: cover;
}

.status-body {
  display: flex;
  gap: 18px;
  align-items: flex-start;
}

.status-text {
  display: grid;
  gap: 12px;
}

.status-text p {
  margin: 0;
}

blockquote {
  margin: 0;
  padding: 12px 14px;
  border-left: 4px solid var(--caramel);
  border-radius: 10px;
  background: var(--soft);
  color: var(--ink);
}

@media (max-width: 640px) {
  .status-body {
    flex-direction: column;
  }
}
</style>
