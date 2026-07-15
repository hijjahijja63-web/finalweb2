<template>
  <div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-slate-900">Manajemen User & Staff</h2>
        <p class="text-sm text-slate-500">Kelola kredensial dan hak akses untuk admin, kasir, dan pelanggan.</p>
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
        Tambah User
      </BaseButton>
    </div>

    <!-- Data Table -->
    <DataTable
      :headers="headers"
      :items="usersList"
      :loading="loading"
      :meta="meta"
      search-placeholder="Cari nama atau email..."
      @search="handleSearch"
      @page-change="handlePageChange"
    >
      <!-- Filters slot (Role filter) -->
      <template #filters>
        <div class="flex items-center gap-2">
          <label for="role-filter" class="text-xs font-semibold text-slate-500 whitespace-nowrap">Filter Role:</label>
          <select
            id="role-filter"
            :value="selectedRole"
            @change="handleRoleFilter($event.target.value)"
            class="px-3 py-2 bg-white border border-slate-200 rounded-xl text-slate-700 text-xs focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all cursor-pointer"
          >
            <option value="">Semua Role</option>
            <option value="admin">Admin</option>
            <option value="kasir">Kasir</option>
            <option value="pelanggan">Pelanggan</option>
          </select>
        </div>
      </template>

      <!-- Formatting Role Cell -->
      <template #cell(role)="{ item }">
        <span
          class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider"
          :class="getRoleClasses(item.role)"
        >
          {{ item.role }}
        </span>
      </template>

      <!-- Formatting Date Cell -->
      <template #cell(created_at)="{ item }">
        <span class="text-xs text-slate-500">
          {{ formatDate(item.created_at) }}
        </span>
      </template>

      <!-- Actions Cell -->
      <template #cell(actions)="{ item }">
        <div class="flex items-center justify-end gap-2">
          <!-- Edit button -->
          <button
            @click="openEditModal(item)"
            class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors cursor-pointer"
            title="Edit User"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
            </svg>
          </button>
          
          <!-- Delete button (Disabled if editing own self) -->
          <button
            @click="handleDelete(item)"
            class="p-1.5 rounded-lg transition-colors"
            :class="isSelf(item)
              ? 'text-slate-300 bg-slate-100 cursor-not-allowed'
              : 'text-rose-600 hover:bg-rose-50 cursor-pointer'"
            :disabled="isSelf(item)"
            :title="isSelf(item) ? 'Anda tidak dapat menghapus akun Anda sendiri' : 'Hapus User'"
          >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </button>
        </div>
      </template>
    </DataTable>

    <!-- Modal Form (Tambah / Edit User) -->
    <BaseModal
      :show="showModal"
      :title="modalTitle"
      @close="closeModal"
    >
      <form @submit.prevent="handleSubmit" class="space-y-4">
        <FormInput
          id="name"
          label="Nama Lengkap"
          v-model="form.name"
          placeholder="Nama Lengkap User"
          required
          :error="formErrors.name"
        />

        <FormInput
          id="email"
          label="Email"
          type="email"
          v-model="form.email"
          placeholder="user@laundry.com"
          required
          :error="formErrors.email"
        />

        <FormInput
          id="role"
          label="Peran (Role)"
          type="select"
          v-model="form.role"
          required
          :error="formErrors.role"
        >
          <option value="admin">Admin (Pemilik)</option>
          <option value="kasir">Kasir (Staf Operasional)</option>
          <option value="pelanggan">Pelanggan</option>
        </FormInput>

        <FormInput
          id="password"
          :label="form.id ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password'"
          type="password"
          v-model="form.password"
          placeholder="Min. 6 Karakter"
          :required="!form.id"
          :error="formErrors.password"
        />
      </form>

      <template #footer>
        <BaseButton variant="secondary" @click="closeModal" :disabled="submitting">
          Batal
        </BaseButton>
        <BaseButton variant="primary" @click="handleSubmit" :loading="submitting">
          Simpan User
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import userService from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import DataTable from '@/components/ui/DataTable.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import FormInput from '@/components/ui/FormInput.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const authStore = useAuthStore()
const toastStore = useToastStore()

