<template>
  <teleport to="body">
    <transition
      enter-active-class="ease-out duration-300 transition-all"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="ease-in duration-200 transition-all"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$emit('close')"></div>

        <!-- Scrollable wrapper -->
        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
          <transition
            enter-active-class="ease-out duration-300 transition-all"
            enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            enter-to-class="opacity-100 translate-y-0 sm:scale-100"
            leave-active-class="ease-in duration-200 transition-all"
            leave-from-class="opacity-100 translate-y-0 sm:scale-100"
            leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          >
            <div
              v-if="show"
              class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full border border-slate-100"
              :class="sizeClasses"
            >
              <!-- Header -->
              <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <slot name="header">
                  <h3 v-if="title" class="text-lg font-bold text-slate-900" id="modal-title">
                    {{ title }}
                  </h3>
                </slot>
                <button
                  type="button"
                  class="rounded-lg p-1.5 text-slate-400 hover:text-slate-900 hover:bg-slate-100 transition-all cursor-pointer"
                  @click="$emit('close')"
                >
                  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>

              <!-- Body -->
              <div class="px-6 py-6 max-h-[75vh] overflow-y-auto">
                <slot />
              </div>

              <!-- Footer -->
              <div v-if="$slots.footer" class="px-6 py-4 border-t border-slate-100 flex justify-end gap-3 bg-slate-50/50">
                <slot name="footer" />
              </div>
            </div>
          </transition>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  show: {
    type: Boolean,
    required: true
  },
  title: {
    type: String,
    default: ''
  },
  size: {
    type: String,
    default: 'md' // sm, md, lg, xl, 2xl
  }
})

defineEmits(['close'])

const sizeClasses = computed(() => {
  switch (props.size) {
    case 'sm':
      return 'sm:max-w-md'
    case 'lg':
      return 'sm:max-w-lg'
    case 'xl':
      return 'sm:max-w-2xl'
    case '2xl':
      return 'sm:max-w-4xl'
    case 'md':
    default:
      return 'sm:max-w-lg'
  }
})
</script>
