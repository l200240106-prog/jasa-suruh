<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import StatusBadge from '../components/StatusBadge.vue'
import { startNegotiation } from '../lib/ordersApi'
import {
  getOrderRecommendations,
  refreshOrderRecommendations,
  skipOrderRecommendation,
} from '../lib/atnanApi'
import {
  formatRating,
  formatRupiah,
  initials,
  orderCode,
  orderStatusLabel,
  orderStatusTone,
} from '../lib/formatters'

const route = useRoute()
const router = useRouter()

const payload = ref(null)
const loading = ref(true)
const refreshing = ref(false)
const busyFreelancerId = ref(null)
const busyRecId = ref(null)
const errorMessage = ref('')
const successMessage = ref('')

const order = computed(() => payload.value?.order || null)
const recommendations = computed(() => payload.value?.recommendations || [])
const otherFreelancers = computed(() => payload.value?.other_freelancers || [])
const canInteract = computed(() => Boolean(payload.value?.can_interact))
const canRefresh = computed(() => Boolean(payload.value?.can_refresh))
const maxActiveJobs = computed(() => Number(payload.value?.max_active_jobs || 3))

function profileRouteFor(freelancerProfileId) {
  return canInteract.value
    ? { path: `/profil-freelancer/${freelancerProfileId}`, query: { order: String(route.params.id) } }
    : `/profil-freelancer/${freelancerProfileId}`
}

function tierMeta(tier) {
  switch (Number(tier)) {
    case 0:
      return { label: 'Prioritas 0 · Belum dapat job', cls: 'tier-0' }
    case 1:
      return { label: 'Prioritas 1 · Beban ringan', cls: 'tier-1' }
    case 2:
      return { label: 'Prioritas 2 · Beban sedang', cls: 'tier-2' }
    default:
      return { label: 'Prioritas 3 · Beban tinggi', cls: 'tier-3' }
  }
}

async function loadRecommendations() {
  loading.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await getOrderRecommendations(route.params.id)
    payload.value = res?.data || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat rekomendasi freelancer.'
  } finally {
    loading.value = false
  }
}

async function handleRefresh() {
  if (!canRefresh.value) return
  refreshing.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await refreshOrderRecommendations(route.params.id)
    payload.value = res?.data || null
    successMessage.value = res?.message || 'Daftar rekomendasi diperbarui.'
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat ulang rekomendasi.'
  } finally {
    refreshing.value = false
  }
}

async function handleSkip(rec) {
  busyRecId.value = rec.id
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await skipOrderRecommendation(route.params.id, rec.id)
    rec.status = res?.data?.status || 'skipped'
    successMessage.value = 'Freelancer ditandai dilewati. Tekan Muat Ulang untuk mengambil kandidat lain.'
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal melewati rekomendasi.'
  } finally {
    busyRecId.value = null
  }
}

async function handleStartNegotiation(freelancerProfileId) {
  busyFreelancerId.value = freelancerProfileId
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const res = await startNegotiation(route.params.id, {
      freelancer_profile_id: Number(freelancerProfileId),
    })
    const negoId = res?.data?.id
    if (negoId) {
      router.push(`/nego/${negoId}`)
      return
    }
    await loadRecommendations()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memulai negosiasi.'
  } finally {
    busyFreelancerId.value = null
  }
}

