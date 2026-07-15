<template>
  <div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Laporan Pendapatan</h1>
        <p class="text-sm text-slate-500 mt-0.5">Analitik keuangan & performa layanan laundry</p>
      </div>
      <!-- Export buttons -->
      <div class="flex items-center gap-2">
        <BaseButton variant="secondary" :loading="exportingExcel" @click="handleExportExcel" :disabled="!hasData">
          <template #icon>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
          </template>
          Export Excel
        </BaseButton>
        <BaseButton variant="secondary" :loading="exportingPdf" @click="handleExportPdf" :disabled="!hasData">
          <template #icon>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
          </template>
          Export PDF
        </BaseButton>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
      <div class="flex flex-col sm:flex-row items-end gap-4">
        <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Dari Tanggal</label>
            <input
              id="filter-date-from"
              v-model="filters.dateFrom"
              type="date"
              class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Sampai Tanggal</label>
            <input
              id="filter-date-to"
              v-model="filters.dateTo"
              type="date"
              class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Kelompokkan</label>
            <select
              id="filter-group-by"
              v-model="filters.groupBy"
              class="w-full px-4 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all"
            >
              <option value="daily">Harian</option>
              <option value="monthly">Bulanan</option>
            </select>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <BaseButton variant="ghost" @click="resetFilters">Reset</BaseButton>
          <BaseButton variant="primary" :loading="loading" @click="fetchReport">
            <template #icon>
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </template>
            Tampilkan
          </BaseButton>
        </div>
      </div>
      <!-- Quick date range chips -->
      <div class="mt-4 flex flex-wrap gap-2">
        <button
          v-for="preset in datePresets"
          :key="preset.label"
          @click="applyPreset(preset)"
          class="px-3 py-1 text-xs font-medium rounded-full border transition-all"
          :class="activePreset === preset.label
            ? 'bg-blue-600 border-blue-600 text-white'
            : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-blue-50 hover:border-blue-300 hover:text-blue-700'"
        >
          {{ preset.label }}
        </button>
      </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div
        v-for="card in kpiCards"
        :key="card.label"
        class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex items-center gap-4"
      >
        <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0" :class="card.bgClass">
          <component :is="card.icon" class="w-6 h-6" :class="card.iconClass" />
        </div>
        <div class="min-w-0">
          <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide truncate">{{ card.label }}</p>
          <p v-if="loading" class="h-5 bg-slate-100 rounded animate-pulse w-24 mt-1"></p>
          <p v-else class="text-xl font-bold text-slate-800 mt-0.5">{{ card.value }}</p>
        </div>
      </div>
    </div>

    <!-- Revenue Chart -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-base font-bold text-slate-800">Grafik Pendapatan</h2>
          <p class="text-xs text-slate-500 mt-0.5">{{ filters.groupBy === 'monthly' ? 'Pendapatan per bulan' : 'Pendapatan per hari' }}</p>
        </div>
      </div>
      <div class="relative" style="height: 300px;">
        <div v-if="loading" class="absolute inset-0 flex items-center justify-center">
          <div class="flex flex-col items-center gap-3">
            <svg class="animate-spin w-8 h-8 text-blue-500" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" /><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" /></svg>
            <p class="text-sm text-slate-400">Memuat grafik...</p>
          </div>
        </div>
        <div v-else-if="!hasData" class="absolute inset-0 flex items-center justify-center">
          <div class="text-center">
            <svg class="w-14 h-14 text-slate-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
            <p class="text-sm font-medium text-slate-400">Tidak ada data untuk periode ini</p>
          </div>
        </div>
        <canvas v-show="!loading && hasData" ref="chartCanvas" id="revenue-chart"></canvas>
      </div>
    </div>

    <!-- Bottom Section: Revenue Table + Top Services -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

      <!-- Revenue Table -->
      <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
          <h2 class="text-base font-bold text-slate-800">Rincian Pendapatan</h2>
        </div>
        <div v-if="loading" class="p-6 space-y-3">
          <div v-for="i in 5" :key="i" class="h-10 bg-slate-50 rounded-xl animate-pulse"></div>
        </div>
        <div v-else-if="!hasData" class="flex flex-col items-center justify-center py-16 text-slate-400">
          <svg class="w-10 h-10 mb-3 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
          <p class="text-sm font-medium">Tidak ada data</p>
        </div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-5 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Periode</th>
                <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wide">Jml Order</th>
                <th class="px-5 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Pendapatan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr
                v-for="(row, index) in revenueData"
                :key="row.period || index"
                class="hover:bg-slate-50/60 transition-colors"
              >
                <td class="px-5 py-3.5 text-sm font-medium text-slate-700">{{ row.period || row.date || row.month }}</td>
                <td class="px-5 py-3.5 text-sm text-slate-600 text-right">{{ row.total_orders ?? row.orders_count ?? '-' }}</td>
                <td class="px-5 py-3.5 text-sm font-bold text-emerald-600 text-right">{{ formatCurrency(row.total_revenue) }}</td>
              </tr>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200">
              <tr>
                <td class="px-5 py-3 text-sm font-bold text-slate-700">Total</td>
                <td class="px-5 py-3 text-sm font-bold text-slate-700 text-right">{{ totalOrders }}</td>
                <td class="px-5 py-3 text-sm font-bold text-emerald-700 text-right">{{ formatCurrency(totalRevenue) }}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Top Services Card -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
          <h2 class="text-base font-bold text-slate-800">Layanan Terlaris</h2>
          <p class="text-xs text-slate-500 mt-0.5">Berdasarkan total pesanan</p>
        </div>
        <div v-if="loadingTopServices" class="p-6 space-y-3">
          <div v-for="i in 5" :key="i" class="h-12 bg-slate-50 rounded-xl animate-pulse"></div>
        </div>
        <div v-else-if="!topServices.length" class="flex flex-col items-center justify-center py-16 text-slate-400">
          <svg class="w-10 h-10 mb-3 text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" /></svg>
          <p class="text-sm font-medium">Tidak ada data</p>
        </div>
        <ul v-else class="divide-y divide-slate-50">
          <li
            v-for="(service, index) in topServices"
            :key="service.id || service.service_name"
            class="flex items-center gap-4 px-5 py-4 hover:bg-slate-50/60 transition-colors"
          >
            <!-- Rank Badge -->
            <div
              class="w-7 h-7 rounded-full text-xs font-bold flex items-center justify-center shrink-0"
              :class="rankClass(index)"
            >
              {{ index + 1 }}
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-slate-700 truncate">{{ service.service_name || service.name }}</p>
              <p class="text-xs text-slate-400">{{ service.total_orders ?? service.orders_count ?? 0 }} order</p>
            </div>
            <div class="text-right shrink-0">
              <p class="text-sm font-bold text-emerald-600">{{ formatCurrency(service.total_revenue) }}</p>
            </div>
          </li>
        </ul>
      </div>

    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch, nextTick } from 'vue'
