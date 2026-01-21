<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Download } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"
import { toast } from "sonner"

defineProps({
  items: {
    type: Array,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "paid":
      return "bg-green-500 text-white"
    case "due":
      return "bg-jumia-red text-white"
    case "generated":
      return "bg-blue-500 text-white"
    default:
      return ""
  }
}

const handleDownload = (url, id) => {
  toast.info(`Downloading ${id}...`)
  window.open(url, '_blank')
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
          <TableHead>Period</TableHead>
          <TableHead>Amount</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="item in items" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">#{{ item.id }}</TableCell>
          <TableCell>
            <Badge variant="outline" :class="item.type === 'invoice' ? 'bg-blue-500/10 text-blue-500' : 'bg-green-500/10 text-green-500'">
              {{ item.type === 'invoice' ? 'Invoice' : 'Statement' }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ item.date }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ item.period }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">${{ item.amount.toFixed(2) }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(item.status))">
              {{ item.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => handleDownload(item.downloadUrl, item.id)" class="hover:bg-jumia-yellow/20">
              <Download class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


