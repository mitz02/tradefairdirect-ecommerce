<script setup>
import { cva } from "class-variance-authority"
import { cn } from "@/lib/utils"

const labelVariants = cva(
  "text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70"
)

const props = defineProps()
</script>

<template>
  <label :class="cn(labelVariants(), $attrs.class)" v-bind="$attrs">
    <slot />
  </label>
</template>
