import { readonly, ref } from 'vue'

const role = ref('customer')

// Detail pesanan dan chat dipakai semua peran, jadi mode terakhir dipertahankan di sana.
const SHARED_ROUTES = ['order-detail', 'negotiation-chat']

export function trackRole(router) {
  router.afterEach((to) => {
    if (to.path.startsWith('/admin')) role.value = 'admin'
    else if (to.path.startsWith('/freelancer')) role.value = 'freelancer'
    else if (!SHARED_ROUTES.includes(to.name)) role.value = 'customer'
  })
}

export function useRole() {
  return readonly(role)
}
