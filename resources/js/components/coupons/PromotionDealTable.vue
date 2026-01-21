<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Edit, Trash2 } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  promotions: {
    type: Array,
    required: true
  },
  onEdit: {
    type: Function,
    required: true
  },
  onDelete: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "active":
      return "bg-green-500 text-white"
    case "inactive":
      return "bg-gray-500 text-white"
    case "scheduled":
      return "bg-blue-500 text-white"
    case "expired":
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
          <TableHead>Name</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Discount</TableHead>
          <TableHead>Start Date</TableHead>
          <TableHead>End Date</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="promo in promotions" :key="promo.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ promo.name }}</TableCell>
          <TableCell class="capitalize text-gray-800 dark:text-gray-200">{{ promo.type.replace(/_/g, ' ') }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ promo.discountValue }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ promo.startDate }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ promo.endDate }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(promo.status))">
              {{ promo.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onEdit(promo)" class="hover:bg-jumia-yellow/20">
              <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onDelete(promo.id)" class="hover:bg-jumia-red/20">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


