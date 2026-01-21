<script setup>
import { computed } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  value: {
    type: Number,
    default: 0
  },
  className: {
    type: String,
    default: ""
  }
})

const indicatorStyle = computed(() => {
  return {
    transform: `translateX(-${100 - (props.value || 0)}%)`
  }
})
</script>

<template>
  <div
    :class="cn(
      'relative h-4 w-full overflow-hidden rounded-full bg-secondary',
      className
    )"
  >
    <div
      class="h-full w-full flex-1 bg-primary transition-all"
      :style="indicatorStyle"
    />
  </div>
</template>


