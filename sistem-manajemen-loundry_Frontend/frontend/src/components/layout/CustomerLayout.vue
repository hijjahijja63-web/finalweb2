<template>
  <div class="min-h-screen bg-slate-50 flex flex-col">
    <!-- Main Customer Navigation Header -->
    <header class="bg-slate-900 border-b border-slate-800 text-slate-300 sticky top-0 z-40">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
          <!-- Brand Logo -->
          <div class="flex items-center gap-3">
            <router-link to="/portal" class="flex items-center gap-2 text-white font-bold tracking-wide">
              <div class="p-2 bg-blue-600 rounded-xl text-white">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
              </div>
              <span class="text-sm sm:text-base font-extrabold">Portal Pelanggan</span>
            </router-link>
          </div>

          <!-- Navigation Links -->
          <nav class="hidden md:flex space-x-4">
            <router-link
              to="/portal"
              class="px-3 py-2 rounded-xl text-sm font-semibold transition-colors"
              :class="$route.path === '/portal' || $route.path.startsWith('/portal/orders') ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
            >
              Riwayat Cucian
            </router-link>
            <router-link
              to="/portal/pickup"
              class="px-3 py-2 rounded-xl text-sm font-semibold transition-colors"
              :class="$route.path === '/portal/pickup' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800'"
            >
              Request Antar-Jemput
            </router-link>
          </nav>

          <!-- User Controls / Logout -->
          <div class="flex items-center gap-4">
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-lg bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-500 font-bold text-xs">
                {{ userInitials }}
              </div>
              <div class="hidden sm:block">
                <p class="text-xs font-bold text-white leading-none">{{ authStore.user?.name }}</p>
                <span class="text-[10px] text-slate-400 leading-none">Pelanggan</span>
              </div>
            </div>

            <button
              @click="handleLogout"
              class="p-2 text-slate-400 hover:text-white hover:bg-slate-800 rounded-lg transition-colors cursor-pointer"
              title="Keluar"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Mobile Nav Bar (Bottom Navigation) -->
    <nav class="md:hidden bg-slate-900 border-t border-slate-800 text-slate-400 fixed bottom-0 left-0 right-0 z-40 flex justify-around h-16 items-center">
      <router-link
        to="/portal"
        class="flex flex-col items-center justify-center flex-1 h-full py-1 text-xs font-semibold"
        :class="$route.path === '/portal' || $route.path.startsWith('/portal/orders') ? 'text-white bg-slate-950/20' : 'text-slate-400 hover:text-slate-200'"
      >
        <svg class="w-5.5 h-5.5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
        </svg>
        <span>Riwayat</span>
      </router-link>
      <router-link
        to="/portal/pickup"
        class="flex flex-col items-center justify-center flex-1 h-full py-1 text-xs font-semibold"
        :class="$route.path === '/portal/pickup' ? 'text-white bg-slate-950/20' : 'text-slate-400 hover:text-slate-200'"
      >
        <svg class="w-5.5 h-5.5 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>Antar-Jemput</span>
      </router-link>
    </nav>

    <!-- Main Content wrapper -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 md:pb-6">
      <router-view />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const authStore = useAuthStore()
const toastStore = useToastStore()
const router = useRouter()

const userInitials = computed(() => {
  const name = authStore.user?.name || ''
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
})

const handleLogout = async () => {
  if (confirm('Apakah Anda yakin ingin keluar dari portal?')) {
    try {
      await authStore.logout()
      toastStore.success('Anda berhasil keluar dari portal.')
    } catch (e) {
      toastStore.error('Gagal keluar.')
    }
  }
}
</script>
