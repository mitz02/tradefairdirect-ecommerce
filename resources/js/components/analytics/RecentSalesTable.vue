<script setup>
import { router } from '@inertiajs/vue3'
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  sales: {
    type: Array,
    required: true
  }
})

const viewOrder = (sale) => {
  if (sale?.id) {
    router.visit(route('vendor.orders.show', sale.id))
  }
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "completed":
      return "bg-green-500 text-white"
    case "pending":
      return "bg-jumia-orange text-white"
    case "refunded":
    case "cancelled":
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
          <TableHead>Sale ID</TableHead>
          <TableHead>Customer</TableHead>
          <TableHead>Product</TableHead>
          <TableHead>Amount</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Status</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow
          v-for="sale in sales"
          :key="sale.id"
          class="hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
          @click="viewOrder(sale)"
        >
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ sale.order_number || `#${sale.id}` }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ sale.customerName }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ sale.productName }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ formatCurrency(sale.amount) }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ sale.date }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(sale.status))">
              {{ sale.status }}
            </Badge>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


