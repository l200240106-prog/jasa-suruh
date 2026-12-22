<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { startNegotiation } from '../lib/ordersApi'
import { getPublicFreelancer, resolveMediaUrl } from '../lib/atnanApi'
import { formatDateTime, formatRating, formatRupiah, initials, orderCode } from '../lib/formatters'

const route = useRoute()
const router = useRouter()

const profile = ref(null)
const loading = ref(true)
const startingNego = ref(false)
const errorMessage = ref('')

const orderIdFromQuery = computed(() => {
  const raw = route.query.order
  if (typeof raw !== 'string' || !/^\d+$/.test(raw)) return null
  return Number(raw)
})

const canStartNego = computed(
  () => Boolean(orderIdFromQuery.value && profile.value && profile.value.is_available && !profile.value.is_full),
)

const availabilityInfo = computed(() => {
  if (!profile.value) return { label: '', cls: '' }
  if (!profile.value.is_available) {
    return { label: 'Sedang Istirahat', cls: 'pill-muted' }
  }
  if (profile.value.is_full) {
    return { label: 'Slot Aktif Penuh', cls: 'pill-warn' }
  }
  return { label: 'Siap Menerima Job', cls: 'pill-ok' }
})

function goBack() {
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/')
  }
}

async function handleStartNegotiation() {
  if (!orderIdFromQuery.value || !profile.value) return
  startingNego.value = true
  errorMessage.value = ''

  try {
    const res = await startNegotiation(orderIdFromQuery.value, {
      freelancer_profile_id: profile.value.id,
    })
    const negoId = res?.data?.id
    if (negoId) {
      router.push(`/nego/${negoId}`)
      return
    }
    router.push(`/pesanan/${orderIdFromQuery.value}`)
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memulai negosiasi.'
  } finally {
    startingNego.value = false
  }
}

async function loadProfile() {
  loading.value = true
  errorMessage.value = ''
  profile.value = null

  try {
    const res = await getPublicFreelancer(route.params.id)
    profile.value = res?.data || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Profil freelancer tidak ditemukan.'
  } finally {
    loading.value = false
  }
}

onMounted(loadProfile)
watch(() => route.params.id, loadProfile)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Profil Publik Freelancer</h1>
        <p class="page-subtitle">Lihat keahlian, galeri portofolio, dan riwayat ulasan sebelum mulai bernegosiasi.</p>
      </div>
      <div class="actions-row">
        <button
          v-if="orderIdFromQuery && profile"
          type="button"
          class="btn btn-primary btn-sm"
          :disabled="!canStartNego || startingNego"
          :title="canStartNego ? 'Mulai chat negosiasi untuk pesanan ini' : 'Freelancer sedang istirahat atau slot aktif penuh'"
          @click="handleStartNegotiation"
        >
          {{ startingNego ? 'Membuka Chat...' : `Mulai Nego (${orderCode(orderIdFromQuery)})` }}
        </button>
        <button type="button" class="btn btn-secondary btn-sm" @click="goBack">
          ← Kembali
        </button>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">{{ errorMessage }}</div>
    <div v-if="loading" class="card empty-state">Memuat profil freelancer...</div>

    <template v-else-if="profile">
      <section class="card hero-profile">
        <div class="profile-identity">
          <div class="avatar avatar-lg">{{ initials(profile.user?.name) }}</div>
          <div class="identity-meta">
            <div class="name-row">
              <h2>{{ profile.user?.name || 'Freelancer' }}</h2>
              <span class="status-pill" :class="availabilityInfo.cls">{{ availabilityInfo.label }}</span>
            </div>
            <div class="meta-line">
              <span>{{ profile.user?.prodi || 'Mahasiswa UMS' }}</span>
              <span v-if="profile.position_name">· {{ profile.position_name }}</span>
            </div>
            <p class="bio-text">{{ profile.bio || 'Belum ada bio singkat dari freelancer ini.' }}</p>
          </div>
        </div>

        <div class="profile-metrics" aria-label="Statistik freelancer">
          <div class="metric-box">
            <span class="metric-label">Rating</span>
            <strong>★ {{ formatRating(profile) }}</strong>
            <small>{{ profile.rating_count }} ulasan</small>
          </div>
          <div class="metric-box">
            <span class="metric-label">Job Selesai</span>
            <strong>{{ profile.completed_count }}</strong>
            <small>Total selesai</small>
          </div>
          <div class="metric-box">
            <span class="metric-label">Slot Aktif</span>
            <strong>{{ profile.active_jobs_count }} / {{ profile.max_active_jobs }}</strong>
            <small>{{ profile.is_full ? 'Penuh saat ini' : 'Tersedia' }}</small>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="award" :size="18" />
            Daftar Keahlian &amp; Tarif Mulai
          </h2>
          <span class="count-pill">{{ profile.skills?.length || 0 }} keahlian</span>
        </div>
        <div class="card-panel-body">
          <div v-if="!profile.skills?.length" class="empty-state compact">
            Freelancer ini belum mencantumkan daftar keahlian kategori.
          </div>
          <div v-else class="skills-grid">
            <article v-for="skill in profile.skills" :key="skill.id" class="skill-card">
              <div class="skill-top">
                <h3>{{ skill.category?.name || 'Kategori Jasa' }}</h3>
                <span class="price-tag">
                  {{ skill.start_price !== null ? `Mulai ${formatRupiah(skill.start_price)}` : 'Sesuai nego' }}
                </span>
              </div>
              <p class="skill-exp">{{ skill.experience || 'Siap menerima pesanan pada kategori ini.' }}</p>
            </article>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="image" :size="18" />
            Galeri Portofolio
          </h2>
          <span class="count-pill">{{ profile.portfolios?.length || 0 }} karya</span>
        </div>
        <div class="card-panel-body">
          <div v-if="!profile.portfolios?.length" class="empty-state compact">
            Belum ada portofolio yang ditampilkan.
          </div>
          <div v-else class="gallery-grid">
            <article v-for="item in profile.portfolios" :key="item.id" class="portfolio-card">
              <div class="cover-wrap">
                <img
                  :src="resolveMediaUrl(item.image_url)"
                  :alt="`Portofolio ${item.title}`"
                  loading="lazy"
                />
                <span v-if="item.category?.name" class="cat-badge">{{ item.category.name }}</span>
              </div>
              <div class="portfolio-body">
                <h3>{{ item.title }}</h3>
                <p>{{ item.description }}</p>
                <a
                  v-if="item.link_url"
                  :href="item.link_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="card-link"
                >
                  Lihat Tautan Karya ↗
                </a>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section class="card-panel">
        <div class="card-panel-header">
          <h2 class="card-panel-title">
            <AppIcon name="star" :size="18" />
            Ulasan Customer
          </h2>
          <span class="count-pill">{{ profile.reviews?.length || 0 }} ulasan</span>
        </div>
        <div class="card-panel-body">
          <div v-if="!profile.reviews?.length" class="empty-state compact">
            Belum ada ulasan dari customer.
          </div>
          <div v-else class="reviews-list">
            <article v-for="review in profile.reviews" :key="review.id" class="review-item">
              <div class="review-head">
                <div class="reviewer">
                  <span class="avatar">{{ initials(review.customer?.name) }}</span>
                  <div>
                    <strong>{{ review.customer?.name || 'Customer' }}</strong>
                    <div class="review-meta">
                      {{ review.customer?.prodi || 'Mahasiswa UMS' }} · {{ formatDateTime(review.created_at) }}
                    </div>
                  </div>
                </div>
                <span class="rating-pill" :aria-label="`Rating ${review.rating} dari 5`">
                  ★ {{ review.rating }}/5
                </span>
              </div>
              <p class="review-comment">{{ review.comment || 'Customer memberikan penilaian tanpa komentar tertulis.' }}</p>
            </article>
          </div>
        </div>
      </section>
    </template>
  </main>
