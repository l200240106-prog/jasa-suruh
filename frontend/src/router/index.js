import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import OrderFormView from '../views/OrderFormView.vue'
import OrdersView from '../views/OrdersView.vue'
import OrderDetailView from '../views/OrderDetailView.vue'
import NegotiationChatView from '../views/NegotiationChatView.vue'
import ReviewFormView from '../views/ReviewFormView.vue'
import FreelancerDashboardView from '../views/FreelancerDashboardView.vue'
import FreelancerHistoryView from '../views/FreelancerHistoryView.vue'
import FreelancerSkillsView from '../views/FreelancerSkillsView.vue'
import FreelancerPortfoliosView from '../views/FreelancerPortfoliosView.vue'
import FreelancerPublicProfileView from '../views/FreelancerPublicProfileView.vue'
import OrderRecommendationsView from '../views/OrderRecommendationsView.vue'
import AdminOrdersView from '../views/AdminOrdersView.vue'
import AdminCategoriesView from '../views/AdminCategoriesView.vue'
import AdminJobDistributionView from '../views/AdminJobDistributionView.vue'
import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import ProfileView from '../views/ProfileView.vue'
import FreelancerRegisterView from '../views/FreelancerRegisterView.vue'
import FreelancerStatusView from '../views/FreelancerStatusView.vue'
import SavedPlacesView from '../views/SavedPlacesView.vue'
import AdminUsersView from '../views/AdminUsersView.vue'
import AdminVerificationsView from '../views/AdminVerificationsView.vue'
import AdminPlacesView from '../views/AdminPlacesView.vue'
import AdminSettingsView from '../views/AdminSettingsView.vue'
import { useSession } from '../composables/useSession'

/*
 * meta.guest  : halaman masuk/daftar, tanpa sidebar.
 * meta.public : halaman publik yang dapat diakses tamu maupun akun masuk.
 * meta.role   : 'customer', 'freelancer', atau 'admin'; hanya akun dengan peran itu yang boleh membuka.
 * Tanpa meta.role (profil, detail pesanan, chat nego, rekomendasi) terbuka untuk semua peran; aksesnya dijaga API.
 * Selain halaman guest/public, semua halaman wajib masuk.
 */
const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/masuk', name: 'login', component: LoginView, meta: { guest: true } },
    { path: '/daftar', name: 'register', component: RegisterView, meta: { guest: true } },

    { path: '/', name: 'home', component: HomeView, meta: { role: 'customer' } },
    { path: '/pesan', name: 'order-create', component: OrderFormView, meta: { role: 'customer' } },
    { path: '/pesanan', name: 'orders', component: OrdersView, meta: { role: 'customer' } },
    { path: '/pesanan/:id/edit', name: 'order-edit', component: OrderFormView, meta: { role: 'customer' } },
    { path: '/pesanan/:id/ulasan', name: 'order-review', component: ReviewFormView, meta: { role: 'customer' } },
    { path: '/titik', name: 'saved-places', component: SavedPlacesView, meta: { role: 'customer' } },
    { path: '/daftar-freelancer', name: 'freelancer-register', component: FreelancerRegisterView, meta: { role: 'customer' } },

    { path: '/pesanan/:id', name: 'order-detail', component: OrderDetailView },
    { path: '/pesanan/:id/rekomendasi', name: 'order-recommendations', component: OrderRecommendationsView },
    { path: '/profil-freelancer/:id', name: 'freelancer-public-profile', component: FreelancerPublicProfileView, meta: { public: true } },
    { path: '/nego/:id', name: 'negotiation-chat', component: NegotiationChatView },
    { path: '/profil', name: 'profile', component: ProfileView },

    { path: '/freelancer', name: 'freelancer-dashboard', component: FreelancerDashboardView, meta: { role: 'freelancer' } },
    { path: '/freelancer/riwayat', name: 'freelancer-history', component: FreelancerHistoryView, meta: { role: 'freelancer' } },
    { path: '/freelancer/status', name: 'freelancer-status', component: FreelancerStatusView, meta: { role: 'freelancer' } },
    { path: '/freelancer/keahlian', name: 'freelancer-skills', component: FreelancerSkillsView, meta: { role: 'freelancer' } },
    { path: '/freelancer/portofolio', name: 'freelancer-portfolios', component: FreelancerPortfoliosView, meta: { role: 'freelancer' } },

    { path: '/admin/pesanan', name: 'admin-orders', component: AdminOrdersView, meta: { role: 'admin' } },
    { path: '/admin/kategori', name: 'admin-categories', component: AdminCategoriesView, meta: { role: 'admin' } },
    { path: '/admin/sebaran-job', name: 'admin-job-distribution', component: AdminJobDistributionView, meta: { role: 'admin' } },
    { path: '/admin/pengguna', name: 'admin-users', component: AdminUsersView, meta: { role: 'admin' } },
    { path: '/admin/verifikasi', name: 'admin-verifications', component: AdminVerificationsView, meta: { role: 'admin' } },
    { path: '/admin/tempat', name: 'admin-places', component: AdminPlacesView, meta: { role: 'admin' } },
    { path: '/admin/pengaturan', name: 'admin-settings', component: AdminSettingsView, meta: { role: 'admin' } },

    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach(async (to) => {
  const { ensureSession, currentUser, accountRole, homePath } = useSession()
  await ensureSession()

  if (to.meta.guest) {
    return currentUser.value ? homePath.value : true
  }
  if (to.meta.public) {
    return true
  }
  if (!currentUser.value) {
    return { name: 'login', query: to.fullPath === '/' ? {} : { redirect: to.fullPath } }
  }
  if (to.meta.role && to.meta.role !== accountRole.value) {
    // Customer yang membuka halaman freelancer diarahkan ke pendaftaran freelancer
    if (to.meta.role === 'freelancer' && accountRole.value === 'customer') return { name: 'freelancer-register' }
    return homePath.value
  }
  return true
})

export default router
