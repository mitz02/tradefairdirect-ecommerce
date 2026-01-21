<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"
import Button from "@/components/ui/button.vue"
import { Edit, Trash2 } from 'lucide-vue-next'

defineProps({
  programs: {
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
          <TableHead>Program Name</TableHead>
          <TableHead>Commission Rate</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Members</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="program in programs" :key="program.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ program.name }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ program.commissionRate }}%</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(program.status))">
              {{ program.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ program.members }}</TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onEdit(program)" class="hover:bg-jumia-yellow/20">
              <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onDelete(program.id)" class="hover:bg-jumia-red/20">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


