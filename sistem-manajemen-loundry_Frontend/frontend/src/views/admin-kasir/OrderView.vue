<template>
  <div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Transaksi Order Laundry</h2>
        <p class="text-sm text-slate-500">Kelola pesanan masuk, pantau progres pencucian, cetak struk, dan catat pembayaran.</p>
      </div>
      <router-link
        to="/orders/new"
        class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition-all shadow-xs sm:self-center"
      >
        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
        </svg>
        Order Baru
      </router-link>
    </div>

    <!-- Data Table -->
    <DataTable
      :headers="headers"
      :items="orders"
      :loading="loading"
      :meta="meta"
      search-placeholder="Cari invoice atau pelanggan..."
      @search="handleSearch"
      @page-change="handlePageChange"
    >
      <!-- Filters Slot (Complex Filters) -->
      <template #filters>
        <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
          <!-- Filter Status Order -->
          <select
            v-model="filterStatus"
            @change="triggerFilter"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
          >
            <option value="">Semua Status Order</option>
            <option value="diterima">Diterima</option>
            <option value="diproses">Diproses</option>
            <option value="selesai">Selesai</option>
            <option value="diambil">Diambil</option>
            <option value="dibatalkan">Dibatalkan</option>
          </select>

          <!-- Filter Date From -->
          <input
            type="date"
            v-model="filterDateFrom"
            @change="triggerFilter"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
            placeholder="Dari Tanggal"
          />

          <!-- Filter Date To -->
          <input
            type="date"
            v-model="filterDateTo"
            @change="triggerFilter"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
            placeholder="Sampai Tanggal"
          />

          <!-- Reset Filter Button -->
          <button
            v-if="filterStatus || filterDateFrom || filterDateTo"
            @click="resetFilters"
            class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-all cursor-pointer"
            title="Reset Filter"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </template>

      <!-- Formatting Invoice Code Cell -->
      <template #cell(invoice_code)="{ item }">
        <span class="font-bold text-slate-900 font-mono text-xs">
          {{ item.invoice_code }}
        </span>
      </template>

      <!-- Formatting Customer Cell -->
      <template #cell(customer)="{ item }">
        <div class="font-semibold text-slate-800">{{ item.customer?.name }}</div>
        <div class="text-[10px] text-slate-400">{{ item.customer?.email }}</div>
      </template>

      <!-- Formatting Grand Total Cell -->
      <template #cell(total_price)="{ item }">
        <span class="font-bold text-slate-700">
          Rp {{ formatNumber(item.total_price) }}
        </span>
      </template>

      <!-- Status Order Badge Cell -->
      <template #cell(status)="{ item }">
        <StatusBadge :value="item.status" type="order" />
      </template>

      <!-- Status Payment Badge Cell -->
      <template #cell(payment_status)="{ item }">
        <StatusBadge
          :value="item.payment_summary?.status || 'belum_bayar'"
          type="payment"
        />
      </template>

      <!-- Date Created Cell -->
      <template #cell(created_at)="{ item }">
        <span class="text-xs text-slate-400">
          {{ formatDate(item.created_at) }}
        </span>
      </template>

      <!-- Actions Cell -->
      <template #cell(actions)="{ item }">
        <button
          @click="openDetailModal(item.id)"
          class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 font-bold rounded-xl text-xs transition-colors cursor-pointer"
        >
          Detail
        </button>
      </template>
    </DataTable>

    <!-- Modal Detail Order (Includes Status Update & Payments & QR Code) -->
    <BaseModal
      :show="showDetailModal"
      title="Rincian Transaksi Order"
      size="2xl"
      @close="closeDetailModal"
    >
      <div v-if="detailLoading" class="py-12 flex flex-col items-center justify-center gap-3">
        <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        <span class="text-sm font-medium text-slate-500">Memuat rincian order...</span>
      </div>

      <div v-else-if="selectedOrder" class="space-y-6">
        <!-- Section 1: Order Metadata -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-slate-50 p-5 rounded-2xl border border-slate-100">
          <div class="space-y-2 text-xs">
            <div>
              <span class="text-slate-400 block font-semibold uppercase tracking-wider">No. Invoice</span>
              <span class="text-sm font-extrabold text-slate-800 font-mono">{{ selectedOrder.invoice_code }}</span>
            </div>
            <div>
              <span class="text-slate-400 block font-semibold uppercase tracking-wider">Pelanggan</span>
              <span class="text-sm font-bold text-slate-800">{{ selectedOrder.customer?.name }}</span>
            </div>
            <div>
              <span class="text-slate-400 block font-semibold uppercase tracking-wider">Kasir Pembuat</span>
              <span class="text-slate-700 font-medium">{{ selectedOrder.cashier?.name || 'Sistem' }}</span>
            </div>
          </div>

          <div class="space-y-2 text-xs">
            <div>
              <span class="text-slate-400 block font-semibold uppercase tracking-wider">Tanggal Masuk</span>
              <span class="text-slate-700 font-medium">{{ formatDate(selectedOrder.created_at) }}</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <span class="text-slate-400 block font-semibold uppercase tracking-wider">Status Order</span>
                <StatusBadge :value="selectedOrder.status" type="order" class="mt-1" />
              </div>
              <div>
                <span class="text-slate-400 block font-semibold uppercase tracking-wider">Pembayaran</span>
                <StatusBadge :value="selectedOrder.payment_summary?.status" type="payment" class="mt-1" />
              </div>
            </div>
          </div>
        </div>

        <!-- Section 2: Items Table -->
        <div>
          <h4 class="text-sm font-bold text-slate-800 mb-2">Item Layanan Laundry</h4>
          <div class="overflow-hidden border border-slate-100 rounded-xl">
            <table class="min-w-full divide-y divide-slate-100 text-left text-xs text-slate-600">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-4 py-2.5 font-bold">Nama Layanan</th>
                  <th class="px-4 py-2.5 font-bold text-center">Qty / Berat</th>
                  <th class="px-4 py-2.5 font-bold text-right">Harga Satuan</th>
                  <th class="px-4 py-2.5 font-bold text-right">Subtotal</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                <tr v-for="item in selectedOrder.items" :key="item.id">
                  <td class="px-4 py-3 font-semibold text-slate-800">{{ item.service_name }}</td>
                  <td class="px-4 py-3 text-center font-bold text-slate-700">{{ item.quantity }} {{ item.unit }}</td>
                  <td class="px-4 py-3 text-right">Rp {{ formatNumber(item.price) }}</td>
                  <td class="px-4 py-3 text-right font-bold text-slate-800">Rp {{ formatNumber(item.subtotal) }}</td>
                </tr>
                <tr class="bg-slate-50 font-bold text-slate-800 text-sm">
                  <td colspan="3" class="px-4 py-3 text-right">Total Tagihan</td>
                  <td class="px-4 py-3 text-right text-blue-600">Rp {{ formatNumber(selectedOrder.total_price) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="selectedOrder.notes" class="mt-2.5 text-xs text-slate-500 italic p-3 bg-amber-50 rounded-xl border border-amber-100/50">
            <span class="font-bold block text-amber-800 mb-0.5">Catatan Kasir:</span>
            "{{ selectedOrder.notes }}"
          </p>
        </div>

        <!-- Layout 2 Columns inside Detail: Status Action & Payments Receipt -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-slate-100">
          <!-- Left Column: Status update & QR Code -->
          <div class="space-y-4">
            <!-- Order Status Controls -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-3">
              <h5 class="text-xs font-bold text-slate-700">Update Status Order</h5>
              <div class="flex items-center gap-2">
                <select
                  v-model="statusUpdateVal"
                  class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
                >
                  <option value="diterima">Diterima</option>
                  <option value="diproses">Diproses</option>
                  <option value="selesai">Selesai</option>
                  <option value="diambil">Diambil (Selesai Penyerahan)</option>
                  <option value="dibatalkan">Dibatalkan</option>
                </select>
                <BaseButton
                  variant="primary"
                  size="sm"
                  :loading="statusUpdating"
                  @click="submitStatusUpdate"
                >
                  Update
                </BaseButton>
              </div>
            </div>

            <!-- QR Code Card -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 flex items-center gap-4">
              <div class="w-20 h-20 bg-white p-1 rounded-xl border border-slate-200 flex items-center justify-center overflow-hidden">
                <img
                  v-if="selectedOrder"
                  :src="orderService.getQrCodeUrl(selectedOrder.id)"
                  alt="Invoice QR Code"
                  class="w-full h-full object-contain"
                />
              </div>
              <div class="text-xs">
                <span class="font-bold text-slate-700 block mb-1">QR Code Pelacakan</span>
                <p class="text-slate-400 leading-relaxed">
                  Gunakan QR Code ini pada nota belanja pelanggan agar mereka bisa melacak progres cucian di portal mandiri.
                </p>
              </div>
            </div>
          </div>

          <!-- Right Column: Payments Details & Add Payment -->
          <div class="space-y-4">
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-4">
              <h5 class="text-xs font-bold text-slate-700 border-b border-slate-200/50 pb-2">Status Pembayaran</h5>
              
              <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-2 bg-white rounded-xl border border-slate-200">
                  <span class="text-slate-400 block text-[9px] font-bold uppercase tracking-wider mb-0.5">Tagihan</span>
                  <span class="font-bold text-slate-800">Rp {{ formatNumber(selectedOrder.total_price) }}</span>
                </div>
                <div class="p-2 bg-white rounded-xl border border-slate-200">
                  <span class="text-slate-400 block text-[9px] font-bold uppercase tracking-wider mb-0.5">Dibayar</span>
                  <span class="font-bold text-emerald-600">Rp {{ formatNumber(selectedOrder.payment_summary?.amount_paid || 0) }}</span>
                </div>
                <div class="p-2 bg-white rounded-xl border border-slate-200">
                  <span class="text-slate-400 block text-[9px] font-bold uppercase tracking-wider mb-0.5">Sisa</span>
                  <span class="font-bold text-rose-600">Rp {{ formatNumber(selectedOrder.payment_summary?.remaining_balance || 0) }}</span>
                </div>
              </div>

              <!-- History payments -->
              <div v-if="paymentsHistory.length > 0" class="space-y-1.5">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Histori Pembayaran:</span>
                <div class="space-y-1 max-h-[80px] overflow-y-auto pr-1">
                  <div
                    v-for="p in paymentsHistory"
                    :key="p.id"
                    class="flex justify-between items-center text-[10px] p-2 bg-white rounded-lg border border-slate-100"
                  >
                    <span class="text-slate-500 font-medium">
                      {{ formatDate(p.created_at) }} ({{ p.payment_method }})
                    </span>
                    <span class="font-bold text-emerald-600">
                      +Rp {{ formatNumber(p.amount_paid) }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Pay Form (Only if balance > 0) -->
              <div v-if="selectedOrder.payment_summary?.remaining_balance > 0" class="space-y-2 pt-2 border-t border-slate-200/50">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Catat Pembayaran Baru:</span>
                <div class="grid grid-cols-2 gap-2">
                  <input
                    type="number"
                    v-model.number="paymentForm.amount"
                    class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-semibold"
                    placeholder="Nominal Bayar"
                    min="1"
                    :max="selectedOrder.payment_summary?.remaining_balance"
                  />
                  <select
                    v-model="paymentForm.method"
                    class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
                  >
                    <option value="tunai">Tunai / Cash</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="qris">QRIS / E-Wallet</option>
                  </select>
                </div>
                <BaseButton
                  variant="primary"
                  size="sm"
                  class="w-full justify-center text-xs mt-1"
                  :loading="paymentSaving"
                  @click="submitPayment"
                >
                  Simpan Pembayaran
                </BaseButton>
              </div>
            </div>
          </div>
        </div>
      </div>

      <template #footer>
        <BaseButton variant="secondary" @click="closeDetailModal">
          Tutup
        </BaseButton>
        <BaseButton
          v-if="selectedOrder"
          variant="primary"
          @click="openPrintWindow"
        >
          <template #icon>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
            </svg>
          </template>
          Cetak Nota Struk
        </BaseButton>
      </template>
    </BaseModal>

    <!-- Invisible Invoice Print Area (Thermal Receipt Style 80mm) -->
    <div id="print-area" class="hidden">
      <div class="ticket">
        <p class="title">{{ settings.laundry_name || 'Antigravity Laundry' }}</p>
        <p class="subtitle">{{ settings.laundry_address || 'Jl. Pahlawan No. 45, Bandung' }}</p>
        <p class="subtitle">Telp: {{ settings.laundry_phone || '-' }}</p>
        <div class="divider">================================</div>
        
        <div class="meta-row">
          <span>Invoice: {{ selectedOrder?.invoice_code }}</span>
        </div>
        <div class="meta-row">
          <span>Pelanggan: {{ selectedOrder?.customer?.name }}</span>
        </div>
        <div class="meta-row">
          <span>Tanggal: {{ formatDate(selectedOrder?.created_at) }}</span>
        </div>
        <div class="meta-row">
          <span>Kasir: {{ selectedOrder?.cashier?.name || 'Sistem' }}</span>
        </div>
        <div class="divider">================================</div>

        <!-- Items -->
        <div class="items-list">
          <div v-for="item in selectedOrder?.items" :key="item.id" class="item-row">
            <div class="item-name">{{ item.service_name }}</div>
            <div class="item-details">
              <span>{{ item.quantity }} {{ item.unit }} x Rp {{ formatNumber(item.price) }}</span>
              <span>Rp {{ formatNumber(item.subtotal) }}</span>
            </div>
          </div>
        </div>
        <div class="divider">================================</div>

        <!-- Totals -->
        <div class="total-row text-bold">
          <span>Grand Total:</span>
          <span>Rp {{ formatNumber(selectedOrder?.total_price || 0) }}</span>
        </div>
        <div class="total-row">
          <span>Jumlah Dibayar:</span>
          <span>Rp {{ formatNumber(selectedOrder?.payment_summary?.amount_paid || 0) }}</span>
        </div>
        <div class="total-row">
          <span>Sisa Tagihan:</span>
          <span :class="{ 'text-bold': selectedOrder?.payment_summary?.remaining_balance > 0 }">
            Rp {{ formatNumber(selectedOrder?.payment_summary?.remaining_balance || 0) }}
          </span>
        </div>
        <div class="total-row">
          <span>Status Pembayaran:</span>
          <span class="text-uppercase">{{ selectedOrder?.payment_summary?.status || 'belum_bayar' }}</span>
        </div>
        <div class="divider">================================</div>

        <div class="footer-msg">
          <p>Terima kasih atas kepercayaan Anda!</p>
          <p>Status cucian dapat dilacak melalui</p>
          <p>Portal Pelanggan Antigravity</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import orderService from '@/services/orderService'
import paymentService from '@/services/paymentService'
import settingService from '@/services/settingService'
import { useToastStore } from '@/stores/toast'
import DataTable from '@/components/ui/DataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'

const toastStore = useToastStore()

// State lists
const orders = ref([])
const loading = ref(false)
const meta = ref(null)
const settings = ref({})

// Query search filters
const searchKey = ref('')
const currentPage = ref(1)
const filterStatus = ref('')
const filterDateFrom = ref('')
const filterDateTo = ref('')

// Modal states
const showDetailModal = ref(false)
const detailLoading = ref(false)
const selectedOrder = ref(null)

// Actions inner modal state
const statusUpdateVal = ref('diterima')
const statusUpdating = ref(false)

const paymentsHistory = ref([])
const paymentSaving = ref(false)
const paymentForm = ref({
  amount: '',
  method: 'tunai'
})

// Table Headers
const headers = [
  { text: 'Kode Invoice', value: 'invoice_code', sortable: true, class: 'font-mono' },
  { text: 'Pelanggan', value: 'customer' },
  { text: 'Tanggal Masuk', value: 'created_at', sortable: true },
  { text: 'Total Harga', value: 'total_price', sortable: true },
  { text: 'Status Order', value: 'status', class: 'text-center' },
  { text: 'Pembayaran', value: 'payment_status', class: 'text-center' },
  { text: 'Aksi', value: 'actions', class: 'text-right' }
]

// Formatting
const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

const formatDate = (isoString) => {
  if (!isoString) return '-'
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

// Fetch orders list
const fetchOrders = async () => {
  loading.value = true
  try {
    const params = {
      search: searchKey.value,
      page: currentPage.value,
      per_page: 10
    }
    if (filterStatus.value) params.status = filterStatus.value
    if (filterDateFrom.value) params.date_from = filterDateFrom.value
    if (filterDateTo.value) params.date_to = filterDateTo.value

    const response = await orderService.getAll(params)
    if (response.data.success) {
      orders.value = response.data.data
      meta.value = response.data.meta
    }
  } catch (error) {
    console.error('Failed to load orders:', error)
    toastStore.error('Gagal memuat transaksi order.')
  } finally {
    loading.value = false
  }
}

// Load Laundry shop details for invoice print layout
const loadSettings = async () => {
  try {
    const response = await settingService.get()
    if (response.data.success) {
      settings.value = response.data.data
    }
  } catch (e) {
    console.error('Settings load error:', e)
  }
}

// Filter triggers
const triggerFilter = () => {
  currentPage.value = 1
  fetchOrders()
}

const handleSearch = (query) => {
  searchKey.value = query
  currentPage.value = 1
  fetchOrders()
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchOrders()
}

const resetFilters = () => {
  filterStatus.value = ''
  filterDateFrom.value = ''
  filterDateTo.value = ''
  currentPage.value = 1
  fetchOrders()
}

// Detail modal triggers
const openDetailModal = async (id) => {
  showDetailModal.value = true
  detailLoading.value = true
  selectedOrder.value = null
  paymentsHistory.value = []

  try {
    // 1. Fetch Order details
    const orderRes = await orderService.getById(id)
    if (orderRes.data.success) {
      selectedOrder.value = orderRes.data.data
      statusUpdateVal.value = selectedOrder.value.status
      // Default amount paid suggest to remaining balance
      paymentForm.value = {
        amount: selectedOrder.value.payment_summary?.remaining_balance || '',
        method: 'tunai'
      }
    }

    // 2. Fetch payments history
    const payRes = await paymentService.getHistory(id)
    if (payRes.data.success) {
      paymentsHistory.value = payRes.data.data
    }
  } catch (error) {
    console.error('Failed to load order details:', error)
    toastStore.error('Gagal mengambil detail transaksi.')
    closeDetailModal()
  } finally {
    detailLoading.value = false
  }
}

const closeDetailModal = () => {
  showDetailModal.value = false
}

// Status update
const submitStatusUpdate = async () => {
  statusUpdating.value = true
  try {
    const response = await orderService.updateStatus(selectedOrder.value.id, statusUpdateVal.value)
    if (response.data.success) {
      toastStore.success(response.data.message || 'Status order berhasil diperbarui.')
      // Refresh details
      openDetailModal(selectedOrder.value.id)
      fetchOrders()
    }
  } catch (error) {
    toastStore.error(error.message || 'Gagal mengubah status order.')
  } finally {
    statusUpdating.value = false
  }
}

// Record Payment
const submitPayment = async () => {
  if (!paymentForm.value.amount || paymentForm.value.amount <= 0) {
    toastStore.warning('Masukkan nominal pembayaran yang valid.')
    return
  }

  paymentSaving.value = true
  const payload = {
    order_id: selectedOrder.value.id,
    payment_method: paymentForm.value.method,
    amount_paid: Number(paymentForm.value.amount)
  }

  try {
    const response = await paymentService.create(payload)
    if (response.data.success) {
      toastStore.success('Pembayaran berhasil dicatat!')
      // Refresh modal
      openDetailModal(selectedOrder.value.id)
      fetchOrders()
    }
  } catch (error) {
    toastStore.error(error.message || 'Gagal menyimpan pembayaran.')
  } finally {
    paymentSaving.value = false
  }
}

// Print Receipt
const openPrintWindow = () => {
  const printContent = document.getElementById('print-area').innerHTML
  const originalContent = document.body.innerHTML
  
  // Create a clean new window to prevent tailwind style overlays or sidebar rendering interference
  const printWindow = window.open('', '_blank', 'width=400,height=600')
  printWindow.document.write(`
    <html>
      <head>
        <title>Nota Struk: ${selectedOrder.value.invoice_code}</title>
        <style>
          body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            color: #000;
            background: #fff;
            padding: 10px;
            margin: 0;
            width: 280px;
          }
          .ticket {
            width: 100%;
          }
          .title {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            margin: 0 0 4px 0;
            text-transform: uppercase;
          }
          .subtitle {
            font-size: 10px;
            text-align: center;
            margin: 0 0 2px 0;
          }
          .divider {
            text-align: center;
            margin: 6px 0;
          }
          .meta-row {
            margin-bottom: 2px;
          }
          .items-list {
            margin: 6px 0;
          }
          .item-row {
            margin-bottom: 5px;
          }
          .item-name {
            font-weight: bold;
          }
          .item-details {
            display: flex;
            justify-content: space-between;
            padding-left: 10px;
          }
          .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
          }
          .text-bold {
            font-weight: bold;
          }
          .text-uppercase {
            text-transform: uppercase;
          }
          .footer-msg {
            text-align: center;
            margin-top: 15px;
            font-size: 9px;
          }
          .footer-msg p {
            margin: 0 0 2px 0;
          }
        </style>
      </head>
      <body>
        ${printContent}
        <script>
          window.onload = function() {
            window.print();
            setTimeout(function() { window.close(); }, 500);
          }
        <\/script>
      </body>
    </html>
  `)
  printWindow.document.close()
}

onMounted(() => {
  fetchOrders()
  loadSettings()
})
</script>
