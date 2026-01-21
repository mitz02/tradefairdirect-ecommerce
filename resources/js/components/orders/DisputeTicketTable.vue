<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Eye, CheckCircle } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

const props = defineProps({
  tickets: {
    type: Array,
    required: true
  },
  onViewDetails: {
    type: Function,
    required: true
  },
  onMarkAsResolved: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "open":
      return "bg-jumia-red text-white"
    case "in_progress":
      return "bg-jumia-orange text-white"
    case "resolved":
      return "bg-blue-500 text-white"
    case "closed":
      return "bg-gray-500 text-white"
    default:
      return ""
  }
}

const getPriorityBadgeClass = (priority) => {
  switch (priority) {
    case "low":
      return "bg-green-500 text-white"
    case "medium":
      return "bg-jumia-yellow text-black"
    case "high":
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
          <TableHead>ID</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Subject</TableHead>
          <TableHead>Customer</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Priority</TableHead>
          <TableHead>Last Update</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <template v-if="tickets && tickets.length > 0">
          <TableRow v-for="ticket in tickets" :key="ticket.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
            <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ ticket.ticket_number || ticket.id }}</TableCell>
            <TableCell>
              <Badge variant="outline" class="bg-jumia-red/10 text-jumia-red">
                Dispute
              </Badge>
            </TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">{{ ticket.subject || 'N/A' }}</TableCell>
            <TableCell class="text-gray-800 dark:text-gray-200">
              {{ ticket.buyer?.name || ticket.customerName || 'N/A' }}
            </TableCell>
            <TableCell>
              <Badge :class="cn('capitalize shadow-sm text-xs', getStatusBadgeClass(ticket.status))">
                {{ ticket.status?.replace(/_/g, ' ') || 'N/A' }}
              </Badge>
            </TableCell>
            <TableCell>
              <Badge :class="cn('capitalize shadow-sm text-xs', getPriorityBadgeClass(ticket.priority))">
                {{ ticket.priority || 'N/A' }}
              </Badge>
            </TableCell>
            <TableCell class="text-gray-700 dark:text-gray-300 text-sm">
              {{ ticket.resolved_at ? new Date(ticket.resolved_at).toLocaleDateString() : (ticket.updated_at ? new Date(ticket.updated_at).toLocaleDateString() : (ticket.lastUpdate || 'N/A')) }}
            </TableCell>
            <TableCell class="text-right">
              <Button variant="ghost" size="icon" @click="() => onViewDetails(ticket)" class="hover:bg-jumia-yellow/20" title="View Details">
                <Eye class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
              </Button>
              <Button v-if="ticket.status !== 'resolved' && ticket.status !== 'closed'" variant="ghost" size="icon" @click="() => onMarkAsResolved(ticket.id)" class="hover:bg-green-500/20" title="Mark as Resolved">
                <CheckCircle class="h-4 w-4 text-green-600" />
              </Button>
            </TableCell>
          </TableRow>
        </template>
        <template v-else>
          <TableRow>
            <TableCell colspan="8" class="text-center py-8 text-gray-500">
              No dispute tickets found.
            </TableCell>
          </TableRow>
        </template>
      </TableBody>
    </Table>
  </div>
</template>


