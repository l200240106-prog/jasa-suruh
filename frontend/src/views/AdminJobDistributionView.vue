<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '../components/AppIcon.vue'
import { getAdminJobDistribution } from '../lib/atnanApi'
import { formatRating, initials } from '../lib/formatters'

function currentYearMonth() {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  return `${year}-${month}`
}

const selectedMonth = ref(currentYearMonth())
const report = ref(null)
const loading = ref(true)
const errorMessage = ref('')

const distribution = computed(() => report.value?.distribution || [])
const unassigned = computed(() => report.value?.unassigned_freelancers || [])
const summary = computed(() => report.value?.summary || {})

const maxJobs = computed(() => {
  const peak = distribution.value.reduce((max, row) => Math.max(max, Number(row.jobs_count || 0)), 0)
  return Math.max(peak, 1)
})

function tierInfo(tier) {
  switch (Number(tier)) {
    case 0:
      return { label: 'Tier 0 (0 job)', cls: 'tier-0' }
    case 1:
      return { label: 'Tier 1 (Ringan)', cls: 'tier-1' }
    case 2:
      return { label: 'Tier 2 (Sedang)', cls: 'tier-2' }
    default:
      return { label: 'Tier 3 (Tinggi)', cls: 'tier-3' }
  }
}

function barPercent(count) {
  const numeric = Number(count || 0)
  if (numeric <= 0) return 0
  return Math.max(6, Math.round((numeric / maxJobs.value) * 100))
}

async function loadReport() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await getAdminJobDistribution(selectedMonth.value)
    report.value = res?.data || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat laporan sebaran job.'
  } finally {
    loading.value = false
  }
}

