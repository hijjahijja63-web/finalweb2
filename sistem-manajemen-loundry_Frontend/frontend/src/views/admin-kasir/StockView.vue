<template>
  <div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Stok Bahan Laundry</h2>
        <p class="text-sm text-slate-500">Pantau ketersediaan bahan, rekam penyesuaian stok, dan lihat histori pergerakan.</p>
      </div>
      <BaseButton
        v-if="authStore.isAdmin"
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
        Tambah Bahan
      </BaseButton>
    </div>

    <!-- Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Total Items Card -->
      <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-4">
        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
        </div>
        <div>
          <span class="text-xs text-slate-400 font-semibold block">Total Jenis Bahan</span>
          <span class="text-2xl font-bold text-slate-800">{{ meta?.total || 0 }} Item</span>
        </div>
      </div>

      <!-- Low Stock Alerts Card -->
      <div
        class="bg-white p-6 rounded-2xl border border-slate-100 shadow-xs flex items-center gap-4 cursor-pointer hover:bg-slate-50 transition-colors"
        @click="filterLowStock"
      >
        <div
          class="p-3 rounded-xl"
          :class="lowStockCount > 0 ? 'bg-amber-50 text-amber-600' : 'bg-slate-50 text-slate-400'"
        >
          <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
        </div>
        <div>
          <span class="text-xs text-slate-400 font-semibold block">Bahan Stok Menipis</span>
          <span
            class="text-2xl font-bold"
            :class="lowStockCount > 0 ? 'text-amber-600' : 'text-slate-800'"
          >
            {{ lowStockCount }} Item
          </span>
        </div>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :headers="headers"
      :items="stockItems"
      :loading="loading"
      :meta="meta"
      search-placeholder="Cari nama bahan..."
      @search="handleSearch"
      @page-change="handlePageChange"
    >
      <!-- Filters slot -->
      <template #filters>
        <button
          @click="toggleLowStockFilter"
          class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border transition-all cursor-pointer"
          :class="showOnlyLow
            ? 'bg-amber-50 border-amber-200 text-amber-700 font-bold'
            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
        >
          <span class="w-2 h-2 rounded-full bg-amber-500"></span>
          Hanya Stok Tipis
        </button>
      </template>

      <!-- Formatting Stock Cell -->
      <template #cell(stock)="{ item }">
        <span class="font-bold text-slate-800">
          {{ item.stock }} {{ item.unit }}
        </span>
      </template>

      <!-- Formatting Min Stock Cell -->
      <template #cell(min_stock)="{ item }">
        <span class="text-slate-500 text-xs">
          {{ item.min_stock }} {{ item.unit }}
        </span>
      </template>

      <!-- Status Indicator Cell -->
      <template #cell(status)="{ item }">
        <span
          v-if="item.is_low"
          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-600 border border-rose-100"
        >
          Stok Menipis
        </span>
        <span
          v-else
          class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 border border-emerald-100"
        >
          Aman
        </span>
      </template>

      <!-- Actions Cell -->
      <template #cell(actions)="{ item }">
        <div class="flex items-center justify-end gap-1.5">
          <!-- Adjust Stock button (Admin Only) -->
          <button
            v-if="authStore.isAdmin"
            @click="openAdjustModal(item)"
            class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-lg text-xs font-bold transition-all cursor-pointer"
            title="Sesuaikan Stok (In/Out)"
          >
            Adjust
          </button>
          
          <!-- History button (All roles) -->
          <button
            @click="openMovementsModal(item)"
            class="p-1.5 text-slate-500 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
            title="Riwayat Pergerakan"
          >
            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
          </button>

          <!-- Edit & Delete (Admin Only) -->
          <button
            v-if="authStore.isAdmin"
            @click="openEditModal(item)"
            class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors cursor-pointer"
            title="Edit Metadata"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
          </button>
          
          <button
            v-if="authStore.isAdmin"
            @click="handleDelete(item.id)"
            class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer"
            title="Hapus Bahan"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </button>
        </div>
      </template>
    </DataTable>

    <!-- Modal Form (Tambah / Edit Bahan) -->
    <BaseModal
      :show="showFormModal"
      :title="modalTitle"
      @close="closeFormModal"
    >
      <form @submit.prevent="handleSubmit" class="space-y-4">
        <FormInput
          id="name"
          label="Nama Bahan"
          v-model="form.name"
          placeholder="Contoh: Detergen Liquid Sakura"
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
            <option value="liter">Liter</option>
            <option value="kg">Kilogram (kg)</option>
            <option value="pcs">Pcs / Lembar</option>
            <option value="pack">Pack / Kantong</option>
          </FormInput>

          <FormInput
            id="min_stock"
            label="Batas Minimal"
            type="number"
            v-model.number="form.min_stock"
            placeholder="10"
            required
            min="0"
            :error="formErrors.min_stock"
          />
        </div>

        <!-- Stock Input only visible during creation -->
        <FormInput
          v-if="!form.id"
          id="stock"
          label="Stok Awal"
          type="number"
          v-model.number="form.stock"
          placeholder="50"
          required
          min="0"
          :error="formErrors.stock"
        />
      </form>

      <template #footer>
        <BaseButton variant="secondary" @click="closeFormModal" :disabled="submitting">
          Batal
        </BaseButton>
        <BaseButton variant="primary" @click="handleSubmit" :loading="submitting">
          Simpan
        </BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Adjust Stok (In/Out) -->
    <BaseModal
      :show="showAdjustModal"
      title="Penyesuaian Stok Bahan"
      @close="closeAdjustModal"
    >
      <div class="mb-4 p-3 bg-slate-50 rounded-xl flex items-center justify-between">
        <div>
          <span class="text-xs text-slate-400 block font-semibold">Bahan Terpilih</span>
          <span class="text-sm font-bold text-slate-800">{{ activeItem?.name }}</span>
        </div>
        <div>
          <span class="text-xs text-slate-400 block text-right font-semibold">Stok Saat Ini</span>
          <span class="text-sm font-bold text-slate-800 text-right block">
            {{ activeItem?.stock }} {{ activeItem?.unit }}
          </span>
        </div>
      </div>

      <form @submit.prevent="handleAdjustSubmit" class="space-y-4">
        <FormInput
          id="adjust_type"
          label="Tipe Penyesuaian"
          type="select"
          v-model="adjustForm.type"
          required
          :error="adjustErrors.type"
        >
          <option value="in">Stok Masuk (Penambahan)</option>
          <option value="out">Stok Keluar (Penggunaan/Penyusutan)</option>
        </FormInput>

        <FormInput
          id="adjust_quantity"
          label="Jumlah (Quantity)"
          type="number"
          step="0.1"
          v-model.number="adjustForm.quantity"
          placeholder="Jumlah bahan"
          required
          min="0.1"
          :error="adjustErrors.quantity"
        />

        <FormInput
          id="adjust_description"
          label="Keterangan"
          type="textarea"
          v-model="adjustForm.description"
          placeholder="Contoh: Belanja bulanan / Terpakai untuk order INV-001"
          required
          :error="adjustErrors.description"
        />
      </form>

      <template #footer>
        <BaseButton variant="secondary" @click="closeAdjustModal" :disabled="submitting">
          Batal
        </BaseButton>
        <BaseButton variant="primary" @click="handleAdjustSubmit" :loading="submitting">
          Simpan Penyesuaian
        </BaseButton>
      </template>
    </BaseModal>

    <!-- Modal Movements (Riwayat Pergerakan Stok) -->
    <BaseModal
      :show="showMovementsModal"
      :title="`Riwayat Pergerakan: ${activeItem?.name || ''}`"
      size="xl"
      @close="closeMovementsModal"
    >
      <div v-if="movementsLoading" class="py-12 flex flex-col items-center justify-center gap-3">
        <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
        </svg>
        <span class="text-sm font-medium text-slate-500">Memuat riwayat...</span>
      </div>

      <div v-else class="space-y-4">
        <!-- Movements Table -->
        <div class="overflow-hidden border border-slate-100 rounded-xl">
          <table class="min-w-full divide-y divide-slate-100 text-left">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Tanggal</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-center">Tipe</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Jumlah</th>
                <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase tracking-wider">Keterangan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white text-sm text-slate-600">
              <tr v-if="movements.length === 0">
                <td colspan="4" class="px-4 py-8 text-center text-slate-400 text-xs">
                  Belum ada pergerakan stok untuk bahan ini.
                </td>
              </tr>
              <tr v-for="m in movements" :key="m.id" class="hover:bg-slate-50/50">
                <td class="px-4 py-3 whitespace-nowrap text-xs">
                  {{ formatDate(m.created_at) }}
                </td>
                <td class="px-4 py-3 text-center">
                  <span
                    class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                    :class="m.type === 'in' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'"
                  >
                    {{ m.type === 'in' ? 'Masuk' : 'Keluar' }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right font-semibold text-xs whitespace-nowrap" :class="m.type === 'in' ? 'text-emerald-600' : 'text-rose-600'">
                  {{ m.type === 'in' ? '+' : '-' }}{{ m.quantity }}
                </td>
                <td class="px-4 py-3 text-xs">
                  {{ m.description }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination for movements inside modal -->
        <div v-if="movementsMeta && movementsMeta.last_page > 1" class="flex justify-end gap-2 items-center text-xs">
          <button
            @click="loadMovements(movementsMeta.current_page - 1)"
            :disabled="movementsMeta.current_page === 1"
            class="px-2.5 py-1.5 border rounded-lg hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed bg-white"
          >
            Prev
          </button>
          <span>Page {{ movementsMeta.current_page }} of {{ movementsMeta.last_page }}</span>
          <button
            @click="loadMovements(movementsMeta.current_page + 1)"
            :disabled="movementsMeta.current_page === movementsMeta.last_page"
            class="px-2.5 py-1.5 border rounded-lg hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed bg-white"
          >
            Next
          </button>
        </div>
      </div>

      <template #footer>
        <BaseButton variant="secondary" @click="closeMovementsModal">
          Tutup
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import stockService from '@/services/stockService'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import DataTable from '@/components/ui/DataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import FormInput from '@/components/ui/FormInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const authStore = useAuthStore()
const toastStore = useToastStore()

// State
const stockItems = ref([])
const loading = ref(false)
const meta = ref(null)
const searchKey = ref('')
const currentPage = ref(1)
const lowStockCount = ref(0)
const showOnlyLow = ref(false)

// Forms state
const showFormModal = ref(false)
const modalTitle = ref('')
const formErrors = ref({})
const form = ref({
  id: null,
  name: '',
  unit: 'liter',
  min_stock: '',
  stock: ''
})

// Adjust Stock Form state
const showAdjustModal = ref(false)
const activeItem = ref(null)
const adjustErrors = ref({})
const adjustForm = ref({
  quantity: '',
  type: 'in',
  description: ''
})

// History Movements state
const showMovementsModal = ref(false)
const movements = ref([])
const movementsLoading = ref(false)
const movementsMeta = ref(null)
const movementsPage = ref(1)

const submitting = ref(false)

// Table Headers
const headers = [
  { text: 'Nama Bahan', value: 'name', sortable: true },
  { text: 'Stok Saat Ini', value: 'stock', sortable: true },
  { text: 'Batas Minimal', value: 'min_stock' },
  { text: 'Status', value: 'status', class: 'text-center' },
  { text: 'Aksi', value: 'actions', class: 'text-right' }
]

// Utilities
const formatDate = (isoString) => {
  return new Date(isoString).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short'
  })
}

