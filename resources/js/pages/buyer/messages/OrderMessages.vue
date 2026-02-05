<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Send, Paperclip, ExternalLink } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  order: {
    type: Object,
    required: true
  },
  messages: {
    type: Array,
    default: () => []
  }
})

const message = ref('')
const attachments = ref([])
const processing = ref(false)
const fileInput = ref(null)

const openFileInput = () => {
  fileInput.value?.click()
}

const handleFileChange = (event) => {
  attachments.value = Array.from(event.target.files || [])
}

const submit = () => {
  const msg = (message.value || '').trim()
  if (!msg) return

  processing.value = true
  const formData = new FormData()
  formData.append('order_id', String(props.order.id))
  formData.append('message', msg)
  attachments.value.forEach((file) => formData.append('attachments[]', file))

  router.post('/buyer/messages', formData, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      message.value = ''
      attachments.value = []
      fileInput.value && (fileInput.value.value = '')
    },
    onFinish: () => {
      processing.value = false
    },
  })
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button variant="outline" @click="router.visit('/buyer/messages')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Messages
      </Button>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Messages -->
        <div class="lg:col-span-2">
          <Card class="h-[600px] flex flex-col">
            <CardHeader>
              <CardTitle>Order #{{ order.order_number }}</CardTitle>
              <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ order.vendor?.store_name || 'Vendor' }}
              </p>
            </CardHeader>
            <CardContent class="flex-1 overflow-y-auto space-y-4">
              <div
                v-for="message in messages"
                :key="message.id"
                :class="[
                  'flex',
                  message.sender_type === 'buyer' ? 'justify-end' : 'justify-start'
                ]"
              >
                <div
                  :class="[
                    'max-w-[70%] rounded-lg p-4',
                    message.sender_type === 'buyer'
                      ? 'bg-[#F68B1E] text-white'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white'
                  ]"
                >
                  <p>{{ message.message }}</p>
                  <div v-if="message.attachments && message.attachments.length > 0" class="mt-2 space-y-2">
                    <img
                      v-for="(attachment, index) in message.attachments"
                      :key="index"
                      :src="attachment"
                      alt="Attachment"
                      class="max-w-full h-auto rounded"
                    />
                  </div>
                  <p class="text-xs mt-2 opacity-75">
                    {{ new Date(message.created_at).toLocaleString() }}
                  </p>
                </div>
              </div>
            </CardContent>
            <CardContent class="border-t pt-4">
              <form @submit.prevent="submit" class="space-y-2">
                <div class="flex gap-2">
                  <Input
                    v-model="message"
                    placeholder="Type your message..."
                    class="flex-1"
                    required
                  />
                  <input
                    ref="fileInput"
                    type="file"
                    multiple
                    accept="image/*"
                    @change="handleFileChange"
                    class="hidden"
                  />
                  <Button type="button" variant="outline" @click="openFileInput">
                    <Paperclip class="h-4 w-4" />
                  </Button>
                  <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" :disabled="processing">
                    <Send class="h-4 w-4" />
                  </Button>
                </div>
                <div v-if="attachments.length > 0" class="flex gap-2 flex-wrap">
                  <span
                    v-for="(file, index) in attachments"
                    :key="index"
                    class="text-xs bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded"
                  >
                    {{ file.name }}
                  </span>
                </div>
                <div v-if="messages.find(m => m.whatsapp_fallback_url)" class="mt-2">
                  <a
                    :href="messages.find(m => m.whatsapp_fallback_url)?.whatsapp_fallback_url"
                    target="_blank"
                    class="text-sm text-[#F68B1E] hover:underline flex items-center gap-1"
                  >
                    <ExternalLink class="h-3 w-3" />
                    Continue on WhatsApp
                  </a>
                </div>
              </form>
            </CardContent>
          </Card>
        </div>

        <!-- Order Info -->
        <div>
          <Card>
            <CardHeader>
              <CardTitle>Order Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
              <div>
                <p class="text-gray-500 dark:text-gray-400">Order Number</p>
                <p class="font-semibold">{{ order.order_number }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Status</p>
                <p class="font-semibold">{{ order.status }}</p>
              </div>
              <div>
                <p class="text-gray-500 dark:text-gray-400">Vendor</p>
                <p class="font-semibold">{{ order.vendor?.store_name || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

