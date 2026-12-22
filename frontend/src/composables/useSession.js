import { ref } from 'vue'
import { getCurrentUser, listOrders } from '../lib/ordersApi'

const currentUser = ref(null)
const openNegotiations = ref(0)

async function refreshSession() {
  try {
    currentUser.value = await getCurrentUser()
    const res = await listOrders({ status: 'negotiating', per_page: 100 })
    openNegotiations.value = (res?.data || []).reduce(
      (total, order) => total + Number(order.open_negotiations_count || 0),
      0,
    )
  } catch (error) {
    openNegotiations.value = 0
    // Gangguan jaringan sesaat tidak perlu menghapus identitas yang sudah tampil
    if (error?.status === 401) currentUser.value = null
  }
}

export function useSession() {
  return { currentUser, openNegotiations, refreshSession }
}