import {
  Chart,
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  PointElement,
  BarController,
  LineController,
  Tooltip,
  Legend,
  Filler
} from 'chart.js'
import reportService from '@/services/reportService'
import { useToastStore } from '@/stores/toast'
import BaseButton from '@/components/ui/BaseButton.vue'
import { TrendingUp, ShoppingBag, DollarSign, Calendar } from 'lucide-vue-next'

// Register Chart.js components
Chart.register(
  CategoryScale,
  LinearScale,
  BarElement,
  LineElement,
  PointElement,
  BarController,
  LineController,
  Tooltip,
  Legend,
  Filler
)

const toastStore = useToastStore()

// --- State ---
const loading = ref(false)
const loadingTopServices = ref(false)
const exportingExcel = ref(false)
const exportingPdf = ref(false)
const revenueData = ref([])
const topServices = ref([])
const activePreset = ref('30 Hari Terakhir')

// --- Chart ---
const chartCanvas = ref(null)
let chartInstance = null

// --- Filters ---
const today = new Date()
const formatDate = (d) => d.toISOString().split('T')[0]

const filters = ref({
  dateFrom: formatDate(new Date(today.getFullYear(), today.getMonth(), 1)),
  dateTo: formatDate(today),
  groupBy: 'daily'
})

const datePresets = [
  {
    label: '7 Hari Terakhir',
    from: () => {
      const d = new Date(); d.setDate(d.getDate() - 6); return formatDate(d)
    },
    to: () => formatDate(today),
    groupBy: 'daily'
  },
  {
    label: '30 Hari Terakhir',
    from: () => {
      const d = new Date(); d.setDate(d.getDate() - 29); return formatDate(d)
    },
    to: () => formatDate(today),
    groupBy: 'daily'
  },
  {
    label: 'Bulan Ini',
    from: () => formatDate(new Date(today.getFullYear(), today.getMonth(), 1)),
    to: () => formatDate(today),
    groupBy: 'daily'
  },
  {
    label: 'Bulan Lalu',
    from: () => {
      const d = new Date(today.getFullYear(), today.getMonth() - 1, 1); return formatDate(d)
    },
    to: () => {
      const d = new Date(today.getFullYear(), today.getMonth(), 0); return formatDate(d)
    },
    groupBy: 'daily'
  },
  {
    label: 'Tahun Ini',
    from: () => formatDate(new Date(today.getFullYear(), 0, 1)),
    to: () => formatDate(today),
    groupBy: 'monthly'
  }
]