// Fetch Inventory Items
const fetchStock = async () => {
  loading.value = true
  try {
    let response
    if (showOnlyLow.value) {
      // Endpoint for only low stocks
      response = await stockService.getLowStock()
      if (response.data.success) {
        stockItems.value = response.data.data
        // mock metadata since /stock/low is non-paginated in standard api representation
        meta.value = {
          current_page: 1,
          last_page: 1,
          per_page: response.data.data.length,
          total: response.data.data.length
        }
      }
    } else {
      // Standard fetch
      response = await stockService.getAll({
        search: searchKey.value,
        page: currentPage.value,
        per_page: 10
      })
      if (response.data.success) {
        stockItems.value = response.data.data
        meta.value = response.data.meta
      }
    }
  } catch (error) {
    console.error('Failed to load stock:', error)
    toastStore.error('Gagal memuat inventaris bahan.')
  } finally {
    loading.value = false
  }
}

// Fetch Counter for Low Stock
const fetchLowStockCount = async () => {
  try {
    const response = await stockService.getLowStock()
    if (response.data.success) {
      lowStockCount.value = response.data.data.length
    }
  } catch (e) {
    console.error('Failed to load low stock count:', e)
  }
}

// Search & Pagination handlers
const handleSearch = (query) => {
  searchKey.value = query
  currentPage.value = 1
  fetchStock()
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchStock()
}

