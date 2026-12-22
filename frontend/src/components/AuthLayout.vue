<script setup>
import TaskoraLogo from './TaskoraLogo.vue'
import courierImage from '../assets/courier.webp'

defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
})
</script>

<template>
  <main class="auth">
    <section class="auth-hero" aria-hidden="true">
      <div class="auth-brand">
        <TaskoraLogo :size="56" inverted />
        <div>
          <b>Taskora</b>
          <small>Jasa Suruhan Antar Mahasiswa</small>
        </div>
      </div>
      <h2>Butuh bantuan di kampus? Suruh teman yang lagi siap.</h2>
      <p>Titip beli, antar barang, fotokopi, sampai jasa antre, dikerjakan sesama mahasiswa.</p>
      <img :src="courierImage" alt="" />
    </section>

    <section class="auth-card">
      <h1 class="page-title">{{ title }}</h1>
      <p v-if="subtitle" class="page-subtitle">{{ subtitle }}</p>
      <slot />
    </section>
  </main>
</template>

<style scoped>
.auth {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 20px;
  max-width: 1100px;
  min-height: 100vh;
  margin: 0 auto;
  padding: 16px;
  align-items: center;
}

.auth-hero {
  display: flex;
  flex-direction: column;
  gap: 14px;
  padding: 32px;
  border-radius: 28px;
  background: var(--brown);
  color: var(--cream);
  overflow: hidden;
}

.auth-brand {
  display: flex;
  align-items: center;
  gap: 12px;
}

.auth-brand b {
  display: block;
  font-size: 24px;
  font-weight: 800;
}

.auth-brand small {
  opacity: 0.75;
}

.auth-hero h2 {
  margin: 12px 0 0;
  font-size: clamp(24px, 2.6vw, 34px);
  line-height: 1.2;
}

.auth-hero p {
  margin: 0;
  opacity: 0.85;
}

.auth-hero img {
  align-self: center;
  width: min(100%, 360px);
  height: auto;
  margin-top: 8px;
}

.auth-card {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 32px;
  border: 1px solid var(--line);
  border-radius: 28px;
  background: var(--card);
  box-shadow: var(--sh);
}

.auth-card :deep(.auth-form) {
  display: grid;
  gap: 14px;
  margin-top: 18px;
}

.auth-card :deep(.switch) {
  margin: 0;
  text-align: center;
  color: var(--mute);
}

.auth-card :deep(.switch a) {
  font-weight: 700;
  color: var(--brown);
}

@media (max-width: 820px) {
  .auth {
    grid-template-columns: 1fr;
    align-items: start;
  }

  .auth-hero img,
  .auth-hero p {
    display: none;
  }

  .auth-hero,
  .auth-card {
    padding: 22px;
  }
}
</style>
