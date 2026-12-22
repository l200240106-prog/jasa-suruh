<script setup>
import PlaceManager from '../components/PlaceManager.vue'
import { savedPlacesApi } from '../lib/accountApi'
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Titik Tersimpan</h1>
        <p class="page-subtitle">Simpan alamat yang sering kamu pakai sebagai titik ambil atau antar.</p>
      </div>
    </div>

    <PlaceManager
      :api="savedPlacesApi"
      title="Titik Saya"
      empty-text="Belum ada titik tersimpan. Tambahkan kos atau fakultasmu."
    />
  </main>
</template>
