<script setup>
import { inject, computed } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  className: {
    type: String,
    default: ""
  }
})

const accordionItem = inject('accordionItem', null)

const isOpen = computed(() => accordionItem?.isOpen.value || false)
</script>

<template>
  <div
    v-if="isOpen"
    :class="cn(
      'overflow-hidden text-sm transition-all pb-4 pt-0',
      className
    )"
  >
    <slot />
  </div>
</template>
