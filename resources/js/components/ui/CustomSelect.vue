<template>
  <SelectRoot :model-value="modelValue" @update:model-value="handleChange">
    <SelectTrigger class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
      <SelectValue :placeholder="placeholder" />
      <ChevronDown class="h-4 w-4 opacity-50" />
    </SelectTrigger>
    <SelectContent class="z-50 min-w-[8rem] overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2">
      <slot />
    </SelectContent>
  </SelectRoot>
</template>

<script setup>
import { ChevronDown } from 'lucide-vue-next'
import * as Radix from 'radix-vue'

const props = defineProps({
  modelValue: {
    type: [String, Number, Boolean],
    default: ''
  },
  placeholder: {
    type: String,
    default: 'Select an option'
  }
})

const emit = defineEmits(['update:modelValue'])

const SelectRoot = Radix.SelectRoot
const SelectTrigger = Radix.SelectTrigger
const SelectValue = Radix.SelectValue
const SelectContent = Radix.SelectContent
const SelectItem = Radix.SelectItem

const handleChange = (value) => {
  emit('update:modelValue', value)
}

// Expose the SelectItem component so it can be used in the parent
defineExpose({
  SelectItem
})
</script>