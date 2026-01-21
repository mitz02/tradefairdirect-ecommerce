<script setup>
import { inject, computed, provide } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  value: {
    type: String,
    required: true
  },
  className: {
    type: String,
    default: ""
  }
})

const accordion = inject('accordion', null)

const isOpen = computed(() => accordion?.isOpen(props.value) || false)

provide('accordionItem', {
  value: props.value,
  isOpen
})
</script>

<template>
  <div :class="cn('border-b', className)">
    <slot />
  </div>
</template>

