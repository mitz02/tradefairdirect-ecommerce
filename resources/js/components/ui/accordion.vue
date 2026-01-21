<script setup>
import { ref, provide } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  type: {
    type: String,
    default: 'single'
  },
  collapsible: {
    type: Boolean,
    default: false
  },
  className: {
    type: String,
    default: ""
  },
  defaultValue: {
    type: [String, Array],
    default: null
  }
})

const openItems = ref(props.defaultValue ? (Array.isArray(props.defaultValue) ? props.defaultValue : [props.defaultValue]) : [])

const toggleItem = (value) => {
  if (props.type === 'single') {
    if (openItems.value[0] === value) {
      if (props.collapsible) {
        openItems.value = []
      }
    } else {
      openItems.value = [value]
    }
  } else {
    const index = openItems.value.indexOf(value)
    if (index > -1) {
      openItems.value.splice(index, 1)
    } else {
      openItems.value.push(value)
    }
  }
}

const isOpen = (value) => {
  return openItems.value.includes(value)
}

provide('accordion', {
  toggleItem,
  isOpen,
  type: props.type
})
</script>

<template>
  <div :class="cn('', className)">
    <slot />
  </div>
</template>