const applyPreset = (preset) => {
  filters.value.dateFrom = preset.from()
  filters.value.dateTo = preset.to()
  filters.value.groupBy = preset.groupBy
  activePreset.value = preset.label
  fetchReport()
}

const resetFilters = () => {
  filters.value = {
    dateFrom: formatDate(new Date(today.getFullYear(), today.getMonth(), 1)),
    dateTo: formatDate(today),
    groupBy: 'daily'
  }
  activePreset.value = ''
  fetchReport()
}

// --- Computed ---
const hasData = computed(() => revenueData.value.length > 0)

const totalRevenue = computed(() =>
  revenueData.value.reduce((sum, row) => sum + Number(row.revenue || 0), 0)
)

const totalOrders = computed(() =>
  revenueData.value.reduce((sum, row) => sum + Number(row.total_orders ?? row.orders_count ?? 0), 0)
)

const avgRevenue = computed(() =>
  revenueData.value.length > 0 ? totalRevenue.value / revenueData.value.length : 0
)

const kpiCards = computed(() => [
  {
    label: 'Total Pendapatan',
    value: formatCurrency(totalRevenue.value),
    icon: DollarSign,
    bgClass: 'bg-emerald-50',
    iconClass: 'text-emerald-600'
  },
  {
    label: 'Total Order',
    value: totalOrders.value.toLocaleString('id-ID'),
    icon: ShoppingBag,
    bgClass: 'bg-blue-50',
    iconClass: 'text-blue-600'
  },
  {
    label: 'Rata-rata per Periode',
    value: formatCurrency(avgRevenue.value),
    icon: TrendingUp,
    bgClass: 'bg-violet-50',
    iconClass: 'text-violet-600'
  },
  {
    label: 'Total Periode',
    value: `${revenueData.value.length} ${filters.value.groupBy === 'monthly' ? 'Bulan' : 'Hari'}`,
    icon: Calendar,
    bgClass: 'bg-amber-50',
    iconClass: 'text-amber-600'
  }
])

// --- Helpers ---
const formatCurrency = (val) => {
  const num = Number(val || 0)
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num)
}

const rankClass = (index) => {
  if (index === 0) return 'bg-amber-100 text-amber-700'
  if (index === 1) return 'bg-slate-200 text-slate-600'
  if (index === 2) return 'bg-orange-100 text-orange-700'
  return 'bg-slate-100 text-slate-500'
}

