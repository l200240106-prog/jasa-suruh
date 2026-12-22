<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { createOrderReview, deleteReview, getOrder, updateReview } from '../lib/ordersApi'

const route = useRoute()

const order = ref(null)
const existingReview = ref(null)
const rating = ref(4)
const comment = ref('')
const selectedTags = ref(['Tepat waktu', 'Ramah'])
const loading = ref(true)
const submitting = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const quickTags = ['Tepat waktu', 'Ramah', 'Rapi', 'Komunikatif']

const ratingLabels = {
  1: 'Kurang',
  2: 'Cukup',
  3: 'Lumayan',
  4: 'Bagus',
  5: 'Sangat Bagus',
}

const freelancerName = computed(() => order.value?.freelancer_profile?.user?.name || 'Freelancer')

const freelancerInitials = computed(() => {
  const parts = freelancerName.value.trim().split(/\s+/)
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || parts[0]?.[1] || '')).toUpperCase() || 'FL'
})

function toggleTag(tag) {
  if (selectedTags.value.includes(tag)) {
    selectedTags.value = selectedTags.value.filter((t) => t !== tag)
  } else {
    selectedTags.value = [...selectedTags.value, tag]
  }
}

async function loadOrder() {
  loading.value = true
  errorMessage.value = ''

  try {
    const res = await getOrder(route.params.id)
    order.value = res?.data || null
    existingReview.value = order.value?.review || null
    if (existingReview.value) {
      rating.value = Number(existingReview.value.rating)
      comment.value = existingReview.value.comment || ''
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat pesanan untuk ulasan.'
  } finally {
    loading.value = false
  }
}

async function handleSave() {
  submitting.value = true
  errorMessage.value = ''
  successMessage.value = ''

  const cleanComment = comment.value.trim()
  const payload = {
    rating: Number(rating.value),
    comment: cleanComment || null,
  }

  try {
    if (existingReview.value) {
      const res = await updateReview(existingReview.value.id, payload)
      existingReview.value = res?.data || existingReview.value
      successMessage.value = 'Ulasan berhasil diperbarui dan rating freelancer dihitung ulang.'
    } else {
      const res = await createOrderReview(order.value.id, payload)
      existingReview.value = res?.data || null
      successMessage.value = 'Terima kasih! Ulasan Anda berhasil disimpan.'
    }
    await loadOrder()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyimpan ulasan.'
  } finally {
    submitting.value = false
  }
}

async function handleDelete() {
  if (!existingReview.value || !window.confirm('Hapus ulasan ini?')) {
    return
  }
  submitting.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    await deleteReview(existingReview.value.id)
    existingReview.value = null
    rating.value = 5
    comment.value = ''
    successMessage.value = 'Ulasan berhasil dihapus.'
    await loadOrder()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menghapus ulasan.'
  } finally {
    submitting.value = false
  }
}

