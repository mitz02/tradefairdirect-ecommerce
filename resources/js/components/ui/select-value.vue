<script setup>
import { SelectValue as RadixSelectValue } from 'radix-vue'
import { cn } from '@/lib/utils'

// Define props
const props = defineProps({
  placeholder: { type: String, default: 'Select...' },
  customClass: { type: String, default: '' } // Use a safe name instead of 'class'
})
</script>

<template>
  <RadixSelectValue
    :placeholder="props.placeholder"
    :class="cn('line-clamp-1', props.customClass)"
  />
</template>
