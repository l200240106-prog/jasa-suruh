<script setup>
import PlaceManager from '../components/PlaceManager.vue'
import { publicPlacesApi } from '../lib/accountApi'
</script>

<template>
  <main class="page-container">
    <div class="page-header">
      <div>
        <h1 class="page-title">Tempat Umum</h1>
        <p class="page-subtitle">Kampus, stasiun, dan tempat lain yang bisa dipilih semua pengguna.</p>
      </div>
    </div>

    <PlaceManager
      :api="publicPlacesApi"
      title="Daftar Tempat Umum"
      empty-text="Belum ada tempat umum."
      name-placeholder="Contoh: Stasiun Purwosari"
    />
  </main>
</template>
