<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"

defineProps({
  products: {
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
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Product Name</TableHead>
          <TableHead>Category</TableHead>
          <TableHead>Units Sold</TableHead>
          <TableHead>Revenue</TableHead>
          <TableHead>Stock</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="product in products" :key="product.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ product.name }}</TableCell>
          <TableCell>
            <Badge variant="outline">{{ product.category }}</Badge>
          </TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ product.unitsSold }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ formatCurrency(product.revenue) }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ product.stock }}</TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


