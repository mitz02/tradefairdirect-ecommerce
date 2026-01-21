<script setup>
import Table from "@/components/ui/table.vue"
import TableBody from "@/components/ui/table-body.vue"
import TableCell from "@/components/ui/table-cell.vue"
import TableHead from "@/components/ui/table-head.vue"
import TableHeader from "@/components/ui/table-header.vue"
import TableRow from "@/components/ui/table-row.vue"
import Button from "@/components/ui/button.vue"
import { Trash2 } from 'lucide-vue-next'
import Badge from "@/components/ui/badge.vue"
import { toast } from "sonner"

const props = defineProps({
  accounts: {
    type: Array,
    required: true
  },
  onSetPrimary: {
    type: Function,
    required: true
  },
  onDelete: {
    type: Function,
    required: true
  }
})

const handleDelete = (id) => {
  if (window.confirm("Are you sure you want to delete this bank account?")) {
    props.onDelete(id)
    toast.success("Bank account deleted.")
  }
}
</script>

<template>
  <div class="rounded-lg border shadow-sm overflow-auto">
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Bank Name</TableHead>
          <TableHead>Account Number</TableHead>
          <TableHead>Account Holder</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="account in accounts" :key="account.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ account.bank_name }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ account.account_number }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">{{ account.account_name }}</TableCell>
          <TableCell>
            <Badge v-if="account.is_primary || account.is_default" class="bg-green-500 text-white shadow-sm">Primary</Badge>
            <Badge v-else variant="outline">Secondary</Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button v-if="!(account.is_primary || account.is_default)" variant="ghost" size="sm" @click="() => onSetPrimary(account.id)" class="hover:bg-[#F68B1E]/20 text-[#F68B1E]">
              Set Primary
            </Button>
            <Button variant="ghost" size="icon" @click="() => handleDelete(account.id)" class="hover:bg-red-500/20">
              <Trash2 class="h-4 w-4 text-red-500" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>


