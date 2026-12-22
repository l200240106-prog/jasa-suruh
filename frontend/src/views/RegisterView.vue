<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import AuthLayout from '../components/AuthLayout.vue'
import { useSession } from '../composables/useSession'
import { errorText } from '../lib/accountApi'

const router = useRouter()
const { register } = useSession()

const form = ref({ name: '', email: '', phone: '', password: '', password_confirmation: '' })
const submitting = ref(false)
const errorMessage = ref('')

async function submit() {
  if (form.value.password !== form.value.password_confirmation) {
    errorMessage.value = 'Konfirmasi password belum sama.'
    return
  }
  submitting.value = true
  errorMessage.value = ''
  try {
    await register(form.value)
    router.replace('/')
  } catch (error) {
    errorMessage.value = errorText(error, 'Pendaftaran gagal. Coba lagi.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AuthLayout title="Buat akun Taskora" subtitle="Daftar dengan email untuk mulai menyuruh atau disuruh.">
    <form class="auth-form" @submit.prevent="submit">
      <div v-if="errorMessage" class="alert alert-error">{{ errorMessage }}</div>

      <div class="form-group">
        <label class="form-label" for="reg-name">Nama lengkap</label>
        <input id="reg-name" v-model.trim="form.name" class="form-input" autocomplete="name" required />
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-email">Email</label>
        <input
          id="reg-email"
          v-model.trim="form.email"
          class="form-input"
          type="email"
          autocomplete="email"
          placeholder="nama@student.ums.ac.id"
          required
        />
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-phone">Nomor WhatsApp</label>
        <input
          id="reg-phone"
          v-model.trim="form.phone"
          class="form-input"
          type="tel"
          autocomplete="tel"
          placeholder="08xxxxxxxxxx"
          required
        />
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label" for="reg-password">Password</label>
          <input
            id="reg-password"
            v-model="form.password"
            class="form-input"
            type="password"
            autocomplete="new-password"
            minlength="8"
            required
          />
          <span class="form-hint">Minimal 8 karakter.</span>
        </div>
        <div class="form-group">
          <label class="form-label" for="reg-password2">Ulangi password</label>
          <input
            id="reg-password2"
            v-model="form.password_confirmation"
            class="form-input"
            type="password"
            autocomplete="new-password"
            required
          />
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" :disabled="submitting">
        {{ submitting ? 'Mendaftarkan...' : 'Daftar' }}
      </button>

      <p class="switch">Sudah punya akun? <RouterLink to="/masuk">Masuk</RouterLink></p>
    </form>
  </AuthLayout>
</template>