onMounted(loadRecommendations)
watch(() => route.params.id, loadRecommendations)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">
          Rekomendasi Freelancer {{ order ? orderCode(order.id) : '' }}
        </h1>
        <p class="page-subtitle">
          Sistem memprioritaskan freelancer sesuai kategori dengan beban kerja paling sedikit dalam 30 hari terakhir.
        </p>
      </div>
      <div class="actions-row">
        <RouterLink :to="`/pesanan/${route.params.id}`" class="btn btn-secondary btn-sm">
          Detail Pesanan
        </RouterLink>
        <button
          type="button"
          class="btn btn-caramel btn-sm"
          :disabled="refreshing || loading || !canRefresh"
          :title="canRefresh ? 'Acak ulang kandidat dari prioritas tertinggi' : 'Rekomendasi sudah terkunci karena negosiasi sudah dimulai'"
          @click="handleRefresh"
        >
          <AppIcon name="refresh" :size="16" />
          {{ refreshing ? 'Memperbarui...' : 'Muat Ulang Rekomendasi' }}
        </button>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success" role="status">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Menghitung rekomendasi pemerataan beban kerja...</div>

    <template v-else-if="order">
      <section class="card order-strip" aria-label="Ringkasan pesanan">
        <div class="strip-main">
          <div class="strip-top">
            <span class="count-pill">{{ order.category?.name || 'Kategori' }}</span>
            <StatusBadge :label="orderStatusLabel(order.status)" :tone="orderStatusTone(order.status)" />
          </div>
          <p class="strip-desc">{{ order.description }}</p>
          <div class="strip-route">
            <span>{{ order.pickup_name }}</span>
            <span aria-hidden="true">→</span>
            <span>{{ order.dropoff_name }}</span>
            <span>· {{ order.distance_km }} km</span>
          </div>
        </div>
        <div class="strip-budget">
          <span class="sub-text">Anggaran awal</span>
          <strong>{{ order.budget ? formatRupiah(order.budget) : 'Via nego' }}</strong>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="award" :size="18" />
            Top 5 Rekomendasi Pemerataan Beban
          </h2>
          <span class="count-pill">{{ recommendations.length }} kandidat</span>
        </div>

        <div class="card-panel-body">
          <div v-if="recommendations.length === 0" class="empty-state">
            Belum ada freelancer aktif dengan keahlian {{ order.category?.name }} yang tersedia saat ini.
            Anda dapat mengubah pesanan atau cek kembali beberapa saat lagi.
          </div>

          <div v-else class="rec-grid">
            <article
              v-for="rec in recommendations"
              :key="rec.id"
              class="rec-card"
              :class="{
                'is-skipped': rec.status === 'skipped',
                'is-chosen': rec.status === 'chosen',
              }"
            >
              <div class="rec-top">
                <span class="rank-pill">#{{ rec.rank }}</span>
                <span class="tier-badge" :class="tierMeta(rec.priority_tier).cls">
                  {{ tierMeta(rec.priority_tier).label }}
                </span>
                <span v-if="rec.status === 'chosen'" class="state-badge state-chosen">Dipilih</span>
                <span v-else-if="rec.status === 'skipped'" class="state-badge state-skipped">Dilewati</span>
              </div>

              <div class="rec-profile">
                <span class="avatar">{{ initials(rec.freelancer_profile?.user?.name) }}</span>
                <div>
                  <RouterLink
                    :to="profileRouteFor(rec.freelancer_profile_id)"
                    class="profile-name"
                  >
                    {{ rec.freelancer_profile?.user?.name || 'Freelancer' }}
                  </RouterLink>
                  <div class="sub-text">
                    {{ rec.freelancer_profile?.user?.prodi || 'Mahasiswa UMS' }}
                    <span v-if="rec.freelancer_profile?.position_name">
                      · {{ rec.freelancer_profile.position_name }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="rec-stats">
                <div>
                  <span class="stat-k">Rating</span>
                  <strong>★ {{ formatRating(rec.freelancer_profile) }}</strong>
                </div>
                <div>
                  <span class="stat-k">Beban 30 hari</span>
                  <strong>{{ rec.load_count }} job</strong>
                </div>
                <div>
                  <span class="stat-k">Slot aktif</span>
                  <strong>{{ rec.freelancer_profile?.active_jobs_count ?? 0 }}/{{ maxActiveJobs }}</strong>
                </div>
              </div>

              <div class="skill-info">
                <div class="skill-price">
                  Tarif mulai:
                  <strong>
                    {{ rec.skill?.start_price !== null && rec.skill?.start_price !== undefined ? formatRupiah(rec.skill.start_price) : 'Sesuai nego' }}
                  </strong>
                </div>
                <p v-if="rec.skill?.experience" class="skill-note">{{ rec.skill.experience }}</p>
              </div>

              <div class="actions-row rec-actions">
                <RouterLink
                  v-if="rec.negotiation_id"
                  :to="`/nego/${rec.negotiation_id}`"
                  class="btn btn-primary btn-sm"
                >
                  Lanjut Negosiasi
                </RouterLink>
                <button
                  v-else-if="canInteract"
                  type="button"
                  class="btn btn-primary btn-sm"
                  :disabled="busyFreelancerId === rec.freelancer_profile_id"
                  @click="handleStartNegotiation(rec.freelancer_profile_id)"
                >
                  {{ busyFreelancerId === rec.freelancer_profile_id ? 'Membuka...' : 'Pilih & Nego' }}
                </button>

                <RouterLink
                  :to="profileRouteFor(rec.freelancer_profile_id)"
                  class="btn btn-secondary btn-sm"
                >
                  Lihat Profil
                </RouterLink>

                <button
                  v-if="canInteract && rec.status === 'shown'"
                  type="button"
                  class="btn btn-secondary btn-sm"
                  :disabled="busyRecId === rec.id"
                  @click="handleSkip(rec)"
                >
                  Lewati
                </button>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section v-if="otherFreelancers.length > 0" class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">Freelancer Lain di Kategori {{ order.category?.name }}</h2>
          <span class="count-pill">{{ otherFreelancers.length }} lainnya</span>
        </div>

        <div class="card-panel-body">
          <div class="others-list">
            <article v-for="fl in otherFreelancers" :key="fl.freelancer_profile_id" class="other-row">
              <div class="other-left">
                <span class="avatar">{{ initials(fl.user?.name) }}</span>
                <div>
                  <div class="other-head">
                    <RouterLink :to="profileRouteFor(fl.freelancer_profile_id)" class="profile-name">
                      {{ fl.user?.name || 'Freelancer' }}
                    </RouterLink>
                    <span class="tier-badge" :class="tierMeta(fl.priority_tier).cls">
                      {{ fl.load_count }} job / 30 hari
                    </span>
                  </div>
                  <div class="sub-text">
                    ★ {{ formatRating(fl) }} · {{ fl.user?.prodi || 'UMS' }} · Tarif mulai
                    {{ fl.skill?.start_price !== null && fl.skill?.start_price !== undefined ? formatRupiah(fl.skill.start_price) : 'nego' }}
                  </div>
                </div>
              </div>

              <div class="actions-row">
                <RouterLink :to="profileRouteFor(fl.freelancer_profile_id)" class="btn btn-secondary btn-sm">
                  Profil
                </RouterLink>
                <RouterLink v-if="fl.negotiation_id" :to="`/nego/${fl.negotiation_id}`" class="btn btn-primary btn-sm">
                  Lanjut Nego
                </RouterLink>
                <button
                  v-else-if="canInteract"
                  type="button"
                  class="btn btn-primary btn-sm"
                  :disabled="busyFreelancerId === fl.freelancer_profile_id"
                  @click="handleStartNegotiation(fl.freelancer_profile_id)"
                >
                  Pilih &amp; Nego
                </button>
              </div>
            </article>
          </div>
        </div>
      </section>
    </template>
  </main>
</template>

<style scoped>
.order-strip {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 14px;
}

.strip-main {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.strip-top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.strip-desc {
  margin: 0;
  font-weight: 700;
  color: var(--ink);
}

.strip-route {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  font-size: 13px;
  color: #6b4f3d;
}

.strip-budget {
  text-align: right;
}

.strip-budget strong {
  display: block;
  font-size: 20px;
  font-weight: 800;
  color: var(--brown);
}

.rec-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 16px;
}

.rec-card {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--field);
}

