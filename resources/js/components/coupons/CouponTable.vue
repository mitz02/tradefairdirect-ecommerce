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
  coupons: {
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
          <TableHead>Code</TableHead>
          <TableHead>Type</TableHead>
          <TableHead>Value</TableHead>
          <TableHead>Expires</TableHead>
          <TableHead>Status</TableHead>
          <TableHead class="text-right">Actions</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        <TableRow v-for="coupon in coupons" :key="coupon.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
          <TableCell class="font-medium text-gray-900 dark:text-gray-50">{{ coupon.code }}</TableCell>
          <TableCell class="capitalize text-gray-800 dark:text-gray-200">{{ coupon.discount_type || coupon.discountType }}</TableCell>
          <TableCell class="text-gray-800 dark:text-gray-200">
            {{ (coupon.discount_type || coupon.discountType) === 'percentage' 
              ? `${coupon.value}%` 
              : `₦${parseFloat(coupon.value || 0).toFixed(2)}` }}
          </TableCell>
          <TableCell class="text-gray-700 dark:text-gray-300">{{ coupon.expires_at ? new Date(coupon.expires_at).toLocaleDateString() : (coupon.expirationDate || 'N/A') }}</TableCell>
          <TableCell>
            <Badge :class="cn((coupon.is_active !== undefined ? coupon.is_active : coupon.isActive) ? 'bg-green-500' : 'bg-gray-500', 'text-white shadow-sm')">
              {{ (coupon.is_active !== undefined ? coupon.is_active : coupon.isActive) ? 'Active' : 'Inactive' }}
            </Badge>
          </TableCell>
          <TableCell class="text-right">
            <Button variant="ghost" size="icon" @click="() => onEdit(coupon)" class="hover:bg-jumia-yellow/20">
              <Edit class="h-4 w-4 text-gray-600 hover:text-jumia-yellow" />
            </Button>
            <Button variant="ghost" size="icon" @click="() => onDelete(coupon.id)" class="hover:bg-jumia-red/20">
              <Trash2 class="h-4 w-4 text-jumia-red" />
            </Button>
          </TableCell>
        </TableRow>
      </TableBody>
    </Table>
  </div>
</template>

