<script setup>
import { ref, watch } from 'vue'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Button from "@/components/ui/button.vue"
import Separator from "@/components/ui/separator.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Textarea from "@/components/ui/textarea.vue"

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  onClose: {
    type: Function,
    required: true
  },
  request: {
    type: Object,
    default: null
  },
  onProcessRefund: {
    type: Function,
    required: true
  },
  onApprove: {
    type: Function,
    required: true
  },
  onReject: {
    type: Function,
    required: true
  }
})

const getStatusBadgeClass = (status) => {
  switch (status) {
    case "pending":
      return "bg-jumia-orange text-white"
    case "approved":
      return "bg-blue-500 text-white"
    case "rejected":
      return "bg-jumia-red text-white"
    case "refunded":
      return "bg-green-500 text-white"
    default:
      return ""
  }
}

const refundAmount = ref(0)
const refundNotes = ref("")

watch(() => props.request, () => {
  if (props.request) {
    refundAmount.value = props.request.amount
    refundNotes.value = ""
  }
})

const handleRefund = () => {
  if (refundAmount.value <= 0 || refundAmount.value > props.request.amount) {
    return
  }
  props.onProcessRefund(props.request.id, refundAmount.value, refundNotes.value)
  props.onClose()
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent v-if="request" class="sm:max-w-[600px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">Return Request #{{ request.id }}</DialogTitle>
        <DialogDescription>
          Details for return request from {{ request.customerName }} for Order #{{ request.orderId }}.
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="flex justify-between items-center">
          <span class="font-medium text-gray-700 dark:text-gray-300">Status:</span>
          <Badge :class="cn('capitalize shadow-sm', getStatusBadgeClass(request.status))">
            {{ request.status }}
          </Badge>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Customer:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ request.customerName }}</p>
          </div>
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Request Date:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ request.requestDate }}</p>
          </div>
        </div>
        <div>
          <p class="font-medium text-gray-700 dark:text-gray-300">Reason for Return:</p>
          <p class="text-gray-800 dark:text-gray-200">{{ request.reason }}</p>
        </div>
        <div class="flex justify-between items-center text-lg font-bold text-gray-900 dark:text-gray-50">
          <span>Requested Refund Amount:</span>
          <span>${{ request.amount.toFixed(2) }}</span>
        </div>

        <template v-if="request.status === 'approved'">
          <Separator />
          <h4 class="font-semibold text-gray-900 dark:text-gray-50">Process Refund</h4>
          <div class="grid gap-2">
            <Label for="refund-amount" class="text-gray-700 dark:text-gray-300">Refund Amount</Label>
            <Input
              id="refund-amount"
              type="number"
              v-model.number="refundAmount"
              :max="request.amount"
              min="0"
            />
          </div>
          <div class="grid gap-2">
            <Label for="refund-notes" class="text-gray-700 dark:text-gray-300">Notes (Optional)</Label>
            <Textarea
              id="refund-notes"
              v-model="refundNotes"
              :rows="3"
              placeholder="Add internal notes about the refund process."
            />
          </div>
        </template>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Cancel</Button>
        <template v-if="request.status === 'pending'">
          <Button variant="destructive" @click="() => onReject(request.id)" class="shadow-md">Reject</Button>
          <Button @click="() => onApprove(request.id)" class="bg-blue-500 hover:bg-blue-600 text-white shadow-md">Approve</Button>
        </template>
        <Button v-if="request.status === 'approved'" @click="handleRefund" class="bg-green-500 hover:bg-green-600 text-white shadow-md">Process Refund</Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


