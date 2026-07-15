<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center gap-4">
      <router-link
        :to="{ name: 'orders' }"
        class="p-2 bg-white hover:bg-slate-50 border border-slate-200 rounded-xl text-slate-600 transition-colors"
        title="Kembali ke Daftar Transaksi"
      >
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
      </router-link>
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Buat Transaksi Baru</h2>
        <p class="text-sm text-slate-500">Isi data pelanggan, pilih layanan, dan hitung kalkulasi pembayaran laundry.</p>
      </div>
    </div>

    <!-- Main Container Layout (2 Columns for Desktop/Tablet) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
      <!-- Left Column: Customer & Items (2/3 width) -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Customer Selection Card -->
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
              <span class="p-1 bg-blue-50 text-blue-600 rounded-lg">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
              </span>
              1. Pilih Pelanggan
            </h3>
            <router-link
              to="/users"
              class="text-xs text-blue-600 hover:text-blue-700 font-bold flex items-center gap-1"
            >
              + Pelanggan Baru
            </router-link>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Select Customer Dropdown -->
            <div class="space-y-1">
              <label for="customer_id" class="block text-xs font-semibold text-slate-500 mb-1">
                Nama Pelanggan <span class="text-rose-500">*</span>
              </label>
              <select
                id="customer_id"
                v-model="orderForm.customer_id"
                class="block w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-200 text-sm cursor-pointer"
                :class="{ 'border-rose-500 focus:ring-rose-500/20': formErrors.customer_id }"
              >
                <option value="">-- Pilih Pelanggan --</option>
                <option v-for="c in customers" :key="c.id" :value="c.id">
                  {{ c.name }} ({{ c.email }})
                </option>
              </select>
              <p v-if="formErrors.customer_id" class="mt-1 text-xs text-rose-500 font-medium">
                {{ formErrors.customer_id[0] }}
              </p>
            </div>

            <!-- Readonly info helper -->
            <div v-if="selectedCustomer" class="p-3 bg-slate-50 rounded-2xl flex flex-col justify-center text-xs text-slate-600">
              <p><span class="font-bold text-slate-800">Email:</span> {{ selectedCustomer.email }}</p>
              <p class="mt-1"><span class="font-bold text-slate-800">Role:</span> Pelanggan Terdaftar</p>
            </div>
          </div>
        </div>

        <!-- Items Selection Card -->
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
              <span class="p-1 bg-blue-50 text-blue-600 rounded-lg">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
              </span>
              2. Detail Item & Layanan
            </h3>
            <BaseButton
              variant="secondary"
              size="sm"
              @click="addItemRow"
            >
              + Tambah Baris
            </BaseButton>
          </div>

          <!-- Items Row list -->
          <div class="space-y-4">
            <div
              v-for="(item, index) in orderForm.items"
              :key="index"
              class="p-4 bg-slate-50/50 border border-slate-100 rounded-2xl relative flex flex-col md:flex-row items-stretch md:items-center gap-4"
            >
              <!-- Service select dropdown -->
              <div class="flex-1 space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Layanan</label>
                <select
                  v-model="item.service_id"
                  @change="onServiceChange(index)"
                  class="block w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all text-xs cursor-pointer"
                >
                  <option value="">-- Pilih Layanan --</option>
                  <option v-for="s in availableServices" :key="s.id" :value="s.id">
                    {{ s.name }} (Rp {{ formatNumber(s.price) }}/{{ s.unit }})
                  </option>
                </select>
              </div>

              <!-- Quantity input & unit label -->
              <div class="w-full md:w-32 space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Qty / Berat</label>
                <div class="relative flex items-center">
                  <input
                    type="number"
                    step="0.1"
                    min="0.1"
                    v-model.number="item.quantity"
                    class="block w-full pl-3 pr-10 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all text-xs font-semibold"
                    placeholder="1.0"
                  />
                  <span class="absolute right-3 text-[10px] font-bold text-slate-400 uppercase">
                    {{ getServiceUnit(item.service_id) || '-' }}
                  </span>
                </div>
              </div>

              <!-- Item Subtotal Info -->
              <div class="w-full md:w-36 space-y-1">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Subtotal</label>
                <div class="px-3 py-2 bg-slate-100 rounded-xl text-xs font-bold text-slate-700 h-9 flex items-center">
                  Rp {{ formatNumber(calculateItemSubtotal(item)) }}
                </div>
              </div>

              <!-- Remove row button -->
              <div class="flex items-center justify-end md:pt-4">
                <button
                  type="button"
                  @click="removeItemRow(index)"
                  :disabled="orderForm.items.length === 1"
                  class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                  title="Hapus baris ini"
                >
                  <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
          
          <p v-if="formErrors.items" class="text-xs text-rose-500 font-medium">
            {{ formErrors.items[0] || 'Layanan item tidak valid.' }}
          </p>
        </div>
      </div>

      <!-- Right Column: Summary & Checkout (1/3 width) -->
      <div class="space-y-6">
        <!-- Billing Details Card -->
        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-5">
          <h3 class="text-base font-bold text-slate-800 border-b border-slate-100 pb-3 flex items-center gap-2">
            <span class="p-1 bg-blue-50 text-blue-600 rounded-lg">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
              </svg>
            </span>
            3. Ringkasan Tagihan
          </h3>

          <div class="space-y-3">
            <!-- Services Count -->
            <div class="flex justify-between items-center text-xs text-slate-400 font-semibold">
              <span>Total Item Layanan</span>
              <span class="text-slate-700 font-bold">{{ totalItemsCount }} Baris</span>
            </div>

            <!-- Grand Total Price display -->
            <div class="p-4 bg-slate-900 text-white rounded-2xl flex flex-col justify-center">
              <span class="text-[10px] uppercase font-bold tracking-wider opacity-60">Total Pembayaran</span>
              <span class="text-2xl font-black mt-1">Rp {{ formatNumber(grandTotal) }}</span>
            </div>
          </div>

          <!-- Notes Input -->
          <div class="space-y-1">
            <label for="notes" class="block text-xs font-semibold text-slate-500 mb-1">Catatan Pesanan</label>
            <textarea
              id="notes"
              v-model="orderForm.notes"
              class="block w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all text-xs min-h-[80px] resize-y"
              placeholder="Contoh: Lipat rapi, pisahkan baju putih, dsb..."
            ></textarea>
          </div>

          <!-- Action Buttons -->
          <div class="space-y-2">
            <BaseButton
              variant="primary"
              class="w-full justify-center"
              size="lg"
              :loading="submitting"
              @click="submitOrder"
            >
              Simpan Transaksi Order
            </BaseButton>
            <BaseButton
              variant="secondary"
              class="w-full justify-center"
              size="md"
              @click="resetOrderForm"
              :disabled="submitting"
            >
              Reset Form
            </BaseButton>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import userService from '@/services/userService'
