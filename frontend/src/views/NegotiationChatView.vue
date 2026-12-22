<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import StatusBadge from '../components/StatusBadge.vue'
import {
  acceptNegotiationOffer,
  closeNegotiation,
  getCurrentUser,
  getNegotiation,
  rejectNegotiationOffer,
  sendNegotiationMessage,
} from '../lib/ordersApi'
import {
  formatDateTime,
  formatRupiah,
  negotiationStatusLabel,
  negotiationStatusTone,
} from '../lib/formatters'

const route = useRoute()

const negotiation = ref(null)
const currentUser = ref(null)
const timeoutMinutes = ref(60)
const loading = ref(true)
const sending = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

const textBody = ref('')
const offerAmount = ref('')
const offerNote = ref('')

const isOpen = computed(() => negotiation.value?.status === 'open')

const hasPendingOfferFromOther = computed(() => {
  if (!negotiation.value || !currentUser.value || !isOpen.value) return false
  return (
    negotiation.value.last_offer !== null &&
    Number(negotiation.value.last_offer_by?.id) !== Number(currentUser.value.id)
  )
})

const minPrice = computed(() => Number(negotiation.value?.order?.category?.min_price || 0))

async function loadNegotiation() {
  loading.value = true
  errorMessage.value = ''

  try {
    const [negoRes, userRes] = await Promise.all([
      getNegotiation(route.params.id),
      getCurrentUser().catch(() => null),
    ])
    negotiation.value = negoRes?.data || null
    timeoutMinutes.value = negoRes?.meta?.nego_timeout_minutes ?? 60
    currentUser.value = userRes || null
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal memuat percakapan negosiasi.'
  } finally {
    loading.value = false
  }
}

async function handleSendText() {
  if (!textBody.value.trim()) return
  sending.value = true
  errorMessage.value = ''
  try {
    await sendNegotiationMessage(negotiation.value.id, {
      type: 'text',
      body: textBody.value.trim(),
    })
    textBody.value = ''
    await loadNegotiation()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal mengirim pesan.'
  } finally {
    sending.value = false
  }
}

async function handleSendOffer() {
  if (offerAmount.value === '') return
  sending.value = true
  errorMessage.value = ''
  successMessage.value = ''
  try {
    await sendNegotiationMessage(negotiation.value.id, {
      type: 'offer',
      offer_amount: Number(offerAmount.value),
      body: offerNote.value.trim() || undefined,
    })
    offerAmount.value = ''
    offerNote.value = ''
    successMessage.value = 'Tawaran harga berhasil dikirim.'
    await loadNegotiation()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal mengirim tawaran.'
  } finally {
    sending.value = false
  }
}

async function handleAcceptOffer() {
  sending.value = true
  errorMessage.value = ''
  successMessage.value = ''
  try {
    const res = await acceptNegotiationOffer(negotiation.value.id)
    successMessage.value = res?.message || 'Tawaran disepakati dan pekerjaan dimulai!'
    await loadNegotiation()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menyetujui tawaran.'
  } finally {
    sending.value = false
  }
}

async function handleRejectOffer() {
  sending.value = true
  errorMessage.value = ''
  try {
    await rejectNegotiationOffer(negotiation.value.id, {
      body: 'Tawaran belum cocok, silakan ajukan harga lain.',
    })
    await loadNegotiation()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menolak tawaran.'
  } finally {
    sending.value = false
  }
}

async function handleCloseNegotiation() {
  if (!window.confirm('Tutup ruang negosiasi ini tanpa kesepakatan?')) return
  sending.value = true
  errorMessage.value = ''
  try {
    await closeNegotiation(negotiation.value.id)
    successMessage.value = 'Negosiasi ditutup.'
    await loadNegotiation()
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : 'Gagal menutup negosiasi.'
  } finally {
    sending.value = false
  }
}

const messageTypeLabels = { offer: 'Tawaran', accept: 'Diterima', reject: 'Ditolak' }

