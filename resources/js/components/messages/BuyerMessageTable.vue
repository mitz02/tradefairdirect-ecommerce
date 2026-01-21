<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Eye } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  messages: {
    type: Array,
    required: true
  },
  onViewDetails: {
    type: Function,
    required: true
  }
})
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Buyer</TableHead>
          <TableHead>Subject</TableHead>
          <TableHead>Last Message</TableHead>
          <TableHead>Last Update</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow
          v-for="message in messages"
          :key="message.id"
          :class="cn('hover:bg-gray-50 dark:hover:bg-gray-800', message.unread && 'bg-blue-50 dark:bg-blue-950')"
        >
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ message.buyerName }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ message.subject }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300 max-w-[200px] truncate">{{ message.lastMessage }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ message.lastUpdate }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', message.unread ? 'bg-jumia-orange text-white' : 'bg-gray-500 text-white')">
              {{ message.unread ? 'Unread' : 'Read' }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onViewDetails(message)" class="hover:bg-jumia-yellow/20">
              <Eye class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


