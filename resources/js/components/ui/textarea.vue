<script setup>
import { cn } from "@/lib/utils"

const props = defineProps({
  modelValue: String
})

const emit = defineEmits(["update:modelValue"])
</script>

<template>
  <textarea
    :value="props.modelValue"
    @input="e => emit('update:modelValue', e.target.value)"
    v-bind="$attrs"
    :class="cn(
      'flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
      $attrs.class
    )"
  ></textarea>
</template>
