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
  reports: {
    type: Array,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "paid":
      return "bg-green-500 text-white"
    case "due":
    case "pending":
      return "bg-jumia-red text-white"
    case "deducted":
    case "cancelled":
      return "bg-blue-500 text-white"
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
          <TableHead>ID</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Description</TableHead>
          <TableHead>Amount</TableHead>
          <TableHead>Status</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="item in reports" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ item.id }}</TableCell>
          <TableCell>
            <Badge variant="outline" :class="item.type === 'commission' ? 'bg-jumia-orange/10 text-jumia-orange' : 'bg-blue-500/10 text-blue-500'">
              {{ item.type === 'commission' ? 'Commission' : 'Subscription' }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ item.date }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ item.description }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200" :class="{ 'text-red-600': item.amount < 0 }">
            {{ formatCurrency(item.amount) }}
          </TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(item.status))">
              {{ item.status }}
            </Badge>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