.rec-card.is-chosen {
  border-color: #166534;
  background: #f5fbf7;
}

.rec-card.is-skipped {
  background: #f5ede3;
  border-style: dashed;
}

.rec-top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}

.rank-pill {
  padding: 3px 9px;
  border-radius: 99px;
  background: var(--brown);
  color: var(--cream);
  font-size: 12px;
  font-weight: 800;
}

.tier-badge {
  display: inline-flex;
  align-items: center;
  padding: 3px 10px;
  border-radius: 99px;
  font-size: 11.5px;
  font-weight: 700;
}

.tier-0 {
  background: #e3f3e9;
  color: #166534;
}

.tier-1 {
  background: #f6e8d6;
  color: #5c351e;
}

.tier-2 {
  background: #fcebd5;
  color: #85400b;
}

.tier-3 {
  background: #fbe4e1;
  color: #99261b;
}

.state-badge {
  margin-left: auto;
  padding: 3px 9px;
  border-radius: 99px;
  font-size: 11.5px;
  font-weight: 700;
}

.state-chosen {
  background: #e3f3e9;
  color: #166534;
}

.state-skipped {
  background: #efe6dc;
  color: #5e4535;
}

.rec-profile {
  display: flex;
  align-items: center;
  gap: 12px;
}

.profile-name {
  font-weight: 800;
  color: var(--brown);
}

.profile-name:hover {
  text-decoration: underline;
}

.sub-text {
  font-size: 12.5px;
  color: #6b4f3d;
}

.rec-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  padding: 10px;
  border-radius: 12px;
  background: var(--card);
  border: 1px solid var(--line);
  text-align: center;
}

.stat-k {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: #6b4f3d;
}

.rec-stats strong {
  font-size: 13.5px;
  font-weight: 800;
  color: var(--ink);
}

.skill-info {
  font-size: 13px;
}

.skill-price strong {
  color: var(--brown);
}

.skill-note {
  margin: 4px 0 0;
  color: #5c4333;
  line-height: 1.4;
}

.rec-actions {
  margin-top: auto;
  padding-top: 4px;
}

.others-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.other-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.other-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.other-head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
</style>
