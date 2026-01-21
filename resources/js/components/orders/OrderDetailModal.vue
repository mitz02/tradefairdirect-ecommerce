<script setup>
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Separator from "@/components/ui/separator.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  onClose: {
    type: Function,
    required: true
  },
  order: {
    type: Object,
    default: null
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-jumia-orange text-white"
    case "shipped":
      return "bg-blue-500 text-white"
    case "delivered":
      return "bg-green-500 text-white"
    case "returned":
      return "bg-jumia-red text-white"
    default:
      return ""
  }
}
</script>

<template>
  <Dialog v-if="order" :open="isOpen" @update:open="onClose">
    <DialogContent class="sm:max-w-[600px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">Order Details #{{ order.id }}</DialogTitle>
        <DialogDescription>
          Information about order #{{ order.id }}
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="flex justify-between items-center">
          <span class="font-medium text-gray-700 dark:text-gray-300">Status:</span>
          <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(order.status))">
            {{ order.status }}
          </Badge>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Customer Info:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ order.customerName }}</p>
            <p class="text-gray-800 dark:text-gray-200">{{ order.customerEmail }}</p>
          </div>
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Shipping Address:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ order.shippingAddress }}</p>
          </div>
        </div>
        <Separator />
        <div>
          <p class="font-medium mb-2 text-gray-700 dark:text-gray-300">Items:</p>
          <div v-for="item in order.items" :key="item.id" class="flex justify-between text-sm py-1 text-gray-800 dark:text-gray-200">
            <span>{{ item.name }} (x{{ item.quantity }})</span>
            <span>${{ (item.quantity * item.price).toFixed(2) }}</span>
          </div>
        </div>
        <Separator />
        <div class="flex justify-between items-center text-lg font-bold text-gray-900 dark:text-gray-50">
          <span>Total:</span>
          <span>${{ order.total.toFixed(2) }}</span>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>


