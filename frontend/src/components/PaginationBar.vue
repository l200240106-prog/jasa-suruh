<script setup>
defineProps({
  page: { type: Number, required: true },
  lastPage: { type: Number, required: true },
  disabled: { type: Boolean, default: false },
})
defineEmits(['change'])
</script>

<template>
  <nav v-if="lastPage > 1" class="pagination" aria-label="Halaman daftar">
    <button
      type="button"
      class="btn btn-secondary btn-sm"
      :disabled="disabled || page <= 1"
      @click="$emit('change', page - 1)"
    >
      ← Sebelumnya
    </button>
    <span>Halaman {{ page }} dari {{ lastPage }}</span>
    <button
      type="button"
      class="btn btn-secondary btn-sm"
      :disabled="disabled || page >= lastPage"
      @click="$emit('change', page + 1)"
    >
      Berikutnya →
    </button>
  </nav>
</template>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding-top: 14px;
  font-size: 13px;
  font-weight: 600;
  color: var(--mute);
}
</style>
