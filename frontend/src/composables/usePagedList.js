import { ref } from 'vue'

/**
 * Daftar berhalaman dari API Laravel.
 * @param {(page: number) => Promise<object>} fetchPage
 */
export function usePagedList(fetchPage, fallbackError) {
  const items = ref([])
  const page = ref(1)
  const lastPage = ref(1)
  const total = ref(0)
  const loading = ref(true)
  const errorMessage = ref('')
  let latestRequest = 0

  async function load(targetPage = page.value) {
    const request = ++latestRequest
    loading.value = true
    errorMessage.value = ''

    try {
      let res = await fetchPage(targetPage)
      // Halaman terakhir bisa kosong setelah pesanan di dalamnya berpindah status
      if (res?.last_page && targetPage > res.last_page) res = await fetchPage(res.last_page)
      // Abaikan jawaban lama bila filter sudah berganti
      if (request !== latestRequest) return
      items.value = res?.data || []
      page.value = res?.current_page || 1
      lastPage.value = res?.last_page || 1
      total.value = res?.total ?? items.value.length
    } catch (error) {
      if (request !== latestRequest) return
      errorMessage.value = error instanceof Error ? error.message : fallbackError
    } finally {
      if (request === latestRequest) loading.value = false
    }
  }

  return { items, page, lastPage, total, loading, errorMessage, load }
}
