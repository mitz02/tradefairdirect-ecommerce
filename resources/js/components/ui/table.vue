<script>
import { defineComponent } from 'vue'
import { cn } from "@/lib/utils"

const TableHeader = defineComponent({
  name: "TableHeader",
  inheritAttrs: false,
  props: {
    class: String
  },
  setup(_, { attrs, slots }) {
    return () => null // template handles rendering
  },
  template: `<thead :class="cn('[&_tr]:border-b', $attrs.class)"><slot /></thead>`,
})

const TableBody = defineComponent({
  name: "TableBody",
  inheritAttrs: false,
  props: {
    class: String
  },
  setup(_, { attrs, slots }) {
    return () => null
  },
  template: `<tbody :class="cn('[&_tr:last-child]:border-0', $attrs.class)"><slot /></tbody>`,
})

const TableRow = defineComponent({
  name: "TableRow",
  inheritAttrs: false,
  props: {
    class: String
  },
  setup(_, { attrs, slots }) {
    return () => null
  },
  template: `<tr :class="cn('border-b transition-colors hover:bg-muted/50 data-[state=selected]:bg-muted', $attrs.class)"><slot /></tr>`,
})

const TableHead = defineComponent({
  name: "TableHead",
  inheritAttrs: false,
  props: {
    class: String
  },
  setup(_, { attrs, slots }) {
    return () => null
  },
  template: `<th :class="cn('h-12 px-4 text-left align-middle font-medium text-muted-foreground [&:has([role=checkbox])]:pr-0', $attrs.class)"><slot /></th>`,
})

const TableCell = defineComponent({
  name: "TableCell",
  inheritAttrs: false,
  props: {
    class: String
  },
  setup(_, { attrs, slots }) {
    return () => null
  },
  template: `<td :class="cn('p-4 align-middle [&:has([role=checkbox])]:pr-0', $attrs.class)"><slot /></td>`,
})

export default defineComponent({
  name: "Table",
  components: {
    TableHeader,
    TableBody,
    TableRow,
    TableHead,
    TableCell,
  },
  setup() {
    return { cn }
  },
})

export { TableHeader, TableBody, TableRow, TableHead, TableCell }
</script>

<template>
  <div class="relative w-full overflow-auto">
    <table :class="cn('w-full caption-bottom text-sm', $attrs.class)" v-bind="$attrs">
      <slot />
    </table>
  </div>
</template>
