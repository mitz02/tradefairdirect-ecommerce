<script setup>
import { cn } from "@/lib/utils"
</script>

<template>
  <tfoot :class="cn('border-t bg-muted/50 font-medium [&>tr]:last:border-b-0', $attrs.class)" v-bind="$attrs">
    <slot />
  </tfoot>
</template>
