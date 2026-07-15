<template>
  <span
    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wider border transition-all duration-200"
    :class="badgeClasses"
  >
    <span class="w-1.5 h-1.5 rounded-full" :class="dotClasses"></span>
    {{ displayLabel }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  value: {
    type: String,
    required: true
  },
  type: {
    type: String,
    default: '' // order, payment, role (auto-detected if empty)
  }
})

// Auto-detect type if not provided
const detectedType = computed(() => {
  if (props.type) return props.type
  const val = props.value.toLowerCase()
  if (['diterima', 'diproses', 'selesai', 'diambil', 'dibatalkan'].includes(val)) return 'order'
  if (['lunas', 'dp', 'belum_bayar'].includes(val)) return 'payment'
  if (['admin', 'kasir', 'pelanggan'].includes(val)) return 'role'
  return 'default'
})

const displayLabel = computed(() => {
  const val = props.value.toLowerCase()
  switch (val) {
    case 'diterima': return 'Diterima'
    case 'diproses': return 'Diproses'
    case 'selesai': return 'Selesai'
    case 'diambil': return 'Sudah Diambil'
    case 'dibatalkan': return 'Dibatalkan'
    case 'lunas': return 'Lunas'
    case 'dp': return 'Uang Muka (DP)'
    case 'belum_bayar': return 'Belum Bayar'
    case 'admin': return 'Admin'
    case 'kasir': return 'Kasir'
    case 'pelanggan': return 'Pelanggan'
    default: return props.value
  }
})

const badgeClasses = computed(() => {
  const val = props.value.toLowerCase()
  
  if (detectedType.computedValue === 'order' || detectedType.value === 'order') {
    switch (val) {
      case 'diterima':
        return 'bg-blue-50/70 text-blue-700 border-blue-200/50'
      case 'diproses':
        return 'bg-amber-50/70 text-amber-700 border-amber-200/50'
      case 'selesai':
        return 'bg-indigo-50/70 text-indigo-700 border-indigo-200/50'
      case 'diambil':
        return 'bg-emerald-50/70 text-emerald-700 border-emerald-200/50'
      case 'dibatalkan':
        return 'bg-rose-50/70 text-rose-700 border-rose-200/50'
    }
  }

  if (detectedType.value === 'payment') {
    switch (val) {
      case 'lunas':
        return 'bg-emerald-50/70 text-emerald-700 border-emerald-200/50'
      case 'dp':
        return 'bg-cyan-50/70 text-cyan-700 border-cyan-200/50'
      case 'belum_bayar':
        return 'bg-rose-50/70 text-rose-700 border-rose-200/50'
    }
  }

  if (detectedType.value === 'role') {
    switch (val) {
      case 'admin':
        return 'bg-slate-100 text-slate-800 border-slate-200'
      case 'kasir':
        return 'bg-orange-50/70 text-orange-700 border-orange-200/50'
      case 'pelanggan':
        return 'bg-violet-50/70 text-violet-700 border-violet-200/50'
    }
  }

  return 'bg-slate-50 text-slate-600 border-slate-200'
})

const dotClasses = computed(() => {
  const val = props.value.toLowerCase()
  
  if (detectedType.value === 'order') {
    switch (val) {
      case 'diterima': return 'bg-blue-500'
      case 'diproses': return 'bg-amber-500'
      case 'selesai': return 'bg-indigo-500'
      case 'diambil': return 'bg-emerald-500'
      case 'dibatalkan': return 'bg-rose-500'
    }
  }

  if (detectedType.value === 'payment') {
    switch (val) {
      case 'lunas': return 'bg-emerald-500'
      case 'dp': return 'bg-cyan-500'
      case 'belum_bayar': return 'bg-rose-500'
    }
  }

  if (detectedType.value === 'role') {
    switch (val) {
      case 'admin': return 'bg-slate-500'
      case 'kasir': return 'bg-orange-500'
      case 'pelanggan': return 'bg-violet-500'
    }
  }

  return 'bg-slate-400'
})
</script>
