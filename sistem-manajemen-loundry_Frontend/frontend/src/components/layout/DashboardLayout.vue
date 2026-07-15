<template>
  <div class="min-h-screen bg-slate-50 flex">
    <!-- Sidebar for Desktop -->
    <aside
      class="fixed inset-y-0 left-0 z-25 w-64 bg-slate-900 text-slate-300 border-r border-slate-800 transition-all duration-300 transform md:translate-x-0 md:static md:h-screen flex flex-col"
      :class="isSidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <!-- Sidebar Brand Header -->
      <div class="h-16 px-6 border-b border-slate-800 flex items-center gap-3 bg-slate-950/40">
        <div class="p-2 bg-blue-600 rounded-xl text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
          </svg>
        </div>
        <span class="font-bold text-white text-base tracking-wide">Antigravity Lndry</span>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
        <router-link
          v-for="link in filteredLinks"
          :key="link.path"
          :to="link.path"
          class="flex items-center gap-3.5 px-4 py-3 rounded-xl font-medium text-sm transition-all duration-150 group"
          :class="($route.path === link.path) || ($route.path.startsWith(link.path) && link.path !== '/dashboard')
            ? 'bg-blue-600 text-white shadow-xs'
            : 'text-slate-400 hover:bg-slate-800/60 hover:text-white'"
        >
          <!-- Dynamic Lucide-style Icon -->
          <component :is="link.icon" class="w-5 h-5 flex-shrink-0" />
          <span>{{ link.name }}</span>
        </router-link>
      </nav>

      <!-- Sidebar Footer (User Info & Logout) -->
      <div class="p-4 border-t border-slate-800 bg-slate-950/20">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/20 flex items-center justify-center text-blue-500 font-bold text-sm">
            {{ userInitials }}
          </div>
          <div class="flex-1 overflow-hidden">
            <h4 class="text-sm font-semibold text-white truncate">{{ authStore.user?.name }}</h4>
            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-800 text-slate-400">
              {{ authStore.user?.role }}
            </span>
          </div>
        </div>
        <button
          @click="handleLogout"
          class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-800 text-slate-400 hover:text-white hover:bg-rose-900/10 hover:border-rose-900/30 transition-all font-semibold text-xs cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
          </svg>
          Keluar
        </button>
      </div>
    </aside>

    <!-- Main Content Panel -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
      <!-- Topbar Header -->
      <header class="h-16 px-6 bg-white border-b border-slate-100 flex items-center justify-between flex-shrink-0">
        <div class="flex items-center gap-3">
          <!-- Hamburger Button for Mobile -->
          <button
            @click="isSidebarOpen = !isSidebarOpen"
            class="p-2 -ml-2 rounded-lg hover:bg-slate-100 text-slate-600 md:hidden cursor-pointer"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
          <h1 class="text-lg font-bold text-slate-800">{{ pageTitle }}</h1>
        </div>
        
        <!-- Live Clock Info & Quick Order Entry button -->
        <div class="flex items-center gap-4">
          <router-link
            to="/dashboard/orders/new"
            class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-all shadow-xs"
          >
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Order Baru
          </router-link>
        </div>
      </header>

      <!-- Page Content (Scrollable Container) -->
      <main class="flex-grow p-6 overflow-y-auto bg-slate-50/50">
        <router-view />
      </main>
    </div>

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div
      v-if="isSidebarOpen"
      @click="isSidebarOpen = false"
      class="fixed inset-0 z-20 bg-slate-900/40 backdrop-blur-xs md:hidden"
    ></div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

// Import icons as functional components
import {
  LayoutDashboard,
  Sparkles,
  Layers,
  ShoppingBag,
  Settings,
  Users,
  BarChart2
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const toastStore = useToastStore()

const isSidebarOpen = ref(false)

// Close mobile sidebar on route switch
router.afterEach(() => {
  isSidebarOpen.value = false
})

const links = [
  { path: '/dashboard', name: 'Dashboard', icon: LayoutDashboard },
  { path: '/dashboard/services', name: 'Layanan', icon: Sparkles },
  { path: '/dashboard/stock', name: 'Stok Bahan', icon: Layers },
  { path: '/dashboard/orders', name: 'Transaksi Order', icon: ShoppingBag },
  { path: '/dashboard/reports', name: 'Laporan', icon: BarChart2, role: 'admin' },
  { path: '/dashboard/settings', name: 'Pengaturan', icon: Settings, role: 'admin' },
  { path: '/dashboard/users', name: 'Manajemen User', icon: Users, role: 'admin' }
]

const filteredLinks = computed(() => {
  return links.filter(link => !link.role || link.role === authStore.role)
})

const pageTitle = computed(() => {
  if (route.path === '/dashboard/orders/new') return 'Buat Order Transaksi Baru'
  const matchingLink = links
    .slice()
    .sort((a, b) => b.path.length - a.path.length)
    .find(link => route.path.startsWith(link.path))
  return matchingLink ? matchingLink.name : 'Sistem Manajemen Laundry'
})

const userInitials = computed(() => {
  const name = authStore.user?.name || ''
  return name.split(' ').map(n => n[0]).slice(0, 2).join('').toUpperCase()
})

const handleLogout = async () => {
  if (confirm('Apakah Anda yakin ingin keluar dari sistem?')) {
    try {
      await authStore.logout()
      toastStore.success('Anda berhasil keluar dari sistem.')
    } catch (e) {
      toastStore.error('Gagal keluar dari sistem.')
    }
  }
}
</script>
