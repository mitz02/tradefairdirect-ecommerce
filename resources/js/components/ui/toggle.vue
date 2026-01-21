<script setup>
import { computed } from 'vue'
import { cn } from "@/lib/utils"

const props = defineProps({
  pressed: {
    type: Boolean,
    default: false
  },
  variant: {
    type: String,
    default: "default",
    validator: (value) => ["default", "outline"].includes(value)
  },
  size: {
    type: String,
    default: "default",
    validator: (value) => ["default", "sm", "lg"].includes(value)
  },
  className: {
    type: String,
    default: ""
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:pressed'])

const toggleVariants = {
  default: {
    default: "bg-transparent",
    outline: "border border-input bg-transparent hover:bg-accent hover:text-accent-foreground",
  },
  size: {
    default: "h-10 px-3",
    sm: "h-9 px-2.5",
    lg: "h-11 px-5",
  }
}

const classes = computed(() => {
  return cn(
    "inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors hover:bg-muted hover:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50",
    props.pressed && "bg-accent text-accent-foreground",
    toggleVariants.default[props.variant] || toggleVariants.default.default,
    toggleVariants.size[props.size] || toggleVariants.size.default,
    props.className
  )
})

const handleClick = () => {
  if (!props.disabled) {
    emit('update:pressed', !props.pressed)
  }
}
</script>

<template>
  <button
    :class="classes"
    :disabled="disabled"
    :aria-pressed="pressed"
    @click="handleClick"
  >
    <slot />
  </button>
</template>

