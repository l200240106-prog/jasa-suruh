<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { useSession } from '../composables/useSession'
import { errorText, updatePassword, updateProfile } from '../lib/accountApi'
import { formatRating, initials } from '../lib/formatters'

const router = useRouter()
const { currentUser, accountRole, setUser, logout } = useSession()

const form = ref({ name: '', phone: '' })
const photoFile = ref(null)
const photoPreview = ref('')
const savingProfile = ref(false)
const profileMessage = ref('')
const profileError = ref('')

const passwordForm = ref({ current_password: '', password: '', password_confirmation: '' })
const savingPassword = ref(false)
const passwordMessage = ref('')
const passwordError = ref('')

const FREELANCER_STATUS = {
  pending: { label: 'Menunggu verifikasi', tone: 'warning' },
  approved: { label: 'Terverifikasi', tone: 'success' },
  suspended: { label: 'Ditangguhkan', tone: 'danger' },
}

const freelancer = computed(() => currentUser.value?.freelancer || null)
const avatarSrc = computed(() => photoPreview.value || currentUser.value?.photo_url || '')

watch(
  currentUser,
  (user) => {
    form.value = { name: user?.name || '', phone: user?.phone || '' }
  },
  { immediate: true },
)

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

async function saveProfile() {
  savingProfile.value = true
  profileMessage.value = ''
  profileError.value = ''
  const data = new FormData()
  data.append('name', form.value.name)
  data.append('phone', form.value.phone)
  if (photoFile.value) data.append('photo', photoFile.value)
  try {
    const res = await updateProfile(data)
    setUser(res.data)
    revokePreview()
    photoFile.value = null
    photoPreview.value = ''
    profileMessage.value = 'Profil berhasil disimpan.'
  } catch (error) {
    profileError.value = errorText(error, 'Gagal menyimpan profil.')
  } finally {
    savingProfile.value = false
  }
}

async function savePassword() {
  savingPassword.value = true
  passwordMessage.value = ''
  passwordError.value = ''
  try {
    const res = await updatePassword(passwordForm.value)
    passwordMessage.value = res?.message || 'Password berhasil diganti.'
    passwordForm.value = { current_password: '', password: '', password_confirmation: '' }
  } catch (error) {
    passwordError.value = errorText(error, 'Gagal mengganti password.')
  } finally {
    savingPassword.value = false
  }
}

