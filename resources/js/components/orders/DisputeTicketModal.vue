<script setup>
import { ref, watch } from 'vue'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import Button from "@/components/ui/button.vue"
import Separator from "@/components/ui/separator.vue"
import Badge from "@/components/ui/badge.vue"
import { cn } from "@/lib/utils"
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true
  },
  onClose: {
    type: Function,
    required: true
  },
  ticket: {
    type: Object,
    default: null
  },
  onUpdateStatus: {
    type: Function,
    required: true
  },
  onUpdatePriority: {
    type: Function,
    required: true
  },
  onAddResponse: {
    type: Function,
    required: true
  }
})

const response = ref("")
const currentStatus = ref(props.ticket?.status || "open")
const currentPriority = ref(props.ticket?.priority || "medium")

watch(() => props.ticket, (ticket) => {
  if (ticket) {
    response.value = ""
    currentStatus.value = ticket.status
    currentPriority.value = ticket.priority
  }
}, { immediate: true })

const handleSendResponse = () => {
  if (response.value.trim()) {
    props.onAddResponse(props.ticket.id, response.value)
    response.value = ""
  }
}

const handleStatusChange = (value) => {
  currentStatus.value = value
  props.onUpdateStatus(props.ticket.id, value)
}

const handlePriorityChange = (value) => {
  currentPriority.value = value
  props.onUpdatePriority(props.ticket.id, value)
}
</script>

<template>
  <Dialog v-if="ticket" :open="isOpen" @update:open="onClose">
    <DialogContent class="sm:max-w-[700px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">
          {{ ticket.type === 'dispute' ? 'Dispute' : 'Support Ticket' }} #{{ ticket.id }}
        </DialogTitle>
        <DialogDescription>
          Subject: {{ ticket.subject }}
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Customer:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ ticket.customerName }}</p>
          </div>
          <div>
            <p class="font-medium text-gray-700 dark:text-gray-300">Last Update:</p>
            <p class="text-gray-800 dark:text-gray-200">{{ ticket.lastUpdate }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="grid gap-2">
            <Label for="ticket-status" class="text-gray-700 dark:text-gray-300">Status</Label>
            <Select :model-value="currentStatus" @update:model-value="handleStatusChange">
              <SelectTrigger id="ticket-status">
                <SelectValue placeholder="Select status" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="open">Open</SelectItem>
                <SelectItem value="in_progress">In Progress</SelectItem>
                <SelectItem value="resolved">Resolved</SelectItem>
                <SelectItem value="closed">Closed</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="grid gap-2">
            <Label for="ticket-priority" class="text-gray-700 dark:text-gray-300">Priority</Label>
            <Select :model-value="currentPriority" @update:model-value="handlePriorityChange">
              <SelectTrigger id="ticket-priority">
                <SelectValue placeholder="Select priority" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="low">Low</SelectItem>
                <SelectItem value="medium">Medium</SelectItem>
                <SelectItem value="high">High</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        <Separator />

        <div>
          <h4 class="font-semibold mb-2 text-gray-900 dark:text-gray-50">Conversation History (Mock)</h4>
          <div class="border rounded-md p-3 h-40 overflow-y-auto bg-gray-50 dark:bg-gray-800 text-sm text-gray-800 dark:text-gray-200">
            <p class="mb-2"><strong>Customer ({{ ticket.customerName }}, {{ ticket.lastUpdate }}):</strong> {{ ticket.subject }}</p>
            <p class="mb-2"><strong>You (2023-11-01):</strong> We are looking into this issue and will get back to you shortly.</p>
          </div>
        </div>

        <div class="grid gap-2">
          <Label for="response-textarea" class="text-gray-700 dark:text-gray-300">Your Response</Label>
          <Textarea
            id="response-textarea"
            v-model="response"
            :rows="4"
            placeholder="Type your response here..."
          />
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Close</Button>
        <Button @click="handleSendResponse" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          Send Response
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


