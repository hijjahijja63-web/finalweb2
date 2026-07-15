<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-900 px-4 py-12 relative overflow-hidden">
    <!-- Premium background glowing shapes -->
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-600/25 rounded-full filter blur-3xl animate-pulse"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-indigo-600/20 rounded-full filter blur-3xl animate-pulse delay-1000"></div>

    <div class="w-full max-w-md z-10">
      <!-- Logo / Header -->
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center p-3 bg-blue-600/10 rounded-2xl border border-blue-500/20 mb-3">
          <!-- Laundry logo SVG -->
          <svg class="h-8 w-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
          </svg>
        </div>
        <h2 class="text-3xl font-extrabold text-white tracking-tight">Antigravity Laundry</h2>
        <p class="mt-2 text-sm text-slate-400">Selamat datang kembali! Silakan masuk ke akun Anda</p>
      </div>

      <!-- Login Card -->
      <div class="border border-white/10 rounded-3xl p-8 shadow-2xl glass-panel-dark">
        <form @submit.prevent="handleLogin" class="space-y-5">
          <!-- Email Input -->
          <div>
            <label for="email" class="block text-sm font-semibold text-slate-300 mb-1.5">Email Address</label>
            <div class="relative">
              <input
                id="email"
                type="email"
                v-model="form.email"
                required
                class="block w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition-all duration-200 text-sm"
                :class="{ 'border-rose-500 focus:ring-rose-500/30': errors.email }"
                placeholder="laundry@gmail.com"
              />
            </div>
            <p v-if="errors.email" class="mt-1 text-xs text-rose-400 font-medium">
              {{ errors.email[0] }}
            </p>
          </div>

          <!-- Password Input -->
          <div>
            <label for="password" class="block text-sm font-semibold text-slate-300 mb-1.5">Password</label>
            <div class="relative">
              <input
                id="password"
                type="password"
                v-model="form.password"
                required
                class="block w-full px-4 py-3 bg-white/5 border border-white/10 rounded-xl text-white placeholder-slate-500 focus:outline-hidden focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition-all duration-200 text-sm"
                :class="{ 'border-rose-500 focus:ring-rose-500/30': errors.password }"
                placeholder="••••••••"
              />
            </div>
            <p v-if="errors.password" class="mt-1 text-xs text-rose-400 font-medium">
              {{ errors.password[0] }}
            </p>
          </div>

          <!-- Submit Button -->
          <button
            type="submit"
            :disabled="loading"
            class="w-full flex items-center justify-center px-5 py-3 border border-transparent text-sm font-bold rounded-xl text-white bg-blue-600 hover:bg-blue-700 focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 cursor-pointer transition-all duration-150 disabled:opacity-60 active:scale-98"
          >
            <svg v-if="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
            </svg>
            {{ loading ? 'Sedang Masuk...' : 'Masuk' }}
          </button>
        </form>

        <!-- Form Footer links -->
        <div class="mt-6 text-center text-sm">
          <p class="text-slate-400">
            Belum punya akun?
            <router-link to="/register" class="text-blue-500 hover:text-blue-400 font-bold transition-colors">
              Daftar Sekarang
            </router-link>
          </p>
        </div>
      </div>

      <!-- Quick Login Demo Credentials (Helpful for testing) -->
      <div class="mt-6 p-4 border border-white/5 bg-white/5 rounded-2xl text-xs text-slate-400">
        <p class="font-bold text-slate-300 mb-1 text-center">Akses Demo Cepat:</p>
        <div class="grid grid-cols-3 gap-2 text-center">
          <div>
            <p class="text-slate-300 font-semibold">Admin</p>
            <p>admin@laundry.com</p>
            <p class="opacity-60">password</p>
          </div>
          <div>
            <p class="text-slate-300 font-semibold">Kasir</p>
            <p>kasir@laundry.com</p>
            <p class="opacity-60">password</p>
          </div>
          <div>
            <p class="text-slate-300 font-semibold">Pelanggan</p>
            <p>pelanggan@laundry.com</p>
            <p class="opacity-60">password</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const authStore = useAuthStore()
const toastStore = useToastStore()

const form = ref({
  email: '',
  password: ''
})

const loading = ref(false)
const errors = ref({})

const handleLogin = async () => {
  loading.value = true
  errors.value = {}

  try {
    const data = await authStore.login(form.value)
    toastStore.success('Login berhasil! Selamat datang kembali.')
    
    // Redirect based on role
    const role = data.data.user.role
    if (role === 'admin' || role === 'kasir') {
      router.push('/dashboard')
    } else {
      router.push('/portal')
    }
  } catch (err) {
    if (err.errors) {
      errors.value = err.errors
    }
    toastStore.error(err.message || 'Login gagal. Silakan periksa kredensial Anda.')
  } finally {
    loading.value = false
  }
}
</script>