</template>

<style scoped>
.hero-profile {
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
  gap: 20px;
  align-items: center;
}

.profile-identity {
  display: flex;
  align-items: flex-start;
  gap: 16px;
}

.avatar-lg {
  width: 68px;
  height: 68px;
  font-size: 22px;
  color: #2b1b12;
}

.identity-meta {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.name-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.name-row h2 {
  font-size: 22px;
  font-weight: 800;
  color: var(--brown);
}

.meta-line {
  font-size: 13.5px;
  font-weight: 600;
  color: #6b4f3d;
}

.bio-text {
  margin: 4px 0 0;
  color: var(--ink);
  line-height: 1.5;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  padding: 4px 11px;
  border-radius: 99px;
  font-size: 12px;
  font-weight: 700;
}

.pill-ok {
  background: #e3f3e9;
  color: #166534;
}

.pill-warn {
  background: #fcebd5;
  color: #85400b;
}

.pill-muted {
  background: #efe6dc;
  color: #5e4535;
}

.profile-metrics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.metric-box {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
  text-align: center;
}

.metric-label {
  font-size: 12px;
  font-weight: 700;
  color: #6b4f3d;
}

.metric-box strong {
  font-size: 20px;
  font-weight: 800;
  color: var(--brown);
}

.metric-box small {
  font-size: 11.5px;
  color: #6b4f3d;
}

.skills-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 12px;
}

.skill-card {
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.skill-top {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 6px;
}

.skill-top h3 {
  font-size: 15px;
  font-weight: 800;
  color: var(--ink);
}

.price-tag {
  padding: 3px 10px;
  border-radius: 99px;
  background: var(--soft);
  color: var(--brown);
  font-size: 12px;
  font-weight: 700;
}

.skill-exp {
  margin: 8px 0 0;
  font-size: 13.5px;
  color: #5c4333;
}

.gallery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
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

.portfolio-body {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 14px;
}

.portfolio-body h3 {
  font-size: 15px;
  font-weight: 800;
}

.portfolio-body p {
  margin: 0;
  font-size: 13.5px;
  color: #5c4333;
}

.reviews-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.review-item {
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.review-head {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.reviewer {
  display: flex;
  align-items: center;
  gap: 10px;
}

.review-meta {
  font-size: 12px;
  color: #6b4f3d;
}

.rating-pill {
  padding: 4px 10px;
  border-radius: 99px;
  background: #fcebd5;
  color: #85400b;
  font-size: 12.5px;
  font-weight: 800;
}

.review-comment {
  margin: 10px 0 0;
  font-size: 14px;
  color: var(--ink);
}

.compact {
  padding: 18px;
}

@media (max-width: 900px) {
  .hero-profile {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 540px) {
  .profile-metrics {
    grid-template-columns: 1fr;
  }
}
</style>