function isMine(message) {
  return currentUser.value && Number(message.sender_id) === Number(currentUser.value.id)
}

onMounted(loadNegotiation)
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Chat &amp; Negosiasi Harga</h1>
        <p class="page-subtitle">
          Batas waktu: {{ timeoutMinutes }} menit · Minimal kategori: {{ formatRupiah(minPrice) }}
        </p>
      </div>
      <div class="actions-row">
        <button type="button" class="btn btn-secondary btn-sm" @click="loadNegotiation">
          Muat Ulang
        </button>
        <RouterLink
          v-if="negotiation?.order_id"
          :to="`/pesanan/${negotiation.order_id}`"
          class="btn btn-secondary btn-sm"
        >
          ← Lihat Pesanan
        </RouterLink>
      </div>
    </div>

    <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>
    <div v-if="successMessage" class="alert alert-success">{{ successMessage }}</div>

    <div v-if="loading" class="card empty-state">Memuat ruang negosiasi...</div>

    <template v-else-if="negotiation">
      <section class="card-panel">
        <div class="card-panel-header">
          <div class="actions-row">
            <h2 class="card-panel-title">
              #TK{{ String(negotiation.order_id).padStart(5, '0') }} — {{ negotiation.order?.category?.name }}
            </h2>
            <StatusBadge
              :label="negotiationStatusLabel(negotiation.status)"
              :tone="negotiationStatusTone(negotiation.status)"
            />
          </div>
          <div class="header-offer">
            <span class="header-offer-label">
              {{ negotiation.agreed_price ? 'Harga Terkunci' : 'Tawaran Terakhir' }}
            </span>
            <strong>{{ formatRupiah(negotiation.agreed_price ?? negotiation.last_offer) }}</strong>
          </div>
        </div>

        <div class="card-panel-body">
          <p class="summary-desc">{{ negotiation.order?.description }}</p>
          <div class="muted small-meta">
            Customer: <strong>{{ negotiation.order?.customer?.name }}</strong> ·
            Freelancer: <strong>{{ negotiation.freelancer_profile?.user?.name }}</strong>
            <span v-if="negotiation.last_offer_by && !negotiation.agreed_price">
              · Tawaran terakhir oleh <strong>{{ negotiation.last_offer_by.name }}</strong>
            </span>
          </div>

          <div v-if="hasPendingOfferFromOther" class="offer-banner">
            <div>
              Tawaran aktif <strong>{{ formatRupiah(negotiation.last_offer) }}</strong> dari
              <strong>{{ negotiation.last_offer_by?.name }}</strong>.
            </div>
            <div class="actions-row">
              <button type="button" class="btn btn-success btn-sm" :disabled="sending" @click="handleAcceptOffer">
                Terima &amp; Kunci Harga
              </button>
              <button type="button" class="btn btn-danger btn-sm" :disabled="sending" @click="handleRejectOffer">
                Tolak
              </button>
            </div>
          </div>

          <div class="chat-box" aria-label="Riwayat pesan negosiasi">
            <div v-if="!negotiation.messages || negotiation.messages.length === 0" class="empty-state">
              Belum ada pesan. Mulai kirim pesan atau ajukan tawaran harga di bawah.
            </div>
            <div v-else class="messages-list">
              <div
                v-for="msg in negotiation.messages"
                :key="msg.id"
                class="bubble"
                :class="{ mine: isMine(msg), special: msg.type !== 'text' }"
              >
                <div class="bubble-header">
                  <strong>{{ msg.sender?.name || 'Pengguna' }}</strong>
                  <span v-if="msg.type !== 'text'" class="bubble-type">{{ messageTypeLabels[msg.type] || msg.type }}</span>
                  <span class="bubble-time">{{ formatDateTime(msg.created_at) }}</span>
                </div>
                <div v-if="msg.offer_amount !== null && msg.offer_amount !== undefined" class="bubble-offer">
                  {{ formatRupiah(msg.offer_amount) }}
                </div>
                <p v-if="msg.body" class="bubble-body">{{ msg.body }}</p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div v-if="isOpen" class="composer-grid">
        <form class="card-panel" @submit.prevent="handleSendText">
          <div class="card-panel-header">
            <h2 class="card-panel-title">Kirim Pesan</h2>
          </div>
          <div class="card-panel-body">
            <textarea
              v-model="textBody"
              class="form-textarea"
              placeholder="Tulis pesan untuk membahas detail suruhan..."
              required
            />
            <button type="submit" class="btn btn-secondary" style="margin-top: 0.75rem" :disabled="sending">
              Kirim Pesan
            </button>
          </div>
        </form>

        <form class="card-panel" @submit.prevent="handleSendOffer">
          <div class="card-panel-header">
            <h2 class="card-panel-title">Ajukan Tawaran Harga</h2>
          </div>
          <div class="card-panel-body">
            <div class="form-group">
              <label class="form-label" for="offer_amount">Nominal Tawaran (Rp)</label>
              <input
                id="offer_amount"
                v-model="offerAmount"
                type="number"
                class="form-input"
                :min="minPrice"
                step="500"
                required
                :placeholder="`Minimal ${minPrice}`"
              />
            </div>
            <div class="form-group" style="margin-top: 0.65rem">
              <label class="form-label" for="offer_note">Catatan (opsional)</label>
              <input
                id="offer_note"
                v-model="offerNote"
                type="text"
                class="form-input"
                placeholder="Contoh: Termasuk ongkos antar ke gedung"
              />
            </div>
            <div class="actions-row" style="margin-top: 0.85rem">
              <button type="submit" class="btn btn-caramel" :disabled="sending">
                Kirim Tawaran
              </button>
              <button
                type="button"
                class="btn btn-danger btn-sm"
                :disabled="sending"
                @click="handleCloseNegotiation"
              >
                Tutup Nego
              </button>
            </div>
          </div>
        </form>
      </div>
    </template>
  </main>
