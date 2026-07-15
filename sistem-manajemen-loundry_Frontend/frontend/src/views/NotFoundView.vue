<template>
  <div class="min-h-screen flex items-center justify-center bg-slate-900 px-4 text-center relative overflow-hidden">
    <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-blue-600/20 rounded-full filter blur-3xl animate-pulse"></div>
    <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-indigo-600/10 rounded-full filter blur-3xl animate-pulse delay-1000"></div>

    <div class="max-w-md z-10">
      <h1 class="text-9xl font-black text-white/10 tracking-widest select-none">404</h1>
      <h2 class="text-2xl font-bold text-white mt-4">Halaman Tidak Ditemukan</h2>
      <p class="text-slate-400 mt-2 text-sm">Maaf, halaman yang Anda cari tidak dapat ditemukan atau telah dipindahkan.</p>
      <button
        @click="goBack"
        class="mt-6 inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm cursor-pointer transition-all active:scale-98"
      >
        <!-- Arrow back icon -->
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Kembali ke Beranda
      </button>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()

const goBack = () => {
  if (authStore.isAuthenticated) {
    router.push(authStore.role === 'pelanggan' ? '/portal' : '/dashboard')
  } else {
    router.push('/login')
  }
}
</script>
