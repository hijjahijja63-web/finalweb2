<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="relative inline-flex items-center justify-center px-5 py-3 border text-sm font-semibold rounded-xl transition-all duration-200 focus:outline-hidden focus:ring-2 focus:ring-offset-2 active:scale-98 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed disabled:active:scale-100"
    :class="variantClasses"
  >
    <!-- Loading spinner -->
    <svg v-if="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
    </svg>
    
    <!-- Optional Icon slot -->
    <span v-if="!loading && $slots.icon" class="mr-2 -ml-0.5">
      <slot name="icon" />
    </span>

    <span :class="{ 'opacity-90': loading }">
      <slot />
    </span>
  </button>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  type: {
    type: String,
    default: 'button'
  },
  variant: {
    type: String,
    default: 'primary' // primary, secondary, danger, success, warning, ghost
  },
  loading: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const variantClasses = computed(() => {
  switch (props.variant) {
    case 'primary':
      return 'bg-blue-600 border-blue-600 text-white hover:bg-blue-700 hover:border-blue-700 focus:ring-blue-500 shadow-md shadow-blue-500/10 hover:shadow-blue-500/20'
    case 'secondary':
      return 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50 hover:border-slate-300 focus:ring-slate-500'
    case 'danger':
      return 'bg-rose-600 border-rose-600 text-white hover:bg-rose-700 hover:border-rose-700 focus:ring-rose-500 shadow-md shadow-rose-500/10 hover:shadow-rose-500/20'
    case 'success':
      return 'bg-emerald-600 border-emerald-600 text-white hover:bg-emerald-700 hover:border-emerald-700 focus:ring-emerald-500 shadow-md shadow-emerald-500/10 hover:shadow-emerald-500/20'
    case 'warning':
      return 'bg-amber-500 border-amber-500 text-white hover:bg-amber-600 hover:border-amber-600 focus:ring-amber-500 shadow-md shadow-amber-500/10 hover:shadow-amber-500/20'
    case 'ghost':
      return 'bg-transparent border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus:ring-slate-500'
    default:
      return 'bg-blue-600 border-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500'
  }
})
</script>
