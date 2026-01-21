<script setup>
import { inject } from 'vue'

const props = defineProps({
  asChild: {
    type: Boolean,
    default: false
  }
})

const sheet = inject('sheet')

const handleClick = () => {
  if (sheet) {
    sheet.openSheet()
  }
}
</script>

<template>
  <div @click="handleClick">
    <slot />
  </div>
</template>


