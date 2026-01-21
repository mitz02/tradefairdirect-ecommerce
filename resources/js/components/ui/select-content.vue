<script setup>
import { SelectContent as RadixSelectContent, SelectViewport } from 'radix-vue'
import { cn } from "@/lib/utils"

// Define props safely
const props = defineProps({
  customClass: { type: String, default: '' }, // avoid using 'class'
  position: { type: String, default: 'popper' }
})
</script>

<template>
  <RadixSelectContent
    :class="cn(
      'relative z-[100] max-h-96 min-w-[8rem] overflow-hidden rounded-md border bg-white dark:bg-gray-900 text-popover-foreground shadow-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2',
      props.position === 'popper' && 'data-[side=bottom]:translate-y-1 data-[side=left]:-translate-x-1 data-[side=right]:translate-x-1 data-[side=top]:-translate-y-1',
      props.customClass
    )"
    :position="props.position"
  >
    <SelectViewport class="p-1">
      <slot />
    </SelectViewport>
  </RadixSelectContent>
</template>
