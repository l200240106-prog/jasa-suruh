<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AuthLayout from '../components/AuthLayout.vue'
import { useSession } from '../composables/useSession'
import { errorText } from '../lib/accountApi'

const route = useRoute()
const router = useRouter()
const { login, homePath } = useSession()

const form = ref({ email: '', password: '', remember: true })
const submitting = ref(false)
const errorMessage = ref('')

// Akun dari JasaSuruhDemoSeeder, hanya ditampilkan saat npm run dev
const demoAccounts = import.meta.env.DEV
  ? [
      { label: 'Customer', email: 'budi@student.ums.ac.id' },
      { label: 'Freelancer', email: 'andi@student.ums.ac.id' },
      { label: 'Admin', email: 'admin@jasasuruh.test' },
    ]
  : []

async function submit() {
  submitting.value = true
  errorMessage.value = ''
  try {
    await login(form.value)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : ''
    // Tanpa redirect, setiap peran masuk ke halaman awalnya sendiri
    router.replace(redirect.startsWith('/') ? redirect : homePath.value)
  } catch (error) {
    errorMessage.value = errorText(error, 'Gagal masuk. Coba lagi.')
  } finally {
    submitting.value = false
  }
}

function useDemo(email) {
  form.value.email = email
  form.value.password = 'password'
  submit()
}
</script>

<template>
  <AuthLayout title="Masuk ke Taskora" subtitle="Gunakan email yang kamu daftarkan.">
    <form class="auth-form" @submit.prevent="submit">
      <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

      <div class="form-group">
        <label class="form-label" for="login-email">Email</label>
        <input
          id="login-email"
          v-model.trim="form.email"
          class="form-input"
          type="email"
          autocomplete="email"
          placeholder="nama@student.ums.ac.id"
          required
        />
      </div>

      <div class="form-group">
        <label class="form-label" for="login-password">Password</label>
        <input
          id="login-password"
          v-model="form.password"
          class="form-input"
          type="password"
          autocomplete="current-password"
          required
        />
      </div>

      <label class="remember">
        <input v-model="form.remember" type="checkbox" />
        Ingat saya
      </label>

      <button type="submit" class="btn btn-primary btn-block" :disabled="submitting">
        {{ submitting ? 'Memproses...' : 'Masuk' }}
      </button>

      <p class="switch">
        Belum punya akun? <RouterLink to="/daftar">Daftar sekarang</RouterLink>
      </p>

      <div v-if="demoAccounts.length" class="demo">
        <small>Akun demo (password: <code>password</code>)</small>
        <div class="chips">
          <button
            v-for="account in demoAccounts"
            :key="account.email"
            type="button"
            class="chip"
            :disabled="submitting"
            @click="useDemo(account.email)"
          >
            {{ account.label }}
          </button>
        </div>
      </div>
    </form>
  </AuthLayout>
</template>

<style scoped>
.remember {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: var(--mute);
}

.demo {
  display: grid;
  gap: 8px;
  padding-top: 14px;
  border-top: 1px dashed var(--line);
  color: var(--mute);
}
</style>
