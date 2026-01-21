<script setup>
import { computed, provide } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  modelValue: {
    type: String,
    default: ""
  },
  className: {
    type: String,
    default: ""
  }
})

const emit = defineEmits(['update:modelValue'])

const value = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
})

provide('radioGroupValue', value)
</script>

<template>
  <div :class="cn('grid gap-2', className)">
    <slot />
  </div>
</template>

