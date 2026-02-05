<script setup>
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import { Eye, FileDown } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"
import { toast } from 'sonner'

const props = defineProps({
  orders: {
    type: Array,
    required: true
  },
  onViewDetails: {
    type: Function,
    required: true
  },
  allowStatusUpdate: {
    type: Boolean,
    default: false
  }
})

const updatingStatusId = ref(null)

const updateOrderStatus = (order, newStatus) => {
  if (newStatus === order.status) return
  
  updatingStatusId.value = order.id
  
  router.patch(`/vendor/orders/${order.id}/status`, {
    status: newStatus
  }, {
    preserveScroll: true,
    onSuccess: () => {
      updatingStatusId.value = null
      toast.success('Order status updated successfully!')
    },
    onError: () => {
      updatingStatusId.value = null
      toast.error('Failed to update order status')
    }
  })
}

const getStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "processing": "bg-blue-100 text-blue-800",
    "picked": "bg-purple-100 text-purple-800",
    "shipped": "bg-indigo-100 text-indigo-800",
    "delivered": "bg-green-100 text-green-800",
    "completed": "bg-green-100 text-green-800",
    "cancelled": "bg-red-100 text-red-800",
    "returned": "bg-red-100 text-red-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}

const getPaymentStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "paid": "bg-green-100 text-green-800",
    "refunded": "bg-red-100 text-red-800",
    "partially_refunded": "bg-orange-100 text-orange-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Order Number</TableHead>
          <TableHead>Customer</TableHead>
          <TableHead>Items</TableHead>
          <TableHead>Total</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Payment</TableHead>
          <TableHead>Date</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="orders && orders.length > 0">
          <TableRow v-for="order in orders" :key="order.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
            <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ order.order_number || order.id }}</TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              <div>
                <div class="font-medium">{{ order.buyer?.name || order.customer_name || 'N/A' }}</div>
                <div class="text-xs text-gray-500">{{ order.buyer?.email || order.customer_email || '' }}</div>
              </div>
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              {{ order.items?.length || 0 }} item(s)
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200 font-semibold">${{ parseFloat(order.total || 0).toFixed(2) }}</TableCell>
            <TableCell>
              <div v-if="allowStatusUpdate" class="min-w-[120px]">
                <Select 
                  :model-value="order.status" 
                  @update:model-value="(value) => updateOrderStatus(order, value)"
                  :disabled="updatingStatusId === order.id"
                >
                  <SelectTrigger class="h-7 text-xs border-gray-300 dark:border-gray-600">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="pending">Pending</SelectItem>
                    <SelectItem value="processing">Processing</SelectItem>
                    <SelectItem value="picked">Picked</SelectItem>
                    <SelectItem value="cancelled">Cancelled</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <Badge v-else :class="cn('capitalize shadow-sm text-xs', getStatusBadgeClass(order.status))">
                {{ order.status?.replace('_', ' ') || 'N/A' }}
              </Badge>
            </TableCell>
            <TableCell>
              <Badge :class="cn('capitalize shadow-sm text-xs', getPaymentStatusBadgeClass(order.payment_status))">
                {{ order.payment_status?.replace('_', ' ') || 'N/A' }}
              </Badge>
            </TableCell>
            <TableCell class="text-gray-700 dark:text-gray-300 text-sm">
              {{ order.created_at ? new Date(order.created_at).toLocaleDateString() : (order.date || 'N/A') }}
            </TableCell>
            <TableCell class="text-right">
              <div class="flex items-center justify-end gap-1">
                <a
                  v-if="order.payment_status === 'paid'"
                  :href="`/vendor/orders/${order.id}/receipt/download`"
                  class="inline-flex items-center justify-center h-10 w-10 rounded-md hover:bg-jumia-yellow/20"
                  title="Download Receipt"
                >
                  <FileDown class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
                </a>
                <Button variant="ghost" size="icon" @click="() => onViewDetails(order)" class="hover:bg-jumia-yellow/20" title="View Details">
                  <Eye class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
                </Button>
              </div>
            </TableCell>
          </TableRow>
        </template>
        <template v-else>
          <TableRow>
            <TableCell colspan="8" class="text-center py-8 text-gray-500">
              No orders found.
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>


