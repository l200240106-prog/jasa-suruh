import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'
import OrderFormView from '../views/OrderFormView.vue'
import OrdersView from '../views/OrdersView.vue'
import OrderDetailView from '../views/OrderDetailView.vue'
import NegotiationChatView from '../views/NegotiationChatView.vue'
import ReviewFormView from '../views/ReviewFormView.vue'
import FreelancerDashboardView from '../views/FreelancerDashboardView.vue'
import FreelancerHistoryView from '../views/FreelancerHistoryView.vue'
import AdminOrdersView from '../views/AdminOrdersView.vue'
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
      path: '/admin/pesanan',
      name: 'admin-orders',
      component: AdminOrdersView,
    },
  ],
})

trackRole(router)

export default router
