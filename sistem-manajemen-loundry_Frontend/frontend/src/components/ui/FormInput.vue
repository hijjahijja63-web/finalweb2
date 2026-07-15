<template>
  <div class="mb-4">
    <label v-if="label" :for="id" class="block text-sm font-medium text-slate-700 mb-1.5">
      {{ label }}
      <span v-if="required" class="text-rose-500">*</span>
    </label>
    <div class="relative rounded-xl shadow-xs">
      <input
        v-if="type !== 'textarea' && type !== 'select'"
        :id="id"
        :type="type"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        class="block w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-200 text-sm"
        :class="{ 'border-rose-500 focus:ring-rose-500/20 focus:border-rose-500': hasError }"
        :placeholder="placeholder"
        v-bind="$attrs"
      />
      <textarea
        v-else-if="type === 'textarea'"
        :id="id"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        class="block w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-200 text-sm min-h-[100px] resize-y"
        :class="{ 'border-rose-500 focus:ring-rose-500/20 focus:border-rose-500': hasError }"
        :placeholder="placeholder"
        v-bind="$attrs"
      ></textarea>
      <select
        v-else-if="type === 'select'"
        :id="id"
        :value="modelValue"
        @change="$emit('update:modelValue', $event.target.value)"
        class="block w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-slate-900 focus:outline-hidden focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all duration-200 text-sm appearance-none cursor-pointer"
        :class="{ 'border-rose-500 focus:ring-rose-500/20 focus:border-rose-500': hasError }"
        v-bind="$attrs"
      >
        <slot></slot>
      </select>
      <div v-if="type === 'select'" class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
        <!-- SVG dropdown chevron -->
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </div>
    </div>
    <p v-if="errorMessage" class="mt-1 text-xs text-rose-500 font-medium">
      {{ errorMessage }}
    </p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: ''
  },
  label: {
    type: String,
    default: ''
  },
  id: {
    type: String,
    required: true
  },
  type: {
    type: String,
    default: 'text'
  },
  placeholder: {
    type: String,
    default: ''
  },
  error: {
    type: [String, Array],
    default: ''
  },
  required: {
    type: Boolean,
    default: false
  }
})

defineEmits(['update:modelValue'])

const hasError = computed(() => {
  if (Array.isArray(props.error)) {
    return props.error.length > 0
  }
  return !!props.error
})

const errorMessage = computed(() => {
  if (Array.isArray(props.error)) {
    return props.error[0] || ''
  }
  return props.error
})
</script>