// Low Stock filter togglers
const toggleLowStockFilter = () => {
  showOnlyLow.value = !showOnlyLow.value
  currentPage.value = 1
  fetchStock()
}

const filterLowStock = () => {
  showOnlyLow.value = true
  currentPage.value = 1
  fetchStock()
}

// Modal Handlers (Create/Edit)
const openCreateModal = () => {
  modalTitle.value = 'Tambah Bahan Inventaris Baru'
  form.value = {
    id: null,
    name: '',
    unit: 'liter',
    min_stock: '',
    stock: ''
  }
  formErrors.value = {}
  showFormModal.value = true
}

const openEditModal = (item) => {
  modalTitle.value = 'Edit Detail Bahan'
  form.value = {
    id: item.id,
    name: item.name,
    unit: item.unit,
    min_stock: item.min_stock,
    stock: item.stock
  }
  formErrors.value = {}
  showFormModal.value = true
}

const closeFormModal = () => {
  showFormModal.value = false
}

const handleSubmit = async () => {
  formErrors.value = {}
  submitting.value = true

  const payload = {
    name: form.value.name,
    unit: form.value.unit,
    min_stock: Number(form.value.min_stock)
  }

  // Include initial stock only during creation
  if (!form.value.id) {
    payload.stock = Number(form.value.stock)
  }

  try {
    let response
    if (form.value.id) {
      response = await stockService.update(form.value.id, payload)
    } else {
      response = await stockService.create(payload)
    }

    if (response.data.success) {
      toastStore.success(response.data.message || 'Data bahan berhasil disimpan.')
      showFormModal.value = false
      fetchStock()
      fetchLowStockCount()
    }
  } catch (error) {
    if (error.errors) {
      formErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal menyimpan data bahan.')
    }
  } finally {
    submitting.value = false
  }
}

