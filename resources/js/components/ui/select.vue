<script setup>
import { SelectRoot } from "radix-vue";

// Props
const props = defineProps({
  modelValue: { type: [String, Number, Boolean], default: null },
  customClass: { type: String, default: '' } // for CSS classes
})

// Emits
const emit = defineEmits(['update:modelValue'])

// Handle updates
const handleValueChange = (value) => {
  emit('update:modelValue', value)
}
</script>

<template>
  <SelectRoot
    v-bind="$attrs"
    :class="props.customClass"
    :model-value="props.modelValue"
    @update:model-value="handleValueChange"
  >
    <slot />
  </SelectRoot>
</template>
