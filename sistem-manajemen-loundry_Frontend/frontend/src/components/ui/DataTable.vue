<template>
  <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden shadow-xs">
    <!-- Filter Toolbar -->
    <div class="px-6 py-4 flex flex-col sm:flex-row items-center gap-4 border-b border-slate-100 bg-slate-50/20">
      <!-- Search Input -->
      <div class="relative w-full sm:max-w-xs">
        <input
          type="text"
          :value="search"
          @input="onSearchInput($event.target.value)"
          :placeholder="searchPlaceholder"
          class="block w-full pl-10 pr-4 py-2.5 bg-white border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-200 text-sm"
        />
        <div class="absolute inset-y-0 left-0 pl-3 flex.items-center flex items-center pointer-events-none text-slate-400">
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
      </div>
      
      <!-- Extra filters slot -->
      <div class="w-full flex justify-start sm:justify-end gap-3 items-center">
        <slot name="filters" />
      </div>
    </div>

    <!-- Responsive Table -->
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-100 text-left">
        <thead class="bg-slate-50/50">
          <tr>
            <th
              v-for="header in headers"
              :key="header.value"
              scope="col"
              class="px-6 py-4 text-xs font-bold text-slate-500 uppercase tracking-wider select-none"
              :class="header.class || ''"
            >
              <div
                class="flex items-center gap-1.5"
                :class="{ 'cursor-pointer hover:text-slate-800': header.sortable }"
                @click="header.sortable && handleSort(header.value)"
              >
                {{ header.text }}
                <span v-if="header.sortable && sortKey === header.value" class="text-slate-400">
                  <svg v-if="sortOrder === 'asc'" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7l4-4m0 0l4 4m-4-4v18" />
                  </svg>
                  <svg v-else class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 17l-4 4m0 0l-4-4m4 4V3" />
                  </svg>
                </span>
              </div>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 bg-white">
          <!-- Loading State -->
          <tr v-if="loading">
            <td :colspan="headers.length" class="px-6 py-12 text-center text-slate-500">
              <div class="flex flex-col items-center gap-3">
                <svg class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
                <span class="text-sm font-medium text-slate-500">Memuat data...</span>
              </div>
            </td>
          </tr>

          <!-- Empty State -->
          <tr v-else-if="items.length === 0">
            <td :colspan="headers.length" class="px-6 py-16 text-center">
              <div class="flex flex-col items-center gap-3 max-w-sm mx-auto">
                <div class="p-3 bg-slate-50 text-slate-400 rounded-full">
                  <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0V9a2 2 0 00-2-2H6a2 2 0 00-2 2v4h16z" />
                  </svg>
                </div>
                <h4 class="text-base font-bold text-slate-800">Tidak ada data ditemukan</h4>
                <p class="text-xs text-slate-400">Silakan periksa kata kunci pencarian Anda atau coba bersihkan filter.</p>
              </div>
            </td>
          </tr>

          <!-- Rows -->
          <tr
            v-else
            v-for="(item, index) in items"
            :key="item.id || index"
            class="hover:bg-slate-50/50 transition-colors"
          >
            <td
              v-for="header in headers"
              :key="header.value"
              class="px-6 py-4 text-sm text-slate-600"
              :class="header.class || ''"
            >
              <slot :name="`cell(${header.value})`" :item="item" :index="index">
                {{ item[header.value] }}
              </slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination Footer -->
    <div
      v-if="meta && meta.last_page > 1"
      class="px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 bg-slate-50/20"
    >
      <div class="text-xs text-slate-400 font-medium">
        Menampilkan data ke-{{ (meta.current_page - 1) * meta.per_page + 1 }} - {{ Math.min(meta.current_page * meta.per_page, meta.total) }} dari {{ meta.total }} item
      </div>
      <div class="flex items-center gap-2">
        <!-- Previous button -->
        <button
          @click="changePage(meta.current_page - 1)"
          :disabled="meta.current_page === 1"
          class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:hover:bg-white disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </button>

        <!-- Page numbers -->
        <button
          v-for="page in pages"
          :key="page"
          @click="page !== '...' && changePage(page)"
          class="px-3 py-1.5 rounded-xl border text-sm font-semibold transition-all duration-200 cursor-pointer"
          :class="page === meta.current_page
            ? 'bg-blue-600 border-blue-600 text-white shadow-xs'
            : page === '...'
              ? 'border-transparent text-slate-400 cursor-default'
              : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
        >
          {{ page }}
        </button>

        <!-- Next button -->
        <button
          @click="changePage(meta.current_page + 1)"
          :disabled="meta.current_page === meta.last_page"
          class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:hover:bg-white disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue'

const props = defineProps({
  headers: {
    type: Array,
    required: true
  },
  items: {
    type: Array,
    required: true
  },
  loading: {
    type: Boolean,
    default: false
  },
  meta: {
    type: Object,
    default: null
  },
  searchPlaceholder: {
    type: String,
    default: 'Cari...'
  }
})

const emit = defineEmits(['page-change', 'search', 'sort'])

const search = ref('')
const sortKey = ref('')
const sortOrder = ref('desc')

let debounceTimer = null

const onSearchInput = (value) => {
  search.value = value
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    emit('search', value)
  }, 400)
}

const handleSort = (key) => {
  if (sortKey.value === key) {
    sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortKey.value = key
    sortOrder.value = 'asc'
  }
  emit('sort', { key: sortKey.value, order: sortOrder.value })
}

const changePage = (page) => {
  if (page >= 1 && page <= props.meta.last_page) {
    emit('page-change', page)
  }
}

// Generate pagination range (e.g. [1, 2, '...', 9])
const pages = computed(() => {
  if (!props.meta) return []
  
  const current = props.meta.current_page
  const last = props.meta.last_page
  const delta = 2
  const left = current - delta
  const right = current + delta + 1
  const range = []
  const rangeWithDots = []
  let l

  for (let i = 1; i <= last; i++) {
    if (i === 1 || i === last || (i >= left && i < right)) {
      range.push(i)
    }
  }

  for (const i of range) {
    if (l) {
      if (i - l === 2) {
        rangeWithDots.push(l + 1)
      } else if (i - l > 2) {
        rangeWithDots.push('...')
      }
    }
    rangeWithDots.push(i)
    l = i
  }

  return rangeWithDots
})
</script>
