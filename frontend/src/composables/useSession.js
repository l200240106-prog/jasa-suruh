import { computed, ref } from 'vue'
import * as accountApi from '../lib/accountApi'
import { listOrders } from '../lib/ordersApi'

const currentUser = ref(null)
const settings = ref({ platform_fee: 2000, max_active_jobs: 3 })
const openNegotiations = ref(0)
const loaded = ref(false)
let pendingLoad = null

const isAdmin = computed(() => Boolean(currentUser.value?.is_admin))
const isFreelancer = computed(() => Boolean(currentUser.value?.is_freelancer))

/**
 * Satu akun satu peran: admin, freelancer yang sudah disetujui, atau customer
 * (termasuk freelancer yang masih pending atau ditangguhkan).
 */
const accountRole = computed(() => {
  if (isAdmin.value) return 'admin'
  if (isFreelancer.value) return 'freelancer'
  return 'customer'
})

const availableRoles = computed(() => (currentUser.value ? [accountRole.value] : []))

const HOME_BY_ROLE = { customer: '/', freelancer: '/freelancer', admin: '/admin/pesanan' }

/** Halaman awal sesuai peran akun. */
const homePath = computed(() => HOME_BY_ROLE[accountRole.value])

function applySession(payload) {
  currentUser.value = payload?.user || null
  if (payload?.settings) settings.value = payload.settings
  loaded.value = true
}

async function refreshNegotiationCount() {
  if (!currentUser.value) {
    openNegotiations.value = 0
    return
  }
  try {
    const res = await listOrders({ status: 'negotiating', per_page: 100 })
    openNegotiations.value = (res?.data || []).reduce(
      (total, order) => total + Number(order.open_negotiations_count || 0),
      0,
    )
  } catch {
    openNegotiations.value = 0
  }
}

async function refreshSession() {
  try {
    applySession(await accountApi.getSession())
  } catch (error) {
    // Gangguan jaringan sesaat tidak perlu menghapus identitas yang sudah tampil
    if (error?.status === 401) currentUser.value = null
    loaded.value = true
  }
  await refreshNegotiationCount()
}

/** Dipakai router: muat sesi sekali sebelum halaman pertama dibuka. */
function ensureSession() {
  if (loaded.value) return Promise.resolve()
  pendingLoad ||= refreshSession().finally(() => {
    pendingLoad = null
  })
  return pendingLoad
}

async function login(credentials) {
  applySession(await accountApi.login(credentials))
  await refreshNegotiationCount()
}

async function register(data) {
  applySession(await accountApi.register(data))
}

async function logout() {
  try {
    await accountApi.logout()
  } finally {
    currentUser.value = null
    openNegotiations.value = 0
  }
}

/**
 * Satu browser hanya punya satu sesi login. Bila tab lain masuk dengan akun berbeda (atau keluar),
 * tab ini dimuat ulang saat dibuka kembali agar tampilan, chat, dan aksi tidak memakai akun yang salah.
 */
function watchAccountChanges() {
  let checking = false
  async function check() {
    if (checking || document.visibilityState !== 'visible' || !loaded.value) return
    checking = true
    try {
      const payload = await accountApi.getSession()
      const before = currentUser.value?.id ?? null
      const after = payload?.user?.id ?? null
      if (before !== after) {
        window.location.reload()
      }
    } catch {
      // jaringan putus sesaat: biarkan, dicek lagi saat tab dibuka berikutnya
    } finally {
      checking = false
    }
  }
  document.addEventListener('visibilitychange', check)
  window.addEventListener('focus', check)
}

function setUser(user) {
  currentUser.value = user
}

export function useSession() {
  return {
    currentUser,
    settings,
    openNegotiations,
    isAdmin,
    isFreelancer,
    accountRole,
    availableRoles,
    homePath,
    refreshSession,
    ensureSession,
    login,
    register,
    logout,
    setUser,
    watchAccountChanges,
  }
}
