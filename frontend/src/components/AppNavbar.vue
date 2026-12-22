<script setup>
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'
import TaskoraLogo from './TaskoraLogo.vue'
import { useRole } from '../composables/useRole'
import { useSession } from '../composables/useSession'

const route = useRoute()
const role = useRole()
const { openNegotiations, homePath } = useSession()

// mobile: false = disembunyikan di navigasi bawah layar kecil (tetap bisa dibuka dari halaman Profil)
const navByRole = computed(() => ({
  customer: [
    { key: 'home', to: '/', label: 'Beranda', short: 'Beranda', icon: 'home' },
    { key: 'orders', to: '/pesanan', label: 'Pesanan Saya', short: 'Pesanan', icon: 'bag' },
    { key: 'create', to: '/pesan', label: 'Buat Pesanan', short: 'Buat', icon: 'plus' },
    {
      key: 'nego',
      to: { path: '/pesanan', query: { status: 'negotiating' } },
      label: 'Chat & Nego',
      short: 'Nego',
      icon: 'chat',
    },
    { key: 'places', to: '/titik', label: 'Titik Tersimpan', short: 'Titik', icon: 'pin', mobile: false },
    { key: 'join', to: '/daftar-freelancer', label: 'Jadi Freelancer', short: 'Freelancer', icon: 'star', mobile: false },
    { key: 'profile', to: '/profil', label: 'Profil', short: 'Profil', icon: 'user' },
  ],
  freelancer: [
    { key: 'dashboard', to: '/freelancer', label: 'Dashboard', short: 'Dashboard', icon: 'grid' },
    { key: 'status', to: '/freelancer/status', label: 'Status Siap Disuruh', short: 'Status', icon: 'power' },
    { key: 'skills', to: '/freelancer/keahlian', label: 'Keahlian', short: 'Keahlian', icon: 'award' },
    { key: 'portfolios', to: '/freelancer/portofolio', label: 'Portofolio', short: 'Portofolio', icon: 'image', mobile: false },
    { key: 'history', to: '/freelancer/riwayat', label: 'Riwayat & Penghasilan', short: 'Riwayat', icon: 'clock' },
    { key: 'profile', to: '/profil', label: 'Profil', short: 'Profil', icon: 'user' },
  ],
  admin: [
    { key: 'admin-orders', to: '/admin/pesanan', label: 'Semua Pesanan', short: 'Pesanan', icon: 'bag' },
    { key: 'admin-categories', to: '/admin/kategori', label: 'Kategori Jasa', short: 'Kategori', icon: 'tag' },
    { key: 'admin-job-distribution', to: '/admin/sebaran-job', label: 'Sebaran Job', short: 'Sebaran', icon: 'chart', mobile: false },
    { key: 'admin-users', to: '/admin/pengguna', label: 'Pengguna', short: 'Pengguna', icon: 'users' },
    { key: 'admin-verifications', to: '/admin/verifikasi', label: 'Verifikasi Freelancer', short: 'Verifikasi', icon: 'shield' },
    { key: 'admin-places', to: '/admin/tempat', label: 'Tempat Umum', short: 'Tempat', icon: 'pin', mobile: false },
    { key: 'admin-settings', to: '/admin/pengaturan', label: 'Pengaturan', short: 'Atur', icon: 'gear', mobile: false },
    { key: 'profile', to: '/profil', label: 'Profil', short: 'Profil', icon: 'user' },
  ],
}))

const navItems = computed(() => navByRole.value[role.value])
const mobileItems = computed(() => navItems.value.filter((item) => item.mobile !== false))

// Halaman yang punya menu sendiri; selain itu memakai aturan lama di bawah
const ROUTE_KEYS = {
  profile: 'profile',
  'saved-places': 'places',
  'freelancer-register': 'join',
  'freelancer-status': 'status',
  'freelancer-skills': 'skills',
  'freelancer-portfolios': 'portfolios',
  'freelancer-history': 'history',
  'admin-categories': 'admin-categories',
  'admin-job-distribution': 'admin-job-distribution',
  'admin-users': 'admin-users',
  'admin-verifications': 'admin-verifications',
  'admin-places': 'admin-places',
  'admin-settings': 'admin-settings',
}

const activeKey = computed(() => {
  if (ROUTE_KEYS[route.name]) return ROUTE_KEYS[route.name]
  if (role.value === 'admin') return 'admin-orders'
  if (role.value === 'freelancer') return 'dashboard'
  if (route.path === '/') return 'home'
  if (route.path === '/pesan') return 'create'
  if (route.name === 'negotiation-chat' || route.query.status === 'negotiating') return 'nego'
  return 'orders'
})
</script>

