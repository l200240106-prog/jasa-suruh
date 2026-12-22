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
import { trackRole } from '../composables/useRole'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
    },
    {
      path: '/pesan',
      name: 'order-create',
      component: OrderFormView,
    },
    {
      path: '/pesanan',
      name: 'orders',
      component: OrdersView,
    },
    {
      path: '/pesanan/:id',
      name: 'order-detail',
      component: OrderDetailView,
    },
    {
      path: '/pesanan/:id/edit',
      name: 'order-edit',
      component: OrderFormView,
    },
    {
      path: '/pesanan/:id/rekomendasi',
      name: 'order-recommendations',
      component: OrderRecommendationsView,
    },
    {
      path: '/profil-freelancer/:id',
      name: 'freelancer-public-profile',
      component: FreelancerPublicProfileView,
    },
    {
      path: '/nego/:id',
      name: 'negotiation-chat',
      component: NegotiationChatView,
    },
    {
      path: '/pesanan/:id/ulasan',
      name: 'order-review',
      component: ReviewFormView,
    },
    {
      path: '/freelancer',
      name: 'freelancer-dashboard',
      component: FreelancerDashboardView,
    },
    {
      path: '/freelancer/riwayat',
      name: 'freelancer-history',
      component: FreelancerHistoryView,
    },
    {
      path: '/freelancer/keahlian',
      name: 'freelancer-skills',
      component: FreelancerSkillsView,
    },
    {
      path: '/freelancer/portofolio',
      name: 'freelancer-portfolios',
      component: FreelancerPortfoliosView,
    },
    {
      path: '/admin/pesanan',
      name: 'admin-orders',
      component: AdminOrdersView,
    },
    {
      path: '/admin/kategori',
      name: 'admin-categories',
      component: AdminCategoriesView,
    },
    {
      path: '/admin/sebaran-job',
      name: 'admin-job-distribution',
      component: AdminJobDistributionView,
    },
  ],
})

trackRole(router)

export default router