onMounted(loadReport)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Laporan Sebaran Job (Admin)</h1>
        <p class="page-subtitle">
          Pantau pemerataan jumlah pekerjaan per freelancer setiap bulan dan deteksi freelancer yang belum mendapat job.
        </p>
      </div>

      <form class="month-picker" @submit.prevent="loadReport">
        <label class="form-label" for="report_month">Periode Bulan</label>
        <div class="month-controls">
          <input
            id="report_month"
            v-model="selectedMonth"
            type="month"
            class="form-input month-input"
            required
            @change="loadReport"
          />
          <button type="submit" class="btn btn-primary btn-sm" :disabled="loading">
            {{ loading ? 'Memuat...' : 'Tampilkan' }}
          </button>
        </div>
      </form>
    </div>

    <div v-if="errorMessage" class="alert alert-error" role="alert">
      {{ errorMessage }}
      <button type="button" class="btn btn-secondary btn-sm" @click="loadReport">Coba Lagi</button>
    </div>

    <div v-if="loading && !report" class="card empty-state">Memuat laporan sebaran job...</div>

    <template v-else-if="report">
      <section class="stats-grid" aria-label="Ringkasan sebaran job bulanan">
        <div class="stat-card">
          <div class="stat-label">Freelancer Terverifikasi</div>
          <div class="stat-value">{{ summary.total_freelancers ?? 0 }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Total Job ({{ report.month }})</div>
          <div class="stat-value">{{ summary.total_jobs ?? 0 }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Sudah Mendapat Job</div>
          <div class="stat-value">{{ summary.freelancers_with_jobs ?? 0 }}</div>
        </div>
        <div class="stat-card stat-highlight">
          <div class="stat-label">Belum Mendapat Job</div>
          <div class="stat-value">{{ summary.freelancers_without_jobs ?? 0 }}</div>
        </div>
        <div class="stat-card">
          <div class="stat-label">Rata-rata Job / Orang</div>
          <div class="stat-value">{{ summary.average_jobs_per_freelancer ?? 0 }}</div>
        </div>
      </section>

      <section class="card-panel unassigned-panel" aria-labelledby="unassigned-heading">
        <div class="card-panel-header">
          <h2 id="unassigned-heading" class="card-panel-title">
            <AppIcon name="user" :size="18" />
            Freelancer Belum Mendapat Job di {{ report.month }}
          </h2>
          <span class="count-pill">{{ unassigned.length }} orang</span>
        </div>

        <div class="card-panel-body">
          <div v-if="unassigned.length === 0" class="empty-state compact">
            Semua freelancer terverifikasi sudah mendapatkan minimal 1 job pada periode ini.
          </div>
          <div v-else class="unassigned-grid">
            <article v-for="item in unassigned" :key="item.freelancer_profile_id" class="unassigned-card">
              <div class="unassigned-head">
                <span class="avatar">{{ initials(item.name) }}</span>
                <div>
                  <strong>{{ item.name }}</strong>
                  <div class="sub-text">{{ item.position_name || 'Area UMS' }} · {{ item.email || '-' }}</div>
                </div>
              </div>
              <div v-if="item.skills?.length" class="skill-tags">
                <span v-for="skillName in item.skills" :key="skillName" class="skill-tag">{{ skillName }}</span>
              </div>
              <div v-else class="sub-text">Belum menambahkan keahlian kategori.</div>
              <div class="unassigned-foot">
                <span class="tier-badge tier-0">Prioritas 0 (0 job)</span>
                <RouterLink :to="`/profil-freelancer/${item.freelancer_profile_id}`" class="btn btn-secondary btn-sm">
                  Lihat Profil
                </RouterLink>
              </div>
            </article>
          </div>
        </div>
      </section>

      <div class="report-grid">
        <section class="card-panel">
          <div class="card-panel-header">
            <h2 class="card-panel-title">
              <AppIcon name="chart" :size="18" />
              Grafik Sebaran Beban Kerja
            </h2>
            <span class="sub-text">Periode {{ report.month }}</span>
          </div>
          <div class="card-panel-body">
            <div v-if="distribution.length === 0" class="empty-state">
              Belum ada freelancer terverifikasi untuk ditampilkan.
            </div>
            <div v-else class="bar-list">
              <div v-for="row in distribution" :key="`bar-${row.freelancer_profile_id}`" class="bar-row">
                <div class="bar-meta">
                  <RouterLink :to="`/profil-freelancer/${row.freelancer_profile_id}`" class="freelancer-link">
                    {{ row.name }}
                  </RouterLink>
                  <span class="bar-count">{{ row.jobs_count }} job ({{ row.completed_count }} selesai, {{ row.active_count }} aktif)</span>
                </div>
                <div class="bar-track" role="img" :aria-label="`${row.name}: ${row.jobs_count} job`">
                  <div
                    class="bar-fill"
                    :class="row.jobs_count === 0 ? 'bar-zero' : ''"
                    :style="{ width: `${barPercent(row.jobs_count)}%` }"
                  />
                </div>
              </div>
            </div>
          </div>
        </section>

        <section class="card-panel">
          <div class="card-panel-header">
            <h2 class="card-panel-title">Rincian per Freelancer</h2>
            <span class="count-pill">{{ distribution.length }} freelancer</span>
          </div>
          <div class="card-panel-body">
            <div v-if="distribution.length === 0" class="empty-state">Belum ada data freelancer.</div>
            <div v-else class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Freelancer</th>
                    <th>Selesai</th>
                    <th>Aktif</th>
                    <th>Total</th>
                    <th>Prioritas</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="row in distribution" :key="row.freelancer_profile_id">
                    <td data-l="Freelancer">
                      <div class="name-block">
                        <strong>{{ row.name }}</strong>
                        <span class="sub-text">★ {{ formatRating(row) }} · {{ row.position_name || 'Area UMS' }}</span>
                      </div>
                    </td>
                    <td data-l="Selesai">{{ row.completed_count }}</td>
                    <td data-l="Aktif">{{ row.active_count }}</td>
                    <td data-l="Total" class="total-cell">{{ row.jobs_count }}</td>
                    <td data-l="Prioritas">
                      <span class="tier-badge" :class="tierInfo(row.priority_tier).cls">
                        {{ tierInfo(row.priority_tier).label }}
                      </span>
                    </td>
                    <td data-l="Aksi">
                      <RouterLink :to="`/profil-freelancer/${row.freelancer_profile_id}`" class="btn btn-secondary btn-sm">
                        Profil
                      </RouterLink>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>
    </template>
  </main>
</template>

<style scoped>
.month-picker {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.month-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.month-input {
  width: auto;
  min-height: 40px;
  padding: 6px 12px;
  font-size: 14px;
}

.stat-highlight {
  border-color: var(--caramel);
  background: var(--cream);
}

.unassigned-panel {
  border-color: var(--caramel);
}

.unassigned-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  gap: 12px;
}

.unassigned-card {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 14px;
  border: 1px solid var(--line);
  border-radius: 14px;
  background: var(--field);
}

.unassigned-head {
  display: flex;
  align-items: center;
  gap: 10px;
}

.unassigned-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: auto;
}

.skill-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.skill-tag {
  padding: 3px 9px;
  border-radius: 99px;
  background: var(--soft);
  color: var(--brown);
  font-size: 12px;
  font-weight: 600;
}

.report-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
  gap: 20px;
  align-items: start;
}

.bar-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.bar-row {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.bar-meta {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 4px 10px;
  font-size: 13px;
}

.freelancer-link {
  font-weight: 700;
  color: var(--brown);
}

.freelancer-link:hover {
  text-decoration: underline;
}

.bar-count {
  font-size: 12.5px;
  color: #6b4f3d;
  font-weight: 600;
}

.bar-track {
  height: 12px;
  border-radius: 99px;
  background: var(--soft);
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: 99px;
  background: var(--brown);
  transition: width 0.25s ease;
}

.bar-zero {
  background: var(--line);
}

.name-block {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.sub-text {
  font-size: 12.5px;
  color: #6b4f3d;
}

.total-cell {
  font-weight: 800;
  color: var(--brown);
}

.tier-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 10px;
  border-radius: 99px;
  font-size: 12px;
  font-weight: 700;
  white-space: nowrap;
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

.compact {
  padding: 18px;
}

@media (max-width: 1020px) {
  .report-grid {
    grid-template-columns: 1fr;
  }
}
</style>
