<script setup>
import { onMounted, ref } from 'vue'
import AppIcon from '../components/AppIcon.vue'
import {
  errorText,
  getVerificationCounts,
  listVerifications,
  rejectVerification,
  setVerificationStatus,
} from '../lib/accountApi'
import { formatDateTime, formatRating, initials } from '../lib/formatters'

const tabs = [
  { key: 'pending', label: 'Menunggu' },
  { key: 'approved', label: 'Disetujui' },
  { key: 'suspended', label: 'Ditangguhkan' },
]

const activeTab = ref('pending')
const counts = ref({ pending: 0, approved: 0, suspended: 0 })
const profiles = ref([])
const loading = ref(true)
const busyId = ref(null)
const message = ref('')
const errorMessage = ref('')

async function loadCounts() {
  try {
    counts.value = await getVerificationCounts()
  } catch {
    // badge jumlah tidak wajib tampil
  }
}

async function load() {
  loading.value = true
  errorMessage.value = ''
  try {
    const requested = activeTab.value
    const res = await listVerifications(requested)
    if (requested === activeTab.value) profiles.value = res?.data || []
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal memuat pengajuan.')
  } finally {
    loading.value = false
  }
}

function selectTab(key) {
  activeTab.value = key
  load()
}

async function act(profile, action, successText) {
  busyId.value = profile.id
  message.value = ''
  errorMessage.value = ''
  try {
    await action()
    profiles.value = profiles.value.filter((item) => item.id !== profile.id)
    message.value = successText
    loadCounts()
  } catch (error) {
    errorMessage.value = errorText(error, 'Aksi gagal.')
  } finally {
    busyId.value = null
  }
}

function setStatus(profile, status, successText) {
  act(profile, () => setVerificationStatus(profile.id, status), successText)
}

function reject(profile) {
  if (!window.confirm(`Tolak pengajuan ${profile.user?.name}? Pengguna bisa mendaftar ulang nanti.`)) return
  act(profile, () => rejectVerification(profile.id), `Pengajuan ${profile.user?.name} ditolak.`)
}

onMounted(() => {
  loadCounts()
  load()
})
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Verifikasi Freelancer</h1>
        <p class="page-subtitle">Setujui, tolak, atau tangguhkan mahasiswa yang mendaftar jadi freelancer.</p>
      </div>
    </div>

    <div class="tabs" role="tablist" aria-label="Status verifikasi">
      <button
        v-for="tab in tabs"
        :key="tab.key"
        type="button"
        class="tab-btn"
        :class="{ active: activeTab === tab.key }"
        @click="selectTab(tab.key)"
      >
        {{ tab.label }} <span class="tab-count">{{ counts[tab.key] ?? 0 }}</span>
      </button>
    </div>

    <div v-if="message" class="alert alert-success">{{ message }}</div>
    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

    <div v-if="loading" class="card-panel empty-state">Memuat pengajuan...</div>
    <div v-else-if="profiles.length === 0" class="card-panel empty-state">Tidak ada data pada tab ini.</div>

    <div v-else class="verify-grid">
      <article v-for="profile in profiles" :key="profile.id" class="card-panel verify-card">
        <div class="verify-head">
          <div class="photo">
            <img v-if="profile.photo_url" :src="profile.photo_url" alt="" />
            <template v-else>{{ initials(profile.user?.name) }}</template>
          </div>
          <div>
            <b>{{ profile.user?.name }}</b>
            <small>{{ profile.user?.email }}</small>
            <small>WA {{ profile.user?.phone || '—' }}</small>
          </div>
        </div>

        <p class="bio">{{ profile.bio }}</p>

        <div class="meta muted">
          <span><AppIcon name="clock" :size="14" /> {{ formatDateTime(profile.created_at) }}</span>
          <span v-if="profile.status !== 'pending'"><AppIcon name="star" :size="14" /> {{ formatRating(profile) }} · {{ profile.completed_count }} job</span>
        </div>

        <div class="actions-row">
          <template v-if="profile.status === 'pending'">
            <button
              type="button"
              class="btn btn-success btn-sm"
              :disabled="busyId === profile.id"
              @click="setStatus(profile, 'approved', `${profile.user?.name} disetujui jadi freelancer.`)"
            >
              Setujui
            </button>
            <button type="button" class="btn btn-danger btn-sm" :disabled="busyId === profile.id" @click="reject(profile)">
              Tolak
            </button>
          </template>
          <button
            v-else-if="profile.status === 'approved'"
            type="button"
            class="btn btn-danger btn-sm"
            :disabled="busyId === profile.id"
            @click="setStatus(profile, 'suspended', `${profile.user?.name} ditangguhkan.`)"
          >
            Tangguhkan
          </button>
          <button
            v-else
            type="button"
            class="btn btn-success btn-sm"
            :disabled="busyId === profile.id"
            @click="setStatus(profile, 'approved', `${profile.user?.name} diaktifkan kembali.`)"
          >
            Aktifkan Kembali
          </button>
        </div>
      </article>
    </div>
  </main>
</template>

<style scoped>
.tab-count {
  display: inline-grid;
  place-items: center;
  min-width: 22px;
  margin-left: 6px;
  padding: 0 6px;
  border-radius: 99px;
  background: var(--soft);
  font-size: 12px;
}

.verify-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 16px;
}

.verify-card {
  display: grid;
  gap: 12px;
  padding: 18px;
}

.verify-head {
  display: flex;
  align-items: center;
  gap: 12px;
}

.verify-head small {
  display: block;
  color: var(--mute);
}

.photo {
  display: grid;
  place-items: center;
  width: 56px;
  height: 56px;
  flex: none;
  overflow: hidden;
  border-radius: 16px;
  background: var(--soft);
  font-weight: 800;
  color: var(--brown);
}

.photo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.bio {
  margin: 0;
  line-height: 1.5;
}

.meta {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  font-size: 13px;
}

.meta span {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
</style>
