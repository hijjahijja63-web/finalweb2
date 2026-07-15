<template>
  <div class="fixed top-5 right-5 z-100 flex flex-col gap-3 w-full max-w-sm pointer-events-none">
    <transition-group
      enter-active-class="transform ease-out duration-300 transition-all"
      enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
      enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
      leave-active-class="transition ease-in duration-100"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-for="toast in toasts"
        :key="toast.id"
        class="pointer-events-auto w-full max-w-sm overflow-hidden rounded-xl border shadow-lg flex items-center p-4 glass-panel"
        :class="toastClasses(toast.type)"
      >
        <!-- Icon based on toast type -->
        <div class="flex-shrink-0 mr-3">
          <svg v-if="toast.type === 'success'" class="h-5 w-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <svg v-else-if="toast.type === 'error'" class="h-5 w-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <svg v-else-if="toast.type === 'warning'" class="h-5 w-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
          </svg>
          <svg v-else class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>

        <!-- Message text -->
        <div class="flex-1 text-sm font-medium text-slate-800">
          {{ toast.message }}
        </div>

        <!-- Close button -->
        <button
          @click="toastStore.remove(toast.id)"
          class="ml-4 inline-flex text-slate-400 hover:text-slate-900 rounded-lg p-1.5 focus:outline-hidden cursor-pointer"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l18 18" />
          </svg>
        </button>
      </div>
    </transition-group>
  </div>
</template>

<script setup>
import { useToastStore } from '@/stores/toast'
import { computed } from 'vue'

const toastStore = useToastStore()
const toasts = computed(() => toastStore.toasts)

const toastClasses = (type) => {
  switch (type) {
    case 'success':
      return 'border-emerald-200/50 bg-emerald-50/90 text-emerald-800'
    case 'error':
      return 'border-rose-200/50 bg-rose-50/90 text-rose-800'
    case 'warning':
      return 'border-amber-200/50 bg-amber-50/90 text-amber-800'
    default:
      return 'border-blue-200/50 bg-blue-50/90 text-blue-800'
  }
}
</script>
