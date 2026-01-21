<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Trash2, Copy } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

defineProps({
  apiKeys: {
    type: Array,
    required: true
  },
  onRevoke: {
    type: Function,
    required: true
  },
  onCopy: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "active":
      return "bg-green-500 text-white"
    case "revoked":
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
          <TableHead>API Key</TableHead>
          <TableHead>Permissions</TableHead>
          <TableHead>Last Used</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="apiKey in apiKeys" :key="apiKey.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ apiKey.name }}</TableCell>
          <TableCell class="font-mono text-sm text-gray-800 dark:text-gray-200">
            {{ apiKey.key }}
            <Button variant="ghost" size="icon" @click="() => onCopy(apiKey.key)" class="ml-2 h-6 w-6">
              <Copy class="h-3 w-3 text-gray-500" />
            </Button>
          </TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ apiKey.permissions }}</TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ apiKey.lastUsed }}</TableCell>
          <TableCell>
            <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(apiKey.status))">
              {{ apiKey.status }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button v-if="apiKey.status === 'active'" variant="ghost" size="icon" @click="() => onRevoke(apiKey.id)" class="hover:bg-jumia-red/20">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


