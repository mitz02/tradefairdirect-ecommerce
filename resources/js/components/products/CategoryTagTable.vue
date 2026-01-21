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

defineProps({
  items: {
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
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Name</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Slug</TableHead>
          <TableHead>Description</TableHead>
          <TableHead>Products</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="item in items" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ item.name }}</TableCell>
          <TableCell>
            <Badge variant="outline" :class="item.type === 'category' ? 'bg-blue-500/10 text-blue-500' : 'bg-green-500/10 text-green-500'">
              {{ item.type === 'category' ? 'Category' : 'Tag' }}
            </Badge>
          </TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ item.slug }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ item.description || '-' }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ item.productCount }}</TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onEdit(item)" class="hover:bg-jumia-yellow/20">
              <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onDelete(item.id)" class="hover:bg-jumia-red/20">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


