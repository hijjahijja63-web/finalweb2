<template>
  <div class="max-w-3xl mx-auto space-y-6">
    <!-- Header Page -->
    <div>
      <h2 class="text-2xl font-bold text-slate-900">Pengaturan Sistem</h2>
      <p class="text-sm text-slate-500">Konfigurasi data profil laundry dan template pesan notifikasi ke pelanggan.</p>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="bg-white border border-slate-100 rounded-3xl p-8 shadow-xs flex flex-col items-center justify-center gap-3">
      <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
      </svg>
      <span class="text-sm font-medium text-slate-500">Memuat pengaturan...</span>
    </div>

    <!-- Setting Card Form -->
    <div v-else class="bg-white border border-slate-100 rounded-3xl shadow-xs overflow-hidden">
      <!-- Section 1: Profil Laundry -->
      <div class="px-8 py-6 border-b border-slate-100">
        <h3 class="text-base font-bold text-slate-800 mb-1.5">Profil Laundry</h3>
        <p class="text-xs text-slate-400">Informasi dasar laundry Anda yang akan ditampilkan pada nota cetak.</p>
      </div>
      
      <form @submit.prevent="handleSubmit" class="px-8 py-6 space-y-5">
        <FormInput
          id="laundry_name"
          label="Nama Laundry / Toko"
          v-model="form.laundry_name"
          placeholder="Contoh: Antigravity Premium Laundry"
          required
          :error="formErrors.laundry_name"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <FormInput
            id="laundry_phone"
            label="Nomor Telepon Toko"
            v-model="form.laundry_phone"
            placeholder="Contoh: 081234567890"
            required
            :error="formErrors.laundry_phone"
          />
        </div>

        <FormInput
          id="laundry_address"
          label="Alamat Lengkap Toko"
          type="textarea"
          v-model="form.laundry_address"
          placeholder="Tuliskan alamat fisik laundry..."
          required
          :error="formErrors.laundry_address"
        />

        <!-- Section 2: Whatsapp Notification Template -->
        <div class="pt-4 border-t border-slate-100">
          <h3 class="text-base font-bold text-slate-800 mb-1.5">Template Notifikasi WhatsApp</h3>
          <p class="text-xs text-slate-400 mb-4">
            Format pesan otomatis yang dikirim ke pelanggan saat status pesanan diubah.
          </p>

          <FormInput
            id="notification_template"
            label="Isi Pesan Notifikasi"
            type="textarea"
            v-model="form.notification_template"
            placeholder="Halo {name}, orderan Anda {invoice} statusnya saat ini: {status}..."
            required
            rows="4"
            :error="formErrors.notification_template"
          />

          <!-- Template Tags Helper -->
          <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
            <span class="text-xs font-bold text-slate-700 block mb-2">Tag yang Tersedia (Case-Sensitive):</span>
            <div class="flex flex-wrap gap-2">
              <span class="inline-block px-2.5 py-1 text-[10px] font-bold bg-white text-slate-600 rounded-lg border border-slate-200">
                {name} <span class="text-[9px] font-normal text-slate-400">(Nama pelanggan)</span>
              </span>
              <span class="inline-block px-2.5 py-1 text-[10px] font-bold bg-white text-slate-600 rounded-lg border border-slate-200">
                {invoice} <span class="text-[9px] font-normal text-slate-400">(Kode Invoice)</span>
              </span>
              <span class="inline-block px-2.5 py-1 text-[10px] font-bold bg-white text-slate-600 rounded-lg border border-slate-200">
                {status} <span class="text-[9px] font-normal text-slate-400">(Status pesanan)</span>
              </span>
            </div>
          </div>
        </div>

        <!-- Form Action -->
        <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
          <BaseButton
            type="button"
            variant="secondary"
            :disabled="submitting"
            @click="resetForm"
          >
            Batal
          </BaseButton>
          <BaseButton
            type="submit"
            variant="primary"
            :loading="submitting"
          >
            Simpan Perubahan
          </BaseButton>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import settingService from '@/services/settingService'
import { useToastStore } from '@/stores/toast'
import FormInput from '@/components/ui/FormInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const toastStore = useToastStore()

// State
const loading = ref(false)
const submitting = ref(false)
const formErrors = ref({})

const form = ref({
  laundry_name: '',
  laundry_address: '',
  laundry_phone: '',
  notification_template: ''
})

// Keep a backup for cancel/reset action
const initialFormState = ref({})

// Fetch current setting
const fetchSettings = async () => {
  loading.value = true
  try {
    const response = await settingService.get()
    if (response.data.success) {
      const data = response.data.data
      form.value = {
        laundry_name: data.laundry_name || '',
        laundry_address: data.laundry_address || '',
        laundry_phone: data.laundry_phone || '',
        notification_template: data.notification_template || ''
      }
      initialFormState.value = { ...form.value }
    }
  } catch (error) {
    console.error('Failed to load settings:', error)
    toastStore.error('Gagal memuat pengaturan laundry.')
  } finally {
    loading.value = false
  }
}

// Save setting updates
const handleSubmit = async () => {
  formErrors.value = {}
  submitting.value = true
  try {
    const response = await settingService.update(form.value)
    if (response.data.success) {
      toastStore.success('Pengaturan laundry berhasil diperbarui!')
      initialFormState.value = { ...form.value }
    }
  } catch (error) {
    if (error.errors) {
      formErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal memperbarui pengaturan.')
    }
  } finally {
    submitting.value = false
  }
}

const resetForm = () => {
  form.value = { ...initialFormState.value }
  formErrors.value = {}
  toastStore.info('Form dikembalikan ke kondisi awal.')
}

onMounted(() => {
  fetchSettings()
})
</script>
