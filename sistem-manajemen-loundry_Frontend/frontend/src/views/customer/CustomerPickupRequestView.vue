<template>
  <div class="space-y-6 pb-12">
    <!-- Header -->
    <div>
      <h2 class="text-xl font-bold text-slate-900">Request Antar-Jemput</h2>
      <p class="text-xs text-slate-500">Minta kurir kami menjemput pakaian kotor atau mengantarkan pakaian bersih ke rumah Anda.</p>
    </div>

    <!-- Main Grid Layout (Form & History) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
      <!-- Left Column: Form (Span 2) -->
      <div class="lg:col-span-2 bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-50 pb-2">Formulir Pengajuan</h3>

        <form @submit.prevent="handleSubmit" class="space-y-4">
          <!-- Customer Name (Readonly) -->
          <FormInput
            id="customer_name"
            label="Nama Lengkap Pelanggan"
            v-model="form.name"
            disabled
            required
          />

          <!-- Pickup Time -->
          <FormInput
            id="pickup_time"
            label="Rencana Waktu Penjemputan"
            type="datetime-local"
            v-model="form.pickup_time"
            required
            :error="errors.pickup_time"
          />

          <!-- Address -->
          <FormInput
            id="address"
            label="Alamat Penjemputan Lengkap"
            type="textarea"
            v-model="form.address"
            placeholder="Tuliskan nomor rumah, RT/RW, nama jalan, dan patokan..."
            required
            :error="errors.address"
          />

          <!-- Notes -->
          <FormInput
            id="notes"
            label="Catatan untuk Kurir (Opsional)"
            type="textarea"
            v-model="form.notes"
            placeholder="Contoh: Pakaian kotor ditaruh di keranjang teras / tolong bawa tas laundry sendiri..."
            rows="3"
          />

          <!-- Submit -->
          <div class="pt-2">
            <BaseButton
              type="submit"
              variant="primary"
              class="w-full justify-center"
              size="lg"
              :loading="submitting"
            >
              Kirim Request Pickup
            </BaseButton>
          </div>
        </form>
      </div>

      <!-- Right Column: Local History (1/3 width) -->
      <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xs space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-50 pb-2">Histori Pengajuan</h3>

        <div v-if="history.length === 0" class="text-center py-8 text-xs text-slate-400">
          Belum ada riwayat pengajuan antar-jemput dari Anda.
        </div>

        <div v-else class="space-y-3 max-h-[400px] overflow-y-auto pr-1">
          <div
            v-for="h in history"
            :key="h.id"
            class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-xs space-y-2"
          >
            <div class="flex justify-between items-start">
              <span class="font-bold text-[10px] text-blue-600 font-mono">{{ h.code }}</span>
              <span class="inline-block px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-50 text-amber-600 border border-amber-100">
                {{ h.status }}
              </span>
            </div>

            <div class="space-y-1 text-slate-500">
              <p><span class="font-bold text-slate-700">Waktu:</span> {{ formatDate(h.pickup_time) }}</p>
              <p class="truncate"><span class="font-bold text-slate-700">Alamat:</span> {{ h.address }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import FormInput from '@/components/ui/FormInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const authStore = useAuthStore()
const toastStore = useToastStore()

// State
const submitting = ref(false)
const errors = ref({})
const history = ref([])

const form = ref({
  name: authStore.user?.name || '',
  pickup_time: '',
  address: '',
  notes: ''
})

// Utilities
const formatDate = (isoString) => {
  if (!isoString) return '-'
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

// Generate unique mockup request code
const generateRequestCode = () => {
  return 'REQ-' + Date.now().toString().slice(-6)
}

// Load request history from LocalStorage (Simulating database)
const loadHistory = () => {
  try {
    const rawData = localStorage.getItem('laundry_pickup_history')
    if (rawData) {
      const allHistory = JSON.parse(rawData)
      // Filter history for this current user only
      history.value = allHistory.filter(h => h.user_id === authStore.user?.id)
      // Sort newest first
      history.value.sort((a, b) => b.created_at - a.created_at)
    }
  } catch (e) {
    console.error('Failed to parse pickup history:', e)
  }
}

// Submit handler with mockup simulation
const handleSubmit = () => {
  errors.value = {}
  
  if (!form.value.pickup_time) {
    errors.value.pickup_time = ['Waktu penjemputan wajib dipilih.']
    return
  }

  // Validate pickup time must be in the future
  const selectedDate = new Date(form.value.pickup_time)
  if (selectedDate <= new Date()) {
    errors.value.pickup_time = ['Waktu penjemputan harus di masa mendatang.']
    toastStore.warning('Pilih waktu penjemputan yang sesuai.')
    return
  }

  if (!form.value.address) {
    errors.value.address = ['Alamat penjemputan wajib diisi.']
    return
  }

  submitting.value = true

  // Simulate API post call delay
  setTimeout(() => {
    try {
      const newRequest = {
        id: Date.now(),
        user_id: authStore.user?.id,
        code: generateRequestCode(),
        name: form.value.name,
        pickup_time: form.value.pickup_time,
        address: form.value.address,
        notes: form.value.notes,
        status: 'Menunggu Kurir',
        created_at: Date.now()
      }

      // Read current array from localStorage
      let allHistory = []
      const rawData = localStorage.getItem('laundry_pickup_history')
      if (rawData) {
        allHistory = JSON.parse(rawData)
      }

      // Push and save
      allHistory.push(newRequest)
      localStorage.setItem('laundry_pickup_history', JSON.stringify(allHistory))
      
      toastStore.success('Permintaan antar-jemput berhasil dikirim! Kurir kami akan segera menghubungi Anda.')
      
      // Reset form fields
      form.value.pickup_time = ''
      form.value.address = ''
      form.value.notes = ''
      
      // Reload history list
      loadHistory()
    } catch (e) {
      toastStore.error('Gagal memproses pengajuan. Silakan coba lagi.')
    } finally {
      submitting.value = false
    }
  }, 1200)
}

onMounted(() => {
  loadHistory()
})
</script>