async function handleLogout() {
  await logout()
  router.replace({ name: 'login' })
}
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Profil Saya</h1>
        <p class="page-subtitle">Data ini dilihat freelancer atau customer yang bertransaksi denganmu.</p>
      </div>
      <button type="button" class="btn btn-secondary" @click="handleLogout">
        <AppIcon name="logout" :size="18" /> Keluar
      </button>
    </div>

    <div class="profile-grid">
      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title"><AppIcon name="user" :size="18" /> Data Diri</h2>
        </div>
        <form class="card-panel-body stack" @submit.prevent="saveProfile">
          <div v-if="profileMessage" class="alert alert-success">{{ profileMessage }}</div>
          <div v-if="profileError" class="alert alert-error">{{ profileError }}</div>

          <div class="photo-row">
            <div class="avatar big">
              <img v-if="avatarSrc" :src="avatarSrc" alt="Foto profil" />
              <template v-else>{{ initials(currentUser?.name) }}</template>
            </div>
            <label class="btn btn-secondary btn-sm">
              <AppIcon name="camera" :size="16" /> Pilih foto
              <input type="file" accept="image/*" hidden @change="pickPhoto" />
            </label>
            <span class="form-hint">JPG/PNG, maksimal 2 MB.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="profile-name">Nama</label>
            <input id="profile-name" v-model.trim="form.name" class="form-input" required />
          </div>
          <div class="form-group">
            <label class="form-label" for="profile-email">Email</label>
            <input id="profile-email" :value="currentUser?.email" class="form-input" disabled />
            <span class="form-hint">Email dipakai untuk masuk dan tidak bisa diubah.</span>
          </div>
          <div class="form-group">
            <label class="form-label" for="profile-phone">Nomor WhatsApp</label>
            <input id="profile-phone" v-model.trim="form.phone" class="form-input" type="tel" required />
          </div>

          <button type="submit" class="btn btn-primary" :disabled="savingProfile">
            {{ savingProfile ? 'Menyimpan...' : 'Simpan Profil' }}
          </button>
        </form>
      </section>

      <div class="stack">
        <section v-if="accountRole !== 'admin'" class="card-panel">
          <div class="card-panel-header">
            <h2 class="card-panel-title"><AppIcon name="star" :size="18" /> Freelancer</h2>
            <StatusBadge
              v-if="freelancer"
              :label="FREELANCER_STATUS[freelancer.status]?.label || freelancer.status"
              :tone="FREELANCER_STATUS[freelancer.status]?.tone"
            />
          </div>
          <div class="card-panel-body stack">
            <template v-if="!freelancer">
              <p class="muted">Punya waktu luang? Daftar jadi freelancer dan terima suruhan dari mahasiswa lain.</p>
              <RouterLink to="/daftar-freelancer" class="btn btn-caramel">Daftar Jadi Freelancer</RouterLink>
            </template>
            <template v-else-if="freelancer.status === 'approved'">
              <div class="summary-line"><span class="muted">Rating</span><strong>{{ formatRating(freelancer) }}</strong></div>
              <div class="summary-line"><span class="muted">Job selesai</span><strong>{{ freelancer.completed_count }}</strong></div>
              <div class="summary-line">
                <span class="muted">Siap disuruh</span>
                <strong>{{ freelancer.is_available ? 'Aktif' : 'Nonaktif' }}</strong>
              </div>
              <RouterLink to="/freelancer/status" class="btn btn-secondary">Atur Status &amp; Posisi</RouterLink>
            </template>
            <RouterLink v-else to="/daftar-freelancer" class="btn btn-secondary">Lihat Status Pendaftaran</RouterLink>
          </div>
        </section>

        <section class="card-panel">
          <div class="card-panel-header">
            <h2 class="card-panel-title"><AppIcon name="shield" :size="18" /> Ganti Password</h2>
          </div>
          <form class="card-panel-body stack" @submit.prevent="savePassword">
            <div v-if="passwordMessage" class="alert alert-success">{{ passwordMessage }}</div>
            <div v-if="passwordError" class="alert alert-error">{{ passwordError }}</div>
            <div class="form-group">
              <label class="form-label" for="pw-current">Password saat ini</label>
              <input
                id="pw-current"
                v-model="passwordForm.current_password"
                class="form-input"
                type="password"
                autocomplete="current-password"
                required
              />
            </div>
            <div class="form-group">
              <label class="form-label" for="pw-new">Password baru</label>
              <input
                id="pw-new"
                v-model="passwordForm.password"
                class="form-input"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
              />
              <span class="form-hint">Minimal 8 karakter, berisi huruf dan angka.</span>
            </div>
            <div class="form-group">
              <label class="form-label" for="pw-confirm">Ulangi password baru</label>
              <input
                id="pw-confirm"
                v-model="passwordForm.password_confirmation"
                class="form-input"
                type="password"
                autocomplete="new-password"
                required
              />
            </div>
            <button type="submit" class="btn btn-primary" :disabled="savingPassword">
              {{ savingPassword ? 'Menyimpan...' : 'Ganti Password' }}
            </button>
          </form>
        </section>

        <RouterLink v-if="accountRole === 'customer'" to="/titik" class="card-panel shortcut">
          <AppIcon name="pin" />
          <span><b>Titik Tersimpan</b><small>Simpan alamat kos, fakultas, atau tempat favorit.</small></span>
        </RouterLink>
      </div>
    </div>
  </main>
</template>

<style scoped>
.profile-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
  gap: 20px;
  align-items: start;
}

.stack {
  display: grid;
  gap: 14px;
}

.photo-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 14px;
}

.avatar.big {
  width: 84px;
  height: 84px;
  overflow: hidden;
  font-size: 28px;
}

.avatar.big img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.shortcut {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px 20px;
  color: var(--brown);
}

.shortcut small {
  display: block;
  color: var(--mute);
}

@media (max-width: 900px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }
}
</style>
