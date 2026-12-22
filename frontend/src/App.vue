<script setup>
import { computed, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import AppIcon from './components/AppIcon.vue'
import AppNavbar from './components/AppNavbar.vue'
import TaskoraLogo from './components/TaskoraLogo.vue'
import { useRole } from './composables/useRole'
import { useSession } from './composables/useSession'
import { initials } from './lib/formatters'

const route = useRoute()
const router = useRouter()
const role = useRole()
const { currentUser, openNegotiations, availableRoles, homePath, refreshSession, logout, watchAccountChanges } = useSession()

// Lonceng negosiasi: customer ke daftar pesanan yang sedang nego, freelancer ke dashboard; admin tidak bernegosiasi
const negotiationLink = computed(() => {
  if (role.value === 'customer') return { path: '/pesanan', query: { status: 'negotiating' } }
  if (role.value === 'freelancer') return '/freelancer'
  return null
})

watchAccountChanges()

const roles = [
  { key: 'customer', label: 'Customer', to: '/' },
  { key: 'freelancer', label: 'Freelancer', to: '/freelancer' },
  { key: 'admin', label: 'Admin', to: '/admin/pesanan' },
]

const visibleRoles = computed(() => roles.filter((item) => availableRoles.value.includes(item.key)))
const roleLabel = computed(() => roles.find((item) => item.key === role.value).label)

async function handleLogout() {
  if (!window.confirm('Keluar dari Taskora?')) return
  await logout()
  router.replace({ name: 'login' })
}

// Perbarui sesi dan jumlah negosiasi setiap pindah halaman (sesi awal dimuat oleh router)
watch(
  () => route.path,
  () => {
    if (currentUser.value) refreshSession()
  },
)
</script>

<template>
  <RouterView v-if="route.meta.guest" />

  <div v-else class="app-shell">
    <AppNavbar />

    <div class="app-main">
      <header class="topbar">
        <RouterLink :to="homePath" class="brand-mobile">
          <TaskoraLogo :size="34" />
          <b>Taskora</b>
        </RouterLink>

        <div class="mode">
          <small>Mode</small>
          <b>{{ roleLabel }}</b>
        </div>

        <nav v-if="visibleRoles.length > 1" class="seg" aria-label="Pilih peran">
          <RouterLink
            v-for="item in visibleRoles"
            :key="item.key"
            :to="item.to"
            :class="{ on: role === item.key }"
            :aria-current="role === item.key ? 'true' : undefined"
          >
            {{ item.label }}
          </RouterLink>
        </nav>

        <div class="user">
          <RouterLink
            v-if="negotiationLink"
            :to="negotiationLink"
            class="bell"
            :aria-label="`${openNegotiations} negosiasi berjalan`"
            title="Negosiasi berjalan"
          >
            <AppIcon name="bell" />
            <i v-if="openNegotiations">{{ openNegotiations }}</i>
          </RouterLink>
          <RouterLink to="/profil" class="profile-link" title="Profil saya">
            <div class="avatar">
              <img v-if="currentUser?.photo_url" :src="currentUser.photo_url" alt="" />
              <template v-else-if="currentUser">{{ initials(currentUser.name) }}</template>
              <AppIcon v-else name="user" />
            </div>
            <div class="identity">
              <b>{{ currentUser?.name || 'Tamu' }}</b>
              <small>{{ currentUser?.email || 'Belum masuk' }}</small>
            </div>
          </RouterLink>
          <button type="button" class="bell" title="Keluar" aria-label="Keluar" @click="handleLogout">
            <AppIcon name="logout" />
          </button>
        </div>
      </header>

      <RouterView />
    </div>
  </div>
</template>

<style scoped>
.topbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.brand-mobile {
  display: none;
  align-items: center;
  gap: 8px;
  font-size: 20px;
  color: var(--brown);
}

.brand-mobile b {
  font-weight: 800;
}

.mode small {
  display: block;
  font-size: 12px;
  color: var(--mute);
}

.mode b {
  font-size: 18px;
}

.seg {
  display: flex;
  gap: 4px;
  padding: 5px;
  border-radius: 14px;
  background: var(--soft);
}

.seg a {
  display: grid;
  place-items: center;
  min-height: 40px;
  padding: 0 18px;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 700;
  color: var(--mute);
}

.seg a:hover {
  color: var(--brown);
}

.seg a.on {
  background: var(--brown);
  color: var(--cream);
  box-shadow: 0 2px 8px rgba(110, 65, 39, 0.3);
}

.user {
  display: flex;
  align-items: center;
  gap: 12px;
}

.bell {
  position: relative;
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  flex: none;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--card);
  color: var(--brown);
}

.bell i {
  position: absolute;
  top: 5px;
  right: 5px;
  min-width: 16px;
  padding: 0 4px;
  border-radius: 99px;
  background: #c9433e;
  color: #ffffff;
  font-size: 10px;
  font-style: normal;
  font-weight: 700;
  line-height: 16px;
  text-align: center;
}

.profile-link {
  display: flex;
  align-items: center;
  gap: 12px;
  color: inherit;
}

.profile-link .avatar {
  overflow: hidden;
}

.profile-link .avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.identity {
  max-width: 200px;
}

.identity b,
.identity small {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.identity b {
  line-height: 1.2;
}

.identity small {
  font-size: 12px;
  color: var(--mute);
}

@media (max-width: 640px) {
  .topbar {
    gap: 10px;
  }

  .mode,
  .identity {
    display: none;
  }

  .brand-mobile {
    display: flex;
  }

  .seg {
    order: 3;
    width: 100%;
  }

  .seg a {
    flex: 1;
    padding: 0 6px;
  }
}
</style>
