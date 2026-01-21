<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Truck, PackageCheck } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  shipments: {
    type: Array,
    required: true
  },
  onMarkAsShipped: {
    type: Function,
    required: true
  },
  onViewOrder: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-gray-400 text-white"
    case "ready_to_ship":
      return "bg-jumia-orange text-white"
    case "shipped":
      return "bg-green-500 text-white"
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
          <TableHead>Order ID</TableHead>
          <TableHead>Customer</TableHead>
          <TableHead>Destination</TableHead>
          <TableHead>Items</TableHead>
          <TableHead>Order Date</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="shipments && shipments.length > 0">
          <TableRow v-for="shipment in shipments" :key="shipment.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
            <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ shipment.order_number || shipment.id }}</TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              {{ shipment.buyer?.name || shipment.customerName || 'N/A' }}
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              {{ shipment.shipping_address?.city || 'N/A' }}, {{ shipment.shipping_address?.state || '' }}
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">{{ shipment.items?.length || shipment.itemsCount || 0 }} item(s)</TableCell>
            <TableCell class="text-gray-700 dark:text-gray-300">
              {{ shipment.created_at ? new Date(shipment.created_at).toLocaleDateString() : (shipment.orderDate || 'N/A') }}
            </TableCell>
            <TableCell>
              <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(shipment.status))">
                {{ shipment.status?.replace(/_/g, ' ') || 'N/A' }}
              </Badge>
            </TableCell>
            <TableCell class="text-right">
              <Button
                v-if="!['in_transit', 'delivered', 'completed'].includes(shipment.status)"
                variant="ghost"
                size="icon"
                @click="() => onMarkAsShipped(shipment.id)"
                class="hover:bg-green-500/20"
                title="Mark as Shipped"
              >
                <Truck class="h-4 w-4 text-green-600" />
              </Button>
              <Button
                variant="ghost"
                size="icon"
                @click="() => onViewOrder(shipment.id)"
                class="hover:bg-jumia-yellow/20"
                title="View Order Details"
              >
                <PackageCheck class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
              </Button>
            </TableCell>
          </TableRow>
        </template>
        <template v-else>
          <TableRow>
            <TableCell colspan="7" class="text-center py-8 text-gray-500">
              No pending shipments found.
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>


