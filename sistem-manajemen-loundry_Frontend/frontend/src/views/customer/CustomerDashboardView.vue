<template>
  <div class="space-y-6 pb-12">
    <!-- Header/Welcome Banner -->
    <div class="p-6 bg-slate-900 text-white rounded-3xl relative overflow-hidden shadow-xl">
      <div class="absolute top-0 right-0 w-32 h-32 bg-blue-600/30 rounded-full filter blur-xl"></div>
      <div class="relative z-10 space-y-1">
        <span class="text-xs font-bold uppercase tracking-wider text-blue-400">Portal Pelanggan</span>
        <h2 class="text-2xl font-black">Halo, {{ authStore.user?.name }}!</h2>
        <p class="text-xs text-slate-300">Pantau perkembangan cucian Anda secara real-time di bawah ini.</p>
      </div>
    </div>

    <!-- Quick Stats Summary -->
    <div class="grid grid-cols-3 gap-4">
      <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center space-y-1">
        <span class="text-[10px] text-slate-400 font-bold block uppercase tracking-wider">Total Order</span>
        <span class="text-lg font-black text-slate-800">{{ stats.total }}</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center space-y-1">
        <span class="text-[10px] text-slate-400 font-bold block uppercase tracking-wider">Diproses</span>
        <span class="text-lg font-black text-amber-600">{{ stats.active }}</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center space-y-1">
        <span class="text-[10px] text-slate-400 font-bold block uppercase tracking-wider">Selesai</span>
        <span class="text-lg font-black text-emerald-600">{{ stats.completed }}</span>
      </div>
    </div>

    <!-- Orders Section -->
    <div class="space-y-3">
      <div class="flex items-center justify-between">
        <h3 class="text-sm font-extrabold text-slate-800">Riwayat Cucian Anda</h3>
        <span class="text-xs text-slate-400">{{ orders.length }} Transaksi</span>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="py-12 flex flex-col items-center justify-center gap-3 bg-white rounded-3xl border border-slate-100">
        <svg class="animate-spin h-7 w-7 text-blue-600" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        <span class="text-xs font-semibold text-slate-400">Memuat riwayat...</span>
      </div>

      <!-- Empty State -->
      <div v-else-if="orders.length === 0" class="py-16 bg-white rounded-3xl border border-slate-100 text-center space-y-3 px-6">
        <div class="p-3 bg-slate-50 text-slate-400 rounded-full w-12 h-12 flex items-center justify-center mx-auto">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v4h16z" />
          </svg>
        </div>
        <h4 class="text-sm font-bold text-slate-800">Cucian Anda Kosong</h4>
        <p class="text-xs text-slate-400 max-w-xs mx-auto">
          Anda belum memiliki transaksi laundry di toko kami. Silakan kunjungi gerai kami untuk mencuci.
        </p>
      </div>

      <!-- Orders Card List (Highly mobile responsive) -->
      <div v-else class="space-y-4">
        <div
          v-for="order in orders"
          :key="order.id"
          class="bg-white p-5 rounded-3xl border border-slate-100 shadow-xs hover:border-blue-200 transition-all space-y-4"
        >
          <!-- Card Header (Invoice & Date) -->
          <div class="flex justify-between items-start">
            <div>
              <span class="font-bold text-slate-900 font-mono text-sm block">{{ order.invoice_code }}</span>
              <span class="text-[10px] text-slate-400">{{ formatDate(order.created_at) }}</span>
            </div>
            <StatusBadge :value="order.status" type="order" />
          </div>

          <!-- Card Body (Items preview & total price) -->
          <div class="flex justify-between items-end border-t border-slate-50 pt-3">
            <div>
              <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-0.5">Total Biaya</span>
              <span class="text-base font-black text-slate-800">Rp {{ formatNumber(order.total_price) }}</span>
            </div>
            <router-link
              :to="`/portal/orders/${order.id}`"
              class="px-4 py-2 bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold text-xs rounded-xl transition-all"
            >
              Lacak Cucian
            </router-link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import orderService from '@/services/orderService'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import StatusBadge from '@/components/ui/StatusBadge.vue'

const authStore = useAuthStore()
const toastStore = useToastStore()

// State
const orders = ref([])
const loading = ref(false)

// Computeds for statistics
const stats = computed(() => {
  const total = orders.value.length
  const active = orders.value.filter(o => ['diterima', 'diproses', 'selesai'].includes(o.status)).length
  const completed = orders.value.filter(o => o.status === 'diambil').length
  return { total, active, completed }
})

// Utilities
const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

const formatDate = (isoString) => {
  return new Date(isoString).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
}

// Fetch orders list for this customer
const fetchMyOrders = async () => {
  loading.value = true
  try {
    const response = await orderService.getAll()
    if (response.data.success) {
      orders.value = response.data.data
    }
  } catch (error) {
    console.error('Failed to load my orders:', error)
    toastStore.error('Gagal mengambil data riwayat cucian.')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchMyOrders()
})
</script>
