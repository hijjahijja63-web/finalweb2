<template>
  <div class="space-y-6 pb-12">
    <!-- Header -->
    <div class="flex items-center gap-3">
      <router-link
        to="/portal"
        class="p-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-slate-600 transition-colors"
        title="Kembali ke Dashboard"
      >
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
      </router-link>
      <div>
        <h2 class="text-xl font-bold text-slate-900">Pelacakan Cucian</h2>
        <p class="text-xs text-slate-500">Lihat progres real-time cucian dan status pembayaran Anda.</p>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="py-16 flex flex-col items-center justify-center gap-3 bg-white rounded-3xl border border-slate-100 shadow-xs">
      <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
      </svg>
      <span class="text-xs font-semibold text-slate-400">Mengambil status cucian...</span>
    </div>

    <div v-else-if="order" class="space-y-6">
      <!-- Cancellation Banner -->
      <div v-if="order.status === 'dibatalkan'" class="p-4 bg-rose-50 border border-rose-100 rounded-2xl flex items-center gap-3 text-rose-700">
        <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div class="text-xs">
          <span class="font-bold block">Order Dibatalkan</span>
          <p>Transaksi ini telah dibatalkan oleh pihak laundry. Silakan hubungi kami untuk info lebih lanjut.</p>
        </div>
      </div>

      <!-- Real-time Progress Bar Step (Hidden if cancelled) -->
      <div v-else class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-6">
        <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider text-center">Progres Pengerjaan</h3>
        
        <!-- Step Indicators (Vertical on mobile, horizontal on desktop) -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 md:gap-0 relative">
          <!-- Horizontal Connecting line (desktop) -->
          <div class="hidden md:block absolute left-8 right-8 top-5 h-0.5 bg-slate-100 -z-1">
            <div
              class="h-full bg-blue-600 transition-all duration-500"
              :style="{ width: progressPercentage + '%' }"
            ></div>
          </div>

          <!-- Step 1: Diterima -->
          <div class="flex md:flex-col items-center gap-3 md:gap-2 flex-1 w-full text-left md:text-center z-10">
            <div
              class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs border transition-all duration-300"
              :class="getStepClasses(1)"
            >
              ✓
            </div>
            <div>
              <span class="font-bold text-xs text-slate-800 block">Diterima</span>
              <span class="text-[9px] text-slate-400">Pakaian masuk outlet</span>
            </div>
          </div>

          <!-- Step 2: Diproses -->
          <div class="flex md:flex-col items-center gap-3 md:gap-2 flex-1 w-full text-left md:text-center z-10">
            <div
              class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs border transition-all duration-300"
              :class="getStepClasses(2)"
            >
              2
            </div>
            <div>
              <span class="font-bold text-xs text-slate-800 block">Diproses</span>
              <span class="text-[9px] text-slate-400">Pencucian & Setrika</span>
            </div>
          </div>

          <!-- Step 3: Selesai -->
          <div class="flex md:flex-col items-center gap-3 md:gap-2 flex-1 w-full text-left md:text-center z-10">
            <div
              class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs border transition-all duration-300"
              :class="getStepClasses(3)"
            >
              3
            </div>
            <div>
              <span class="font-bold text-xs text-slate-800 block">Selesai</span>
              <span class="text-[9px] text-slate-400">Rapi & Siap Diambil</span>
            </div>
          </div>

          <!-- Step 4: Diambil -->
          <div class="flex md:flex-col items-center gap-3 md:gap-2 flex-1 w-full text-left md:text-center z-10">
            <div
              class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs border transition-all duration-300"
              :class="getStepClasses(4)"
            >
              4
            </div>
            <div>
              <span class="font-bold text-xs text-slate-800 block">Diambil</span>
              <span class="text-[9px] text-slate-400">Sudah diserahkan</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Info Cards -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Col 1 & 2: Order Items (Span 2) -->
        <div class="md:col-span-2 space-y-6">
          <!-- Items Summary Card -->
          <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-50 pb-2">Rincian Cucian</h3>
            
            <div class="divide-y divide-slate-100">
              <div v-for="item in order.items" :key="item.id" class="py-3 flex justify-between items-center text-xs">
                <div>
                  <span class="font-bold text-slate-800 block mb-0.5">{{ item.service_name }}</span>
                  <span class="text-slate-400">{{ item.quantity }} {{ item.unit }} x Rp {{ formatNumber(item.price) }}</span>
                </div>
                <span class="font-bold text-slate-800">Rp {{ formatNumber(item.subtotal) }}</span>
              </div>
            </div>

            <!-- Notes if any -->
            <p v-if="order.notes" class="text-xs text-slate-500 italic p-3 bg-amber-50 rounded-2xl border border-amber-100/50">
              <span class="font-bold block text-amber-800 mb-0.5">Catatan Anda:</span>
              "{{ order.notes }}"
            </p>
          </div>

          <!-- Payments History -->
          <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-50 pb-2">Riwayat Pembayaran</h3>

            <div v-if="payments.length === 0" class="text-center py-6 text-xs text-slate-400">
              Belum ada pencatatan pembayaran untuk order ini.
            </div>

            <div v-else class="space-y-2">
              <div
                v-for="p in payments"
                :key="p.id"
                class="flex justify-between items-center p-3 bg-slate-50 rounded-2xl border border-slate-100 text-xs"
              >
                <div>
                  <span class="font-bold text-slate-800 uppercase block mb-0.5">{{ p.payment_method }}</span>
                  <span class="text-slate-400 text-[10px]">{{ formatDate(p.created_at) }}</span>
                </div>
                <span class="font-bold text-emerald-600">+Rp {{ formatNumber(p.amount_paid) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Col 3: Invoice Info & QR Code -->
        <div class="space-y-6">
          <!-- QR Code Card -->
          <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs flex flex-col items-center text-center space-y-4">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider w-full border-b border-slate-50 pb-2">
              QR Code Tracking
            </h3>
            
            <div class="w-36 h-36 bg-slate-50 p-2 rounded-2xl border border-slate-200 flex items-center justify-center overflow-hidden">
              <img
                :src="orderService.getQrCodeUrl(order.id)"
                alt="Order QR Code"
                class="w-full h-full object-contain"
              />
            </div>
            
            <div class="text-xs">
              <span class="font-bold text-slate-800 block font-mono text-sm mb-1">{{ order.invoice_code }}</span>
              <p class="text-slate-400 leading-relaxed text-[11px]">
                Kasir kami dapat memindai QR Code ini untuk mempercepat pencarian data atau proses pengambilan cucian.
              </p>
            </div>
          </div>

          <!-- Billing Info Summary -->
          <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
            <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider border-b border-slate-50 pb-2">
              Status Tagihan
            </h3>

            <div class="space-y-2 text-xs">
              <div class="flex justify-between">
                <span class="text-slate-400">Total Tagihan</span>
                <span class="font-bold text-slate-700">Rp {{ formatNumber(order.total_price) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-400">Sudah Dibayar</span>
                <span class="font-bold text-emerald-600">Rp {{ formatNumber(order.payment_summary?.amount_paid || 0) }}</span>
              </div>
              <div class="flex justify-between border-t border-slate-100 pt-2 font-bold text-sm">
                <span class="text-slate-800">Sisa Tagihan</span>
                <span class="text-rose-600">Rp {{ formatNumber(order.payment_summary?.remaining_balance || 0) }}</span>
              </div>
            </div>

            <div class="pt-2">
              <div class="text-center p-2.5 bg-slate-50 rounded-2xl border border-slate-100 text-[10px] text-slate-500 font-semibold leading-relaxed">
                Status Pembayaran:<br/>
                <span class="text-xs font-black text-slate-800 uppercase tracking-wider block mt-1">
                  {{ order.payment_summary?.status.replace('_', ' ') }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import orderService from '@/services/orderService'
import paymentService from '@/services/paymentService'
import { useToastStore } from '@/stores/toast'
import StatusBadge from '@/components/ui/StatusBadge.vue'

const route = useRoute()
const toastStore = useToastStore()

// State
const order = ref(null)
const payments = ref([])
const loading = ref(false)

const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

const formatDate = (isoString) => {
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

// Map order status to progress values
const statusStepMap = {
  'diterima': 1,
  'diproses': 2,
  'selesai': 3,
  'diambil': 4
}

const progressPercentage = computed(() => {
  if (!order.value) return 0
  const currentStep = statusStepMap[order.value.status] || 1
  return ((currentStep - 1) / 3) * 100
})

const getStepClasses = (stepNumber) => {
  if (!order.value) return 'border-slate-200 text-slate-400 bg-white'
  
  const currentStep = statusStepMap[order.value.status] || 1
  
  if (currentStep === stepNumber) {
    return 'border-blue-600 text-blue-600 bg-blue-50/50 font-black ring-4 ring-blue-500/10'
  } else if (currentStep > stepNumber) {
    return 'border-emerald-600 text-white bg-emerald-600'
  } else {
    return 'border-slate-200 text-slate-300 bg-slate-50'
  }
}

// Load Details
const loadOrderDetails = async () => {
  loading.value = true
  const orderId = Number(route.params.id)
  
  try {
    // 1. Fetch Order data
    const orderRes = await orderService.getById(orderId)
    if (orderRes.data.success) {
      order.value = orderRes.data.data
    }

    // 2. Fetch payments history
    const payRes = await paymentService.getHistory(orderId)
    if (payRes.data.success) {
      payments.value = payRes.data.data
    }
  } catch (error) {
    console.error('Failed to load tracking details:', error)
    toastStore.error('Gagal mengambil data pelacakan.')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadOrderDetails()
})
</script>
