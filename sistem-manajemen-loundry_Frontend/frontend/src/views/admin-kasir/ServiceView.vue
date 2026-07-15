<template>
  <div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Jenis Layanan</h2>
        <p class="text-sm text-slate-500">Kelola daftar layanan laundry, harga, dan estimasi waktu pengerjaan.</p>
      </div>
      <BaseButton
        variant="primary"
        size="md"
        @click="openCreateModal"
        class="sm:self-center"
      >
        <template #icon>
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
          </svg>
        </template>
        Tambah Layanan
      </BaseButton>
    </div>

    <!-- Data Table -->
    <DataTable
      :headers="headers"
      :items="services"
      :loading="loading"
      :meta="meta"
      search-placeholder="Cari nama layanan..."
      @search="handleSearch"
      @page-change="handlePageChange"
    >
      <!-- Formatting Price Cell -->
      <template #cell(price)="{ item }">
        <span class="font-semibold text-slate-700">
          Rp {{ formatNumber(item.price) }}
        </span>
      </template>

      <!-- Formatting Duration Cell -->
      <template #cell(duration_hours)="{ item }">
        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700">
          <svg class="w-3.5 h-3.5 mr-1 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          {{ item.duration_hours }} Jam
        </span>
      </template>

      <!-- Actions Cell -->
      <template #cell(actions)="{ item }">
        <div class="flex items-center gap-2">
          <button
            @click="openEditModal(item)"
            class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors cursor-pointer"
            title="Edit Layanan"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
          </button>
          <button
            @click="handleDelete(item.id)"
            class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
            title="Hapus Layanan"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </button>
        </div>
      </template>
    </DataTable>

    <!-- Modal Form (Tambah / Edit) -->
    <BaseModal
      :show="showModal"
      :title="modalTitle"
      @close="closeModal"
    >
      <form @submit.prevent="handleSubmit" class="space-y-4">
        <FormInput
          id="name"
          label="Nama Layanan"
          v-model="form.name"
          placeholder="Contoh: Cuci Komplit Express"
          required
          :error="formErrors.name"
        />

        <div class="grid grid-cols-2 gap-4">
          <FormInput
            id="unit"
            label="Satuan"
            type="select"
            v-model="form.unit"
            required
            :error="formErrors.unit"
          >
            <option value="kg">Kilogram (kg)</option>
            <option value="item">Per Item (item)</option>
            <option value="pcs">Pcs (pcs)</option>
            <option value="meter">Meter (m)</option>
          </FormInput>

          <FormInput
            id="duration_hours"
            label="Estimasi Durasi (Jam)"
            type="number"
            v-model.number="form.duration_hours"
            placeholder="24"
            required
            min="1"
            :error="formErrors.duration_hours"
          />
        </div>

        <FormInput
          id="price"
          label="Harga (Rp)"
          type="number"
          v-model.number="form.price"
          placeholder="8000"
          required
          min="0"
          :error="formErrors.price"
        />
      </form>

      <template #footer>
        <BaseButton variant="secondary" @click="closeModal" :disabled="submitting">
          Batal
        </BaseButton>
        <BaseButton variant="primary" @click="handleSubmit" :loading="submitting">
          Simpan Layanan
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import serviceService from '@/services/serviceService'
import { useToastStore } from '@/stores/toast'
import DataTable from '@/components/ui/DataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import FormInput from '@/components/ui/FormInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const toastStore = useToastStore()

// State
const services = ref([])
const loading = ref(false)
const meta = ref(null)
const searchKey = ref('')
const currentPage = ref(1)

const showModal = ref(false)
const modalTitle = ref('')
const submitting = ref(false)
const formErrors = ref({})

const form = ref({
  id: null,
  name: '',
  unit: 'kg',
  price: '',
  duration_hours: ''
})

const headers = [
  { text: 'Nama Layanan', value: 'name', sortable: true },
  { text: 'Satuan', value: 'unit', class: 'text-center' },
  { text: 'Harga per Satuan', value: 'price', sortable: true },
  { text: 'Estimasi Durasi', value: 'duration_hours', sortable: true },
  { text: 'Aksi', value: 'actions', class: 'w-24 text-center' }
]

// Utilities
const formatNumber = (num) => {
  return new Intl.NumberFormat('id-ID').format(num)
}

// Fetch Services
const fetchServices = async () => {
  loading.value = true
  try {
    const response = await serviceService.getAll({
      search: searchKey.value,
      page: currentPage.value,
      per_page: 10
    })
    if (response.data.success) {
      services.value = response.data.data
      meta.value = response.data.meta
    }
  } catch (error) {
    console.error('Failed to load services:', error)
    toastStore.error('Gagal memuat daftar layanan.')
  } finally {
    loading.value = false
  }
}

// Search & Pagination Handlers
const handleSearch = (query) => {
  searchKey.value = query
  currentPage.value = 1
  fetchServices()
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchServices()
}

// Modal Handlers
const openCreateModal = () => {
  modalTitle.value = 'Tambah Layanan Baru'
  form.value = {
    id: null,
    name: '',
    unit: 'kg',
    price: '',
    duration_hours: ''
  }
  formErrors.value = {}
  showModal.value = true
}

const openEditModal = (item) => {
  modalTitle.value = 'Edit Layanan'
  form.value = {
    id: item.id,
    name: item.name,
    unit: item.unit,
    price: item.price,
    duration_hours: item.duration_hours
  }
  formErrors.value = {}
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

// Form Submission
const handleSubmit = async () => {
  formErrors.value = {}
  submitting.value = true

  const payload = {
    name: form.value.name,
    unit: form.value.unit,
    price: Number(form.value.price),
    duration_hours: Number(form.value.duration_hours)
  }

  try {
    let response
    if (form.value.id) {
      response = await serviceService.update(form.value.id, payload)
    } else {
      response = await serviceService.create(payload)
    }

    if (response.data.success) {
      toastStore.success(response.data.message || 'Layanan berhasil disimpan.')
      showModal.value = false
      fetchServices()
    }
  } catch (error) {
    if (error.errors) {
      formErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal menyimpan layanan.')
    }
  } finally {
    submitting.value = false
  }
}

// Delete Handler
const handleDelete = async (id) => {
  if (confirm('Apakah Anda yakin ingin menghapus layanan ini?')) {
    try {
      const response = await serviceService.delete(id)
      if (response.data.success) {
        toastStore.success('Layanan berhasil dihapus.')
        fetchServices()
      }
    } catch (error) {
      toastStore.error(error.message || 'Gagal menghapus layanan.')
    }
  }
}

onMounted(() => {
  fetchServices()
})
</script>
