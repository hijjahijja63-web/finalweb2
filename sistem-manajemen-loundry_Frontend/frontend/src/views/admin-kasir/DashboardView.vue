<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Dashboard & Analisis</h2>
        <p class="text-sm text-slate-500">Ringkasan operasional laundry, grafik pendapatan, dan analisis kinerja bisnis.</p>
      </div>
      <div class="text-xs text-slate-400 font-semibold bg-white px-4 py-2 border border-slate-100 rounded-xl sm:self-center">
        Pembaruan Terakhir: <span class="text-slate-700 font-bold">{{ lastUpdated }}</span>
      </div>
    </div>

    <!-- 1. Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <!-- Total Orders Today -->
      <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs flex items-center gap-4">
        <div class="p-3 bg-blue-50 text-blue-600 rounded-2xl border border-blue-100/50">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2" />
          </svg>
        </div>
        <div>
          <span class="text-xs text-slate-400 font-semibold block uppercase tracking-wider">Order Hari Ini</span>
          <span class="text-2xl font-black text-slate-800">{{ summary.total_orders_today }}</span>
        </div>
      </div>

      <!-- Total Income Today -->
      <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs flex items-center gap-4">
        <div class="p-3 bg-emerald-50 text-emerald-600 rounded-2xl border border-emerald-100/50">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>
        <div>
          <span class="text-xs text-slate-400 font-semibold block uppercase tracking-wider">Omzet Hari Ini</span>
          <span class="text-2xl font-black text-slate-800">Rp {{ formatNumber(summary.revenue_today) }}</span>
        </div>
      </div>

      <!-- Pending Orders -->
      <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs flex items-center gap-4">
        <div class="p-3 bg-amber-50 text-amber-600 rounded-2xl border border-amber-100/50">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>
        <div>
          <span class="text-xs text-slate-400 font-semibold block uppercase tracking-wider">Cucian Belum Diambil</span>
          <span class="text-2xl font-black text-slate-800">{{ summary.pending_orders }}</span>
        </div>
      </div>
    </div>

    <!-- 2. Revenue Report Chart Section -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-6">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-50 pb-4">
        <div>
          <h3 class="text-base font-bold text-slate-800">Laporan Pendapatan</h3>
          <p class="text-xs text-slate-400">Analisis tren omzet masuk berdasarkan rentang waktu pengerjaan.</p>
        </div>

        <!-- Date Filters and Exports Toolbar -->
        <div class="flex flex-wrap items-center gap-3">
          <input
            type="date"
            v-model="dateFrom"
            @change="fetchRevenue"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
          />
          <input
            type="date"
            v-model="dateTo"
            @change="fetchRevenue"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
          />
          
          <div class="flex items-center gap-1.5 border-l border-slate-200 pl-3">
            <!-- Export PDF -->
            <button
              @click="exportPdf"
              class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition-all cursor-pointer"
              title="Unduh Laporan PDF"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            </button>
            
            <!-- Export Excel -->
            <button
              @click="exportExcel"
              class="p-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 rounded-xl transition-all cursor-pointer"
              title="Unduh Laporan Excel"
            >
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Chart Canvas Wrapper -->
      <div class="h-[300px] w-full relative">
        <div v-if="chartLoading" class="absolute inset-0 bg-white/80 z-10 flex items-center justify-center">
          <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
          </svg>
        </div>
        <canvas ref="chartCanvas"></canvas>
      </div>
    </div>

    <!-- 3. Top Services & Quick Links -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Top Services (Left 2 Columns) -->
      <div class="lg:col-span-2 bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
        <div>
          <h3 class="text-base font-bold text-slate-800">Layanan Paling Laris</h3>
          <p class="text-xs text-slate-400">Peringkat jenis layanan laundry paling sering dipesan oleh pelanggan.</p>
        </div>

        <div class="overflow-hidden border border-slate-50 rounded-2xl">
          <table class="min-w-full divide-y divide-slate-100 text-left text-xs text-slate-600">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-4 py-3 font-bold">Nama Layanan</th>
                <th class="px-4 py-3 font-bold text-center">Transaksi</th>
                <th class="px-4 py-3 font-bold text-right">Kuantitas Tercuci</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <tr v-if="topServices.length === 0">
                <td colspan="3" class="px-4 py-8 text-center text-slate-400 text-[11px]">
                  Data layanan terlaris kosong atau belum terekam.
                </td>
              </tr>
              <tr
                v-for="(s, index) in topServices"
                :key="index"
                class="hover:bg-slate-50/50"
              >
                <td class="px-4 py-3 font-semibold text-slate-800 flex items-center gap-2">
                  <span
                    class="w-5 h-5 rounded-md flex items-center justify-center text-[10px] font-bold"
                    :class="index === 0 ? 'bg-amber-100 text-amber-700' : index === 1 ? 'bg-slate-100 text-slate-700' : 'bg-slate-50 text-slate-500'"
                  >
                    {{ index + 1 }}
                  </span>
                  {{ s.service_name }}
                </td>
                <td class="px-4 py-3 text-center font-bold text-slate-700">{{ s.order_count }} Order</td>
                <td class="px-4 py-3 text-right font-bold text-slate-900">
                  {{ s.total_quantity }} {{ s.unit }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Quick Actions / Low Stock Widget -->
      <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
        <div>
          <h3 class="text-base font-bold text-slate-800">Stok Menipis</h3>
          <p class="text-xs text-slate-400">Inventaris bahan yang berada di bawah limit minimum.</p>
        </div>

        <div v-if="lowStockItems.length === 0" class="py-12 text-center text-xs text-slate-400">
          Semua persediaan bahan aman.
        </div>

        <div v-else class="space-y-3">
          <div
            v-for="item in lowStockItems"
            :key="item.id"
            class="flex items-center justify-between p-3 bg-rose-50/40 border border-rose-100/50 rounded-2xl"
          >
            <div>
              <span class="font-bold text-slate-800 text-xs block mb-0.5">{{ item.name }}</span>
              <span class="text-[10px] text-slate-400">Batas minimum: {{ item.min_stock }} {{ item.unit }}</span>
            </div>
            <span class="px-2.5 py-1 text-[10px] font-black bg-rose-100 text-rose-600 rounded-lg">
              {{ item.stock }} {{ item.unit }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import reportService from '@/services/reportService'
import stockService from '@/services/stockService'
import { useToastStore } from '@/stores/toast'
import { Chart, registerables } from 'chart.js'

Chart.register(...registerables)

const toastStore = useToastStore()

// State
const lastUpdated = ref('')
const chartLoading = ref(false)
const topServices = ref([])
const lowStockItems = ref([])

const summary = ref({
  total_orders_today: 0,
  revenue_today: 0,
  pending_orders: 0
})

// Date picker filters default (30 days ago to today)
const dateTo = ref(new Date().toISOString().split('T')[0])
const dateFrom = ref(new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0])

// Chart Instance
const chartCanvas = ref(null)
let chartInstance = null

// Utilities
const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

const updateClock = () => {
  lastUpdated.value = new Date().toLocaleTimeString('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  })
}

// Fetch dashboard statistical summary
const fetchSummary = async () => {
  try {
    const response = await reportService.getSummary()
    if (response.data.success) {
      summary.value = response.data.data
    }
  } catch (e) {
    console.error('Summary load error:', e)
  }
}

// Fetch top laris services ranking
const fetchTopServices = async () => {
  try {
    const response = await reportService.getTopServices()
    if (response.data.success) {
      topServices.value = response.data.data.slice(0, 5) // Take top 5
    }
  } catch (e) {
    console.error('Top services load error:', e)
  }
}

// Fetch low stock items alerts
const fetchLowStock = async () => {
  try {
    const response = await stockService.getLowStock()
    if (response.data.success) {
      lowStockItems.value = response.data.data.slice(0, 4) // Show top 4 alerts
    }
  } catch (e) {
    console.error('Low stock load error:', e)
  }
}

// Fetch daily revenue report and draw Chart
const fetchRevenue = async () => {
  chartLoading.value = true
  try {
    const params = {
      date_from: dateFrom.value,
      date_to: dateTo.value
    }
    const response = await reportService.getRevenueReport(params)
    if (response.data.success) {
      renderRevenueChart(response.data.data.report_data)
    }
  } catch (e) {
    console.error('Revenue load error:', e)
    toastStore.error('Gagal mengambil data tren pendapatan.')
  } finally {
    chartLoading.value = false
  }
}

// Chart.js render engine
const renderRevenueChart = (data) => {
  if (chartInstance) {
    chartInstance.destroy()
  }

  const ctx = chartCanvas.value.getContext('2d')
  
  // Format labels to localized date format
  const labels = data.map(item => {
    return new Date(item.date).toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'short'
    })
  })
  
  const revenues = data.map(item => item.revenue)

  chartInstance = new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Omzet Harian (Rp)',
          data: revenues,
          borderColor: '#2563eb', // blue-600
          borderWidth: 3,
          backgroundColor: (context) => {
            const chart = context.chart
            const { ctx, chartArea } = chart
            if (!chartArea) return null
            const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom)
            gradient.addColorStop(0, 'rgba(37, 99, 235, 0.25)')
            gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)')
            return gradient
          },
          fill: true,
          tension: 0.35,
          pointBackgroundColor: '#2563eb',
          pointBorderColor: '#ffffff',
          pointBorderWidth: 2,
          pointRadius: 4,
          pointHoverRadius: 6
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          backgroundColor: '#0f172a', // slate-900
          titleFont: { size: 11, weight: 'bold' },
          bodyFont: { size: 12, weight: 'bold' },
          padding: 10,
          borderRadius: 12,
          callbacks: {
            label: function (context) {
              return ' Pendapatan: Rp ' + formatNumber(context.raw)
            }
          }
        }
      },
      scales: {
        y: {
          grid: {
            color: '#f1f5f9'
          },
          ticks: {
            font: { size: 10, weight: '500' },
            color: '#94a3b8',
            callback: function (value) {
              return 'Rp ' + formatNumber(value)
            }
          }
        },
        x: {
          grid: {
            display: false
          },
          ticks: {
            font: { size: 10, weight: '500' },
            color: '#94a3b8'
          }
        }
      }
    }
  })
}

// Exports
const exportPdf = async () => {
  try {
    toastStore.info('Menyiapkan file PDF, mohon tunggu...')
    await reportService.exportPdf({
      date_from: dateFrom.value,
      date_to: dateTo.value
    })
    toastStore.success('Laporan PDF berhasil diunduh.')
  } catch (e) {
    toastStore.error('Gagal mengunduh laporan PDF.')
  }
}

const exportExcel = async () => {
  try {
    toastStore.info('Menyiapkan file Excel, mohon tunggu...')
    await reportService.exportExcel({
      date_from: dateFrom.value,
      date_to: dateTo.value
    })
    toastStore.success('Laporan Excel berhasil diunduh.')
  } catch (e) {
    toastStore.error('Gagal mengunduh laporan Excel.')
  }
}

onMounted(() => {
  updateClock()
  setInterval(updateClock, 1000)
  
  fetchSummary()
  fetchTopServices()
  fetchLowStock()
  fetchRevenue()
})
</script>
