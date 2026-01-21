<script setup>
import { defineProps, defineEmits, computed } from 'vue'
import { Check } from 'lucide-vue-next'

const props = defineProps({
  id: String,
  checked: {
    type: [Boolean, String],
    default: false,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['update:checked'])

const isChecked = computed(() => props.checked === true || props.checked === 'true')

const toggle = () => {
  if (!props.disabled) {
    emit('update:checked', !isChecked.value)
  }
}
</script>

<template>
  <button
    :id="id"
    type="button"
    role="checkbox"
    :aria-checked="isChecked"
    :disabled="disabled"
    @click="toggle"
    :class="[
      'h-4 w-4 shrink-0 rounded-sm border border-primary ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
      isChecked ? 'bg-primary text-primary-foreground' : 'bg-transparent',
      disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
    ]"
  >
    <Check v-if="isChecked" class="h-4 w-4" />
  </button>
</template>