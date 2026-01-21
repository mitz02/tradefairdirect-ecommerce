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
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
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
  message: {
    type: Object,
    default: null
  },
  onMarkAsRead: {
    type: Function,
    required: true
  },
  onSendReply: {
    type: Function,
    required: true
  }
})

const replyContent = ref("")

watch(() => [props.message, props.isOpen], () => {
  if (props.message) {
    replyContent.value = ""
    if (!props.message.is_read) {
      props.onMarkAsRead(props.message.id)
    }
  }
})

const handleSendReply = () => {
  if (replyContent.value.trim()) {
    props.onSendReply(props.message.id, replyContent.value)
    replyContent.value = ""
  }
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent v-if="message" class="sm:max-w-[700px] shadow-lg">
      <DialogHeader>
        <DialogTitle class="text-gray-900 dark:text-gray-50">Message from {{ message.buyer?.name || 'Buyer' }}</DialogTitle>
        <DialogDescription>
          Reply to this buyer's message
        </DialogDescription>
      </DialogHeader>
      <div class="grid gap-4 py-4">
        <div class="border rounded-md p-4 bg-gray-50 dark:bg-gray-800">
          <div class="mb-3">
            <p class="font-semibold text-gray-900 dark:text-gray-50 mb-1">From: {{ message.buyer?.name || 'Unknown Buyer' }}</p>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">Subject: {{ message.subject }}</p>
            <p class="text-sm text-gray-500 dark:text-gray-500">
              {{ new Date(message.created_at).toLocaleString() }}
            </p>
          </div>
          <div class="border-t pt-3">
            <p class="text-gray-800 dark:text-gray-200 whitespace-pre-wrap">{{ message.message }}</p>
          </div>
        </div>

        <Separator />

        <div class="grid gap-2">
          <Label for="reply-textarea" class="text-gray-700 dark:text-gray-300">Your Reply</Label>
          <Textarea
            id="reply-textarea"
            v-model="replyContent"
            :rows="4"
            placeholder="Type your reply here..."
          />
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Close</Button>
        <Button @click="handleSendReply" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          Send Reply
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