<template>
  <aside class="side">
    <RouterLink :to="homePath" class="brand" aria-label="Taskora, ke halaman awal">
      <TaskoraLogo :size="64" inverted />
      <b>Taskora</b>
      <small>Jasa Suruhan<br />Antar Mahasiswa</small>
    </RouterLink>

    <nav class="nav" aria-label="Navigasi utama">
      <RouterLink
        v-for="item in navItems"
        :key="item.key"
        :to="item.to"
        :class="{ on: activeKey === item.key }"
        :title="item.label"
      >
        <AppIcon :name="item.icon" />
        <span>{{ item.label }}</span>
        <em v-if="item.key === 'nego' && openNegotiations">{{ openNegotiations }}</em>
      </RouterLink>
    </nav>

    <div class="campus">
      <svg viewBox="0 0 150 110" aria-hidden="true">
        <rect y="92" width="150" height="18" rx="4" fill="#8E5A37" />
        <rect x="22" y="40" width="106" height="54" rx="3" fill="#F6E8D6" />
        <path d="M14 42 75 14l61 28z" fill="#E0A458" />
        <rect x="62" y="58" width="26" height="36" rx="2" fill="#6E4127" />
        <g fill="#C9A27E">
          <template v-for="y in [50, 68]" :key="y">
            <rect v-for="x in [30, 46, 94, 110]" :key="x" :x="x" :y="y" width="10" height="10" rx="1.5" />
          </template>
        </g>
        <circle cx="75" cy="31" r="5" fill="#FFF6EA" />
        <circle cx="12" cy="78" r="12" fill="#7FA36B" />
        <rect x="10.5" y="84" width="3" height="10" fill="#6E4127" />
        <circle cx="139" cy="80" r="10" fill="#7FA36B" />
        <rect x="137.5" y="85" width="3" height="9" fill="#6E4127" />
      </svg>
      <b>UMS</b>
      <span>Pabelan, Kartasura</span>
    </div>
  </aside>

  <nav class="bottom-nav" aria-label="Navigasi bawah">
    <RouterLink
      v-for="item in mobileItems"
      :key="item.key"
      :to="item.to"
      :class="{ on: activeKey === item.key }"
    >
      <AppIcon :name="item.icon" />
      {{ item.short }}
    </RouterLink>
  </nav>
</template>

<style scoped>
.side {
  position: sticky;
  top: 16px;
  height: calc(100vh - 32px);
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 20px 14px;
  overflow-y: auto;
  border-radius: 24px;
  background: var(--brown);
  color: var(--cream);
}

.brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 6px 0 18px;
  text-align: center;
}

.brand b {
  font-size: 24px;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.brand small {
  font-size: 12px;
  line-height: 1.35;
  opacity: 0.75;
}

.nav a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 12px;
  border-radius: 14px;
  font-size: 14px;
  font-weight: 600;
  color: #f3e2cc;
  transition: background-color 0.15s;
}

.nav a:hover {
  background: rgba(255, 246, 234, 0.08);
}

.nav a.on {
  background: var(--cream);
  color: var(--brown);
}

.nav em {
  display: grid;
  place-items: center;
  min-width: 20px;
  height: 20px;
  margin-left: auto;
  padding: 0 6px;
  border-radius: 99px;
  background: var(--caramel);
  color: var(--brown);
  font-size: 11px;
  font-style: normal;
  font-weight: 800;
}

.campus {
  margin-top: auto;
  padding: 12px;
  border-radius: 18px;
  background: rgba(255, 246, 234, 0.08);
  text-align: center;
}

.campus svg {
  display: block;
  width: 100%;
  height: auto;
}

.campus b {
  display: block;
  margin-top: 6px;
  font-size: 16px;
}

.campus span {
  font-size: 12px;
  opacity: 0.75;
}

.bottom-nav {
  display: none;
}

@media (max-height: 620px) {
  .campus {
    display: none;
  }
}

@media (max-width: 900px) {
  .side {
    align-items: center;
    padding: 14px 10px;
  }

  .brand b,
  .brand small,
  .nav span,
  .nav em,
  .campus {
    display: none;
  }

  .brand svg {
    width: 48px;
    height: 48px;
  }

  .nav a {
    justify-content: center;
    padding: 12px;
  }
}

@media (max-width: 640px) {
  .side {
    display: none;
  }

  .bottom-nav {
    position: fixed;
    right: 12px;
    bottom: 12px;
    left: 12px;
    z-index: 9;
    display: flex;
    justify-content: space-around;
    padding: 8px;
    border-radius: 20px;
    background: var(--brown);
    box-shadow: 0 10px 30px rgba(80, 45, 20, 0.3);
  }

  .bottom-nav a {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    min-width: 52px;
    padding: 6px 6px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    color: #e9d3b8;
  }

  .bottom-nav a.on {
    background: var(--cream);
    color: var(--brown);
  }
}
</style>