// --- Fetch Data ---
const fetchReport = async () => {
  loading.value = true
  try {
    const params = {
      date_from: filters.value.dateFrom,
      date_to: filters.value.dateTo,
      group_by: filters.value.groupBy
    }
    const res = await reportService.getRevenueReport(params)
    // Backend wraps data in { report_data, summary }. Use report_data array.
    revenueData.value = res.data.data?.report_data ?? []
    await nextTick()
    renderChart()
  } catch (err) {
    toastStore.error('Gagal memuat data laporan.')
    console.error(err)
  } finally {
    loading.value = false
  }
}

const fetchTopServices = async () => {
  loadingTopServices.value = true
  try {
    const res = await reportService.getTopServices()
    topServices.value = res.data.data ?? []
  } catch (err) {
    console.error('Gagal memuat layanan terlaris:', err)
  } finally {
    loadingTopServices.value = false
  }
}

// --- Chart.js ---
const renderChart = () => {
  if (!chartCanvas.value || revenueData.value.length === 0) return

  if (chartInstance) {
    chartInstance.destroy()
    chartInstance = null
  }

  // Backend returns { date, revenue, total_orders } per row
  const labels = revenueData.value.map(r => r.date || r.period || r.month)
  const values = revenueData.value.map(r => Number(r.revenue || 0))

  chartInstance = new Chart(chartCanvas.value, {
    type: 'bar',
    data: {
      labels,
      datasets: [
        {
          label: 'Pendapatan (Rp)',
          data: values,
          backgroundColor: 'rgba(59, 130, 246, 0.8)',
          borderColor: 'rgb(37, 99, 235)',
          borderWidth: 2,
          borderRadius: 8,
          borderSkipped: false
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (ctx) => ` ${formatCurrency(ctx.parsed.y)}`
          },
          backgroundColor: 'rgb(15, 23, 42)',
          titleColor: '#94a3b8',
          bodyColor: '#f1f5f9',
          padding: 12,
          cornerRadius: 12,
          displayColors: false
        }
      },
      scales: {
        x: {
          grid: { display: false },
          ticks: {
            color: '#94a3b8',
            font: { size: 11 },
            maxRotation: 45,
            minRotation: 0
          }
        },
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(148, 163, 184, 0.15)' },
          border: { dash: [4, 4] },
          ticks: {
            color: '#94a3b8',
            font: { size: 11 },
            callback: (val) => {
              if (val >= 1_000_000) return `${(val / 1_000_000).toFixed(1)}jt`
              if (val >= 1_000) return `${(val / 1_000).toFixed(0)}rb`
              return val
            }
          }
        }
      }
    }
  })
}

// --- Export ---
const handleExportExcel = async () => {
  exportingExcel.value = true
  try {
    await reportService.exportExcel({
      date_from: filters.value.dateFrom,
      date_to: filters.value.dateTo,
      group_by: filters.value.groupBy
    })
    toastStore.success('File Excel berhasil diunduh!')
  } catch {
    toastStore.error('Gagal mengekspor ke Excel.')
  } finally {
    exportingExcel.value = false
  }
}

const handleExportPdf = async () => {
  exportingPdf.value = true
  try {
    await reportService.exportPdf({
      date_from: filters.value.dateFrom,
      date_to: filters.value.dateTo,
      group_by: filters.value.groupBy
    })
    toastStore.success('File PDF berhasil diunduh!')
  } catch {
    toastStore.error('Gagal mengekspor ke PDF.')
  } finally {
    exportingPdf.value = false
  }
}

// --- Lifecycle ---
onMounted(() => {
  // Apply default "30 hari terakhir" preset
  const defaultPreset = datePresets.find(p => p.label === '30 Hari Terakhir')
  if (defaultPreset) applyPreset(defaultPreset)
  else fetchReport()
  fetchTopServices()
})

onBeforeUnmount(() => {
  if (chartInstance) chartInstance.destroy()
})

watch(() => filters.value.groupBy, () => {
  activePreset.value = ''
})
</script>
