<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Eye, CheckCircle, XCircle } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  requests: {
    type: Array,
    required: true
  },
  onViewDetails: {
    type: Function,
    required: true
  },
  onApprove: {
    type: Function,
    required: true
  },
  onReject: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-jumia-orange text-white"
    case "approved":
      return "bg-blue-500 text-white"
    case "rejected":
      return "bg-jumia-red text-white"
    case "refunded":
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
          <TableHead>Request ID</TableHead>
          <TableHead>Order ID</TableHead>
          <TableHead>Customer</TableHead>
          <TableHead>Date</TableHead>
          <TableHead>Reason</TableHead>
          <TableHead>Amount</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="requests && requests.length > 0">
          <TableRow v-for="request in requests" :key="request.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
            <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ request.request_number || request.id }}</TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              #{{ request.order?.order_number || request.buyer_order?.order_number || request.order_id || 'N/A' }}
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              {{ request.buyer?.name || request.customer_name || 'N/A' }}
            </TableCell>
            <TableCell class="text-gray-700 dark:text-gray-300">
              {{ request.requested_at ? new Date(request.requested_at).toLocaleDateString() : (request.requestDate || 'N/A') }}
            </TableCell>
            <TableCell class="text-gray-700 dark:text-gray-300">{{ request.reason || 'N/A' }}</TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">${{ parseFloat(request.amount || 0).toFixed(2) }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(request.status))">
              {{ request.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onViewDetails(request)" class="hover:bg-jumia-yellow/20">
              <Eye class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <template v-if="request.status === 'pending'">
              <Button variant="ghost" size="icon" @click="() => onApprove(request.id)" class="hover:bg-green-500/20">
                <CheckCircle class="h-4 w-4 text-green-600" />
              </Button>
              <Button variant="ghost" size="icon" @click="() => onReject(request.id)" class="hover:bg-jumia-red/20">
                <XCircle class="h-4 w-4 text-jumia-red" />
              </Button>
            </template>
          </TableCell>
        </TableRow>
        </template>
        <template v-else>
          <TableRow>
            <TableCell colspan="8" class="text-center py-8 text-gray-500">
              No return requests found.
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>