import serviceService from '@/services/serviceService'
import orderService from '@/services/orderService'
import { useToastStore } from '@/stores/toast'
import BaseButton from '@/components/ui/BaseButton.vue'

const router = useRouter()
const toastStore = useToastStore()

// State
const customers = ref([])
const availableServices = ref([])
const submitting = ref(false)
const formErrors = ref({})

const orderForm = ref({
  customer_id: '',
  notes: '',
  items: [
    { service_id: '', quantity: 1 }
  ]
})

// Utilities
const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

const getServiceUnit = (serviceId) => {
  const s = availableServices.value.find(item => item.id === serviceId)
  return s ? s.unit : ''
}

const calculateItemSubtotal = (item) => {
  if (!item.service_id) return 0
  const s = availableServices.value.find(service => service.id === item.service_id)
  return s ? s.price * (item.quantity || 0) : 0
}

// Computeds
const selectedCustomer = computed(() => {
  return customers.value.find(c => c.id === orderForm.value.customer_id) || null
})

const totalItemsCount = computed(() => {
  return orderForm.value.items.length
})

const grandTotal = computed(() => {
  return orderForm.value.items.reduce((total, item) => {
    return total + calculateItemSubtotal(item)
  }, 0)
})

// Load master data on mount
const loadData = async () => {
  try {
    // 1. Load customers (users list filtered by pelanggan)
    const custRes = await userService.getAll({ role: 'pelanggan', paginate: 'false' })
    if (custRes.data.success) {
      customers.value = custRes.data.data
    }

    // 2. Load services without pagination
    const servRes = await serviceService.getAll({ paginate: 'false' })
    if (servRes.data.success) {
      availableServices.value = servRes.data.data
    }
  } catch (error) {
    console.error('Failed to load master data for order:', error)
    toastStore.error('Gagal memuat data pendukung order.')
  }
}

// Items modification actions
const addItemRow = () => {
  orderForm.value.items.push({ service_id: '', quantity: 1 })
}

const removeItemRow = (index) => {
  if (orderForm.value.items.length > 1) {
    orderForm.value.items.splice(index, 1)
  }
}

const onServiceChange = (index) => {
  const item = orderForm.value.items[index]
  // reset/default quantity on service switch
  item.quantity = 1
}

const resetOrderForm = () => {
  if (confirm('Apakah Anda yakin ingin mengosongkan form order?')) {
    orderForm.value = {
      customer_id: '',
      notes: '',
      items: [
        { service_id: '', quantity: 1 }
      ]
    }
    formErrors.value = {}
  }
}

// Submit Order Transaction
const submitOrder = async () => {
  formErrors.value = {}
  
  // Custom Validation
  if (!orderForm.value.customer_id) {
    formErrors.value.customer_id = ['Pelanggan wajib dipilih.']
    toastStore.error('Form belum lengkap. Silakan periksa kolom input.')
    return
  }

  const invalidItems = orderForm.value.items.filter(item => !item.service_id || !item.quantity)
  if (invalidItems.length > 0) {
    toastStore.error('Layanan dan kuantitas di setiap baris harus diisi.')
    return
  }

  submitting.value = true

  const payload = {
    customer_id: Number(orderForm.value.customer_id),
    notes: orderForm.value.notes,
    items: orderForm.value.items.map(item => ({
      service_id: Number(item.service_id),
      quantity: Number(item.quantity)
    }))
  }

  try {
    const response = await orderService.create(payload)
    if (response.data.success) {
      toastStore.success('Transaksi order baru berhasil disimpan.')
      
      // Redirect straight to list with highlighting or to the details
      const newOrderId = response.data.data.id
      router.push({ name: 'orders' })
    }
  } catch (error) {
    if (error.errors) {
      formErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal menyimpan transaksi order baru.')
    }
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  loadData()
})
</script>
