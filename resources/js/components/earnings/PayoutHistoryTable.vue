<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  payouts: {
    type: Array,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-jumia-orange text-white"
    case "completed":
      return "bg-green-500 text-white"
    case "failed":
      return "bg-jumia-red text-white"
    default:
      return ""
  }
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Payout ID</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Amount</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Method</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="payout in payouts" :key="payout.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ payout.id }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ payout.date }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">${{ payout.amount.toFixed(2) }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(payout.status))">
              {{ payout.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ payout.method }}</TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