onMounted(loadOrder)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Beri Ulasan</h1>
        <p class="page-subtitle" v-if="order">
          #TK{{ String(order.id).padStart(5, '0') }} · {{ order.category?.name }} · {{ order.status === 'completed' ? 'Selesai' : order.status }}
        </p>
      </div>
      <RouterLink :to="`/pesanan/${route.params.id}`" class="btn btn-secondary btn-sm">
        ← Kembali
      </RouterLink>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Memuat data pesanan...</div>

    <template v-else-if="order">
      <div v-if="order.status !== 'completed'" class="alert alert-warning">
        Ulasan hanya dapat diberikan setelah pesanan berstatus <strong>Selesai</strong>.
      </div>

      <form v-else class="card review-card" @submit.prevent="handleSave">
        <div class="review-avatar">{{ freelancerInitials }}</div>
        <h2 class="review-name">{{ freelancerName }}</h2>
        <p class="review-question">Bagaimana hasil kerjanya?</p>

        <div class="stars-row" role="radiogroup" aria-label="Rating bintang">
          <button
            v-for="value in 5"
            :key="value"
            type="button"
            class="star-icon-btn"
            :class="{ filled: value <= rating }"
            :aria-checked="value === rating"
            :aria-label="`${value} bintang`"
            @click="rating = value"
          >
            ★
          </button>
        </div>

        <span class="rating-pill">{{ ratingLabels[rating] }}</span>

        <div class="tags-row">
          <button
            v-for="tag in quickTags"
            :key="tag"
            type="button"
            class="tag-chip"
            :class="{ selected: selectedTags.includes(tag) }"
            @click="toggleTag(tag)"
          >
            <span v-if="selectedTags.includes(tag)">✓ </span>{{ tag }}
          </button>
        </div>

        <div class="form-group review-comment-group">
          <label class="form-label" for="review_comment">Komentar</label>
          <textarea
            id="review_comment"
            v-model="comment"
            class="form-textarea"
            placeholder="Print-nya rapi dan diantar lebih cepat dari perkiraan. Terima kasih kak!"
          />
        </div>

        <div class="review-notice">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0">
            <rect x="4" y="11" width="16" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
          </svg>
          <span>Ulasan hanya bisa diberikan sekali per pesanan dan langsung memperbarui rating freelancer.</span>
        </div>

        <button type="submit" class="btn btn-primary submit-full" :disabled="submitting">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 2L11 13" />
            <path d="M22 2l-7 20-4-9-9-4 20-7z" />
          </svg>
          {{ submitting ? 'Menyimpan...' : existingReview ? 'Simpan Perubahan Ulasan' : 'Kirim Ulasan' }}
        </button>

        <button
          v-if="existingReview"
          type="button"
          class="btn btn-danger btn-sm"
          style="margin-top: 0.65rem"
          :disabled="submitting"
          @click="handleDelete"
        >
          Hapus Ulasan
        </button>
      </form>
    </template>
  </main>
</template>

<style scoped>
.review-card {
  max-width: 560px;
  width: 100%;
  margin: 0 auto;
  padding: 2rem 1.75rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.review-avatar {
  width: 78px;
  height: 78px;
  border-radius: 999px;
  background: var(--caramel);
  color: var(--brown);
  font-size: 1.5rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.review-name {
  margin: 0.9rem 0 0.15rem;
  font-size: 20px;
  font-weight: 800;
  color: var(--ink);
}

.review-question {
  margin: 0;
  font-size: 14px;
  color: var(--mute);
}

.stars-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  margin-top: 0.95rem;
}

.star-icon-btn {
  border: 0;
  background: transparent;
  padding: 0.1rem;
  font-size: 2.15rem;
  line-height: 1;
  color: #e2cfb8;
  transition: transform 0.12s ease, color 0.12s ease;
}

.star-icon-btn:hover {
  transform: scale(1.1);
}

.star-icon-btn.filled {
  color: var(--caramel);
}

.rating-pill {
  margin-top: 0.5rem;
  display: inline-flex;
  padding: 0.22rem 0.85rem;
  border-radius: 999px;
  background: var(--info-bg);
  color: var(--info);
  font-size: 0.78rem;
  font-weight: 700;
}

.tags-row {
  margin-top: 1.1rem;
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.45rem;
}

.tag-chip {
  padding: 0.38rem 0.85rem;
  border-radius: 999px;
  border: 1px solid var(--line);
  background: var(--card);
  color: var(--ink);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 600;
  transition: all 0.15s ease;
}

.tag-chip.selected {
  background: var(--brown);
  border-color: var(--brown);
  color: var(--cream);
}

.review-comment-group {
  width: 100%;
  text-align: left;
  margin-top: 1.25rem;
}

.review-notice {
  width: 100%;
  margin-top: 0.95rem;
  padding: 0.7rem 0.9rem;
  border-radius: 0.65rem;
  background: var(--soft);
  color: var(--brown);
  font-size: 0.775rem;
  text-align: left;
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
}

.submit-full {
  width: 100%;
  margin-top: 1rem;
  min-height: 44px;
}
</style>