// State
const usersList = ref([])
const loading = ref(false)
const meta = ref(null)
const searchKey = ref('')
const selectedRole = ref('')
const currentPage = ref(1)

const showModal = ref(false)
const modalTitle = ref('')
const submitting = ref(false)
const formErrors = ref({})

const form = ref({
  id: null,
  name: '',
  email: '',
  password: '',
  role: 'kasir'
})

// Table headers
const headers = [
  { text: 'Nama Lengkap', value: 'name', sortable: true },
  { text: 'Email', value: 'email', sortable: true },
  { text: 'Role', value: 'role', sortable: true },
  { text: 'Tanggal Bergabung', value: 'created_at', sortable: true },
  { text: 'Aksi', value: 'actions', class: 'text-right' }
]

// Utilities
const getRoleClasses = (role) => {
  switch (role) {
    case 'admin':
      return 'bg-blue-50 text-blue-600 border border-blue-100'
    case 'kasir':
      return 'bg-amber-50 text-amber-600 border border-amber-100'
    case 'pelanggan':
    default:
      return 'bg-slate-100 text-slate-600 border border-slate-200'
  }
}

const formatDate = (isoString) => {
  if (!isoString) return '-'
  return new Date(isoString).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
}

const isSelf = (user) => {
  return authStore.user?.id === user.id
}

// Fetch Users List
const fetchUsers = async () => {
  loading.value = true
  try {
    const response = await userService.getAll({
      search: searchKey.value,
      role: selectedRole.value,
      page: currentPage.value,
      per_page: 10
    })
    if (response.data.success) {
      usersList.value = response.data.data
      meta.value = response.data.meta
    }
  } catch (error) {
    console.error('Failed to load users:', error)
    toastStore.error('Gagal memuat daftar user.')
  } finally {
    loading.value = false
  }
}

// Filter, Search, Pagination Handlers
const handleSearch = (query) => {
  searchKey.value = query
  currentPage.value = 1
  fetchUsers()
}

const handlePageChange = (page) => {
  currentPage.value = page
  fetchUsers()
}

const handleRoleFilter = (role) => {
  selectedRole.value = role
  currentPage.value = 1
  fetchUsers()
}

// Modal Handlers
const openCreateModal = () => {
  modalTitle.value = 'Tambah User Baru'
  form.value = {
    id: null,
    name: '',
    email: '',
    password: '',
    role: 'kasir'
  }
  formErrors.value = {}
  showModal.value = true
}

const openEditModal = (item) => {
  modalTitle.value = 'Edit Detail User'
  form.value = {
    id: item.id,
    name: item.name,
    email: item.email,
    password: '',
    role: item.role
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
    email: form.value.email,
    role: form.value.role
  }

  // Password only sent if provided (it is optional in edit)
  if (form.value.password) {
    payload.password = form.value.password
  }

  try {
    let response
    if (form.value.id) {
      response = await userService.update(form.value.id, payload)
    } else {
      // Create requires password
      if (!form.value.password) {
        formErrors.value.password = ['Password wajib diisi untuk user baru.']
        submitting.value = false
        return
      }
      response = await userService.create(payload)
    }

    if (response.data.success) {
      toastStore.success(response.data.message || 'User berhasil disimpan.')
      showModal.value = false
      fetchUsers()
      // If updating current logged in user's profile, update the pinia store too
      if (form.value.id === authStore.user?.id) {
        authStore.fetchUser()
      }
    }
  } catch (error) {
    if (error.errors) {
      formErrors.value = error.errors
    } else {
      toastStore.error(error.message || 'Gagal menyimpan data user.')
    }
  } finally {
    submitting.value = false
  }
}

// Delete Handler
const handleDelete = async (user) => {
  if (isSelf(user)) {
    toastStore.warning('Anda tidak dapat menghapus akun Anda sendiri.')
    return
  }

  if (confirm(`Apakah Anda yakin ingin menghapus user "${user.name}"?`)) {
    try {
      const response = await userService.delete(user.id)
      if (response.data.success) {
        toastStore.success('User berhasil dihapus.')
        fetchUsers()
      }
    } catch (error) {
      toastStore.error(error.message || 'Gagal menghapus user.')
    }
  }
}

onMounted(() => {
  fetchUsers()
})
</script>