// Delete Handler
const handleDelete = async (id) => {
  if (confirm('Apakah Anda yakin ingin menghapus bahan ini dari inventaris?')) {
    try {
      const response = await stockService.delete(id)
      if (response.data.success) {
        toastStore.success('Bahan berhasil dihapus.')
        fetchStock()
        fetchLowStockCount()
      }
    } catch (error) {
      toastStore.error(error.message || 'Gagal menghapus bahan.')
    }
  }
}

// Adjust Stock Modal Handlers
const openAdjustModal = (item) => {
  activeItem.value = item
  adjustForm.value = {
    quantity: '',
    type: 'in',
    description: ''
  }
  adjustErrors.value = {}
  showAdjustModal.value = true
}

const closeAdjustModal = () => {
  showAdjustModal.value = false
}

const handleAdjustSubmit = async () => {
  adjustErrors.value = {}
  submitting.value = true

  const payload = {
    quantity: Number(adjustForm.value.quantity),
    type: adjustForm.value.type,
    description: adjustForm.value.description
  }

  try {
    const response = await stockService.adjust(activeItem.value.id, payload)
    if (response.data.success) {
      toastStore.success('Penyesuaian stok berhasil disimpan.')
      showAdjustModal.value = false
      fetchStock()
      fetchLowStockCount()
    }
  } catch (error) {
    if (error.errors) {
      adjustErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal menyimpan penyesuaian stok.')
    }
  } finally {
    submitting.value = false
  }
}

// Movements Modal Handlers
const openMovementsModal = (item) => {
  activeItem.value = item
  movementsPage.value = 1
  movements.value = []
  movementsMeta.value = null
  showMovementsModal.value = true
  loadMovements(1)
}

const closeMovementsModal = () => {
  showMovementsModal.value = false
}

const loadMovements = async (page) => {
  movementsLoading.value = true
  movementsPage.value = page
  try {
    const response = await stockService.getMovements(activeItem.value.id, {
      page: movementsPage.value,
      per_page: 5
    })
    if (response.data.success) {
      movements.value = response.data.data
      movementsMeta.value = response.data.meta
    }
  } catch (error) {
    console.error('Failed to load movements:', error)
    toastStore.error('Gagal memuat histori pergerakan stok.')
  } finally {
    movementsLoading.value = false
  }
}

onMounted(() => {
  fetchStock()
  fetchLowStockCount()
})
</script>
