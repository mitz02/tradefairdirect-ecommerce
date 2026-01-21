<script setup>
import { ref, watch } from 'vue'
import Dialog from "@/components/ui/dialog.vue"
import DialogContent from "@/components/ui/dialog-content.vue"
import DialogDescription from "@/components/ui/dialog-description.vue"
import DialogFooter from "@/components/ui/dialog-footer.vue"
import DialogHeader from "@/components/ui/dialog-header.vue"
import DialogTitle from "@/components/ui/dialog-title.vue"
import Button from "@/components/ui/button.vue"
import Textarea from "@/components/ui/textarea.vue"
import Label from "@/components/ui/label.vue"
import Separator from "@/components/ui/separator.vue"
import { Star } from 'lucide-vue-next'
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
  review: {
    type: Object,
    default: null
  },
  onSaveResponse: {
    type: Function,
    required: true
  }
})

const responseText = ref("")

watch(() => [props.review, props.isOpen], () => {
  if (props.review) {
    responseText.value = props.review.response || ""
  }
})

const handleSave = () => {
  if (responseText.value.trim()) {
    props.onSaveResponse(props.review.id, responseText.value)
    props.onClose()
  }
}

const renderStars = (rating) => {
  return Array.from({ length: 5 }, (_, i) => i).map(i => ({
    filled: i < rating
  }))
}
</script>

<template>
  <Dialog :open="isOpen" @update:open="onClose">
    <DialogContent class="sm:max-w-[600px] shadow-lg">
      <DialogHeader v-if="review">
        <DialogTitle class="text-gray-900 dark:text-gray-50">Respond to Review</DialogTitle>
        <DialogDescription>
          Reply to {{ review.reviewerName }}'s review for "{{ review.productName }}".
        </DialogDescription>
      </DialogHeader>
      <div v-if="review" class="grid gap-4 py-4">
        <div class="p-3 border rounded-md bg-gray-50 dark:bg-gray-800">
          <p class="font-semibold text-gray-900 dark:text-gray-50">{{ review.reviewerName }} on {{ review.date }}</p>
          <div class="flex items-center gap-2 mb-2">
            <div class="flex items-center">
              <Star
                v-for="(_, i) in renderStars(review.rating)"
                :key="i"
                :class="cn(
                  'h-4 w-4',
                  i < review.rating ? 'text-jumia-yellow fill-jumia-yellow' : 'text-gray-300 dark:text-gray-600'
                )"
              />
            </div>
            <span class="text-sm text-muted-foreground">{{ review.rating }} out of 5 stars</span>
          </div>
          <p class="text-gray-800 dark:text-gray-200">{{ review.comment }}</p>
        </div>

        <Separator />

        <div class="grid gap-2">
          <Label for="response-text" class="text-gray-700 dark:text-gray-300">Your Response</Label>
          <Textarea
            id="response-text"
            v-model="responseText"
            :rows="5"
            placeholder="Type your response here..."
          />
        </div>
      </div>
      <DialogFooter>
        <Button variant="outline" @click="onClose">Cancel</Button>
        <Button @click="handleSave" class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md">
          Save Response
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>