</template>

<style scoped>
.header-offer {
  text-align: right;
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.header-offer-label {
  font-size: 12px;
  color: var(--mute);
}

.header-offer strong {
  font-size: 20px;
  font-weight: 800;
  color: var(--brown);
}

.summary-desc {
  margin: 0 0 0.3rem;
  font-weight: 500;
  color: var(--ink);
}

.small-meta {
  font-size: 0.8rem;
}

.offer-banner {
  margin-top: 0.9rem;
  padding: 0.85rem 1rem;
  border-radius: 14px;
  background: var(--info-bg);
  color: var(--ink);
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  font-size: 14px;
}

.chat-box {
  margin-top: 1rem;
  padding: 1rem;
  background: var(--field);
  border: 1px solid var(--line);
  border-radius: 14px;
  max-height: 26rem;
  overflow-y: auto;
}

.messages-list {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}

.bubble {
  max-width: 80%;
  padding: 0.75rem 0.95rem;
  border-radius: 16px 16px 16px 4px;
  background: var(--card);
  border: 1px solid var(--line);
  align-self: flex-start;
  box-shadow: var(--sh);
}

.bubble.mine {
  align-self: flex-end;
  border-radius: 16px 16px 4px 16px;
  background: var(--brown);
  border-color: var(--brown);
  color: var(--cream);
}

.bubble.special {
  border-color: var(--caramel);
}

.bubble-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.73rem;
  color: var(--mute);
}

.bubble.mine .bubble-header {
  color: #f3e2cc;
}

.bubble-type {
  font-weight: 700;
  color: var(--brown);
}

.bubble.mine .bubble-type {
  color: var(--caramel);
}

.bubble-offer {
  margin-top: 0.3rem;
  font-size: 1.125rem;
  font-weight: 700;
}

.bubble-body {
  margin: 0.2rem 0 0;
  font-size: 14px;
}

.composer-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

@media (max-width: 820px) {
  .composer-grid {
    grid-template-columns: 1fr;
  }
  .bubble {
    max-width: 94%;
  }
}
</style>
