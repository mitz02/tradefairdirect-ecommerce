<script setup>
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Send, Paperclip, User, Image as ImageIcon, Check, CheckCheck } from 'lucide-vue-next'
import { ref, computed, onMounted, nextTick, watch } from 'vue'

const props = defineProps({
  buyer: {
    type: Object,
    required: true
  },
  messages: {
    type: Array,
    default: () => []
  }
})

const form = useForm({
  message: '',
  buyer_id: props.buyer.id,
  attachments: [],
})

const fileInput = ref(null)
const messagesContainer = ref(null)
const isTyping = ref(false)

// Reverse messages to show newest at bottom
const sortedMessages = computed(() => {
  return [...props.messages].reverse()
})

// Scroll to bottom when messages change
const scrollToBottom = () => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
    }
  })
}

onMounted(() => {
  scrollToBottom()
})

// Watch for new messages
watch(() => props.messages.length, () => {
  scrollToBottom()
})

const openFileInput = () => {
  fileInput.value?.click()
}

const handleFileChange = (event) => {
  const files = Array.from(event.target.files)
  form.attachments = files
}

const formatTime = (dateString) => {
  const date = new Date(dateString)
  const now = new Date()
  const diff = now - date
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes}m ago`
  if (hours < 24) return `${hours}h ago`
  if (days < 7) return `${days}d ago`
  
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}

const formatDate = (dateString) => {
  const date = new Date(dateString)
  const today = new Date()
  const yesterday = new Date(today)
  yesterday.setDate(yesterday.getDate() - 1)

  if (date.toDateString() === today.toDateString()) {
    return 'Today'
  } else if (date.toDateString() === yesterday.toDateString()) {
    return 'Yesterday'
  } else {
    return date.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' })
  }
}

const shouldShowDateSeparator = (currentMessage, previousMessage) => {
  if (!previousMessage) return true
  const currentDate = new Date(currentMessage.created_at).toDateString()
  const previousDate = new Date(previousMessage.created_at).toDateString()
  return currentDate !== previousDate
}

const submit = () => {
  if (!form.message.trim() && form.attachments.length === 0) return

  isTyping.value = true
  
  form.post('/vendor/messages', {
    data: {
      buyer_id: props.buyer.id,
      message: form.message,
      attachments: form.attachments,
    },
    forceFormData: true,
    preserveScroll: false,
    onSuccess: () => {
      form.reset()
      form.buyer_id = props.buyer.id
      form.attachments = []
      isTyping.value = false
      scrollToBottom()
    },
    onError: () => {
      isTyping.value = false
    }
  })
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex flex-col bg-gray-100 dark:bg-gray-900 fixed left-0 right-0 lg:left-[280px] lg:w-[calc(100%-280px)]" style="top: 64px; bottom: 0; height: calc(100vh - 64px);">
      <!-- Chat Header - Immediately after navbar with no space -->
      <div class="bg-[#F68B1E] dark:bg-[#F68B1E]/90 text-white border-b shadow-sm px-4 py-3 flex items-center justify-between flex-shrink-0 z-10">
        <div class="flex items-center gap-3">
          <button
            @click="router.visit('/vendor/messages/buyer-messages')"
            class="p-2 hover:bg-white/20 rounded-full transition-colors"
          >
            <ArrowLeft class="h-5 w-5 text-white" />
          </button>
          <div class="h-10 w-10 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center text-white font-semibold border-2 border-white/30">
            {{ buyer.name?.charAt(0).toUpperCase() || 'B' }}
          </div>
          <div>
            <h2 class="font-semibold text-white">{{ buyer.name || 'Buyer' }}</h2>
            <p class="text-xs text-white/80">{{ buyer.email || 'N/A' }}</p>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <button class="p-2 hover:bg-white/20 rounded-full transition-colors">
            <User class="h-5 w-5 text-white" />
          </button>
        </div>
      </div>

      <!-- Messages Area -->
      <div
        ref="messagesContainer"
        class="chat-pattern-bg flex-1 overflow-y-auto px-4 py-6 bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800"
        style="min-height: 0;"
      >
        <div class="max-w-4xl mx-auto space-y-1">
          <template v-for="(message, index) in sortedMessages" :key="message.id">
            <!-- Date Separator -->
            <div
              v-if="shouldShowDateSeparator(message, sortedMessages[index + 1])"
              class="flex justify-center my-4"
            >
              <span class="bg-white dark:bg-gray-800 px-3 py-1 rounded-full text-xs text-gray-500 dark:text-gray-400 shadow-sm">
                {{ formatDate(message.created_at) }}
              </span>
            </div>

            <!-- Message Bubble -->
            <div
              :class="[
                'flex items-end gap-2 mb-1',
                message.sender_type === 'vendor' ? 'justify-end' : 'justify-start'
              ]"
            >
              <!-- Avatar (only for buyer messages) -->
              <div
                v-if="message.sender_type === 'buyer'"
                class="h-8 w-8 rounded-full bg-gradient-to-br from-[#F68B1E] to-[#F68B1E]/80 flex items-center justify-center text-white text-xs font-semibold flex-shrink-0"
              >
                {{ buyer.name?.charAt(0).toUpperCase() || 'B' }}
              </div>

              <!-- Message Content -->
              <div
                :class="[
                  'flex flex-col max-w-[70%] md:max-w-[60%]',
                  message.sender_type === 'vendor' ? 'items-end' : 'items-start'
                ]"
              >
                <div
                  :class="[
                    'rounded-2xl px-4 py-2 shadow-sm',
                    message.sender_type === 'vendor'
                      ? 'bg-[#F68B1E] dark:bg-[#F68B1E]/90 text-white rounded-tr-sm'
                      : 'bg-white dark:bg-gray-800 rounded-tl-sm'
                  ]"
                >
                  <!-- Message Text -->
                  <p
                    :class="[
                      'text-sm whitespace-pre-wrap break-words',
                      message.sender_type === 'vendor'
                        ? 'text-white'
                        : 'text-gray-800 dark:text-gray-100'
                    ]"
                  >
                    {{ message.message }}
                  </p>

                  <!-- Attachments -->
                  <div v-if="message.attachments && message.attachments.length > 0" class="mt-2 space-y-2">
                    <div
                      v-for="(attachment, attIndex) in message.attachments"
                      :key="attIndex"
                      class="rounded-lg overflow-hidden"
                    >
                      <img
                        :src="attachment"
                        alt="Attachment"
                        class="max-w-full h-auto rounded-lg cursor-pointer hover:opacity-90 transition-opacity"
                        @click="window.open(attachment, '_blank')"
                      />
                    </div>
                  </div>

                  <!-- Message Footer -->
                  <div
                    :class="[
                      'flex items-center gap-1 mt-1',
                      message.sender_type === 'vendor' ? 'justify-end' : 'justify-start'
                    ]"
                  >
                    <span :class="[
                      'text-[10px]',
                      message.sender_type === 'vendor' ? 'text-white/70' : 'text-gray-500 dark:text-gray-400'
                    ]">
                      {{ formatTime(message.created_at) }}
                    </span>
                    <CheckCheck
                      v-if="message.sender_type === 'vendor'"
                      :class="[
                        'h-3 w-3',
                        message.is_read ? 'text-white' : 'text-white/50'
                      ]"
                    />
                  </div>
                </div>
              </div>

              <!-- Avatar (only for vendor messages) -->
              <div
                v-if="message.sender_type === 'vendor'"
                class="h-8 w-8 rounded-full bg-gradient-to-br from-[#F68B1E] to-[#F68B1E]/80 flex items-center justify-center text-white text-xs font-semibold flex-shrink-0"
              >
                V
              </div>
            </div>
          </template>

          <!-- Typing Indicator -->
          <div v-if="isTyping" class="flex justify-end mb-1">
            <div class="flex items-end gap-2">
              <div class="bg-[#F68B1E] dark:bg-[#F68B1E]/90 rounded-2xl rounded-tr-sm px-4 py-2 shadow-sm">
                <div class="flex gap-1">
                  <span class="w-2 h-2 bg-white/70 rounded-full animate-bounce" style="animation-delay: 0s"></span>
                  <span class="w-2 h-2 bg-white/70 rounded-full animate-bounce" style="animation-delay: 0.2s"></span>
                  <span class="w-2 h-2 bg-white/70 rounded-full animate-bounce" style="animation-delay: 0.4s"></span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Input Area - Fixed at bottom -->
      <div class="bg-white dark:bg-gray-800 border-t px-4 py-3 flex-shrink-0 shadow-lg">
        <form @submit.prevent="submit" class="flex items-end gap-2">
          <button
            type="button"
            @click="openFileInput"
            class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition-colors flex-shrink-0"
          >
            <Paperclip class="h-5 w-5 text-gray-600 dark:text-gray-300" />
          </button>
          <input
            ref="fileInput"
            type="file"
            multiple
            accept="image/*"
            @change="handleFileChange"
            class="hidden"
          />
          <div class="flex-1 relative">
            <textarea
              v-model="form.message"
              placeholder="Type a message..."
              rows="1"
              class="w-full px-4 py-2 pr-10 border border-gray-300 dark:border-gray-600 rounded-full focus:outline-none focus:ring-2 focus:ring-orange-500 dark:bg-gray-700 dark:text-white resize-none max-h-32 overflow-y-auto"
              @keydown.enter.exact.prevent="submit"
              @keydown.enter.shift.exact="form.message += '\n'"
            ></textarea>
          </div>
          <button
            type="submit"
            :disabled="form.processing || (!form.message.trim() && form.attachments.length === 0)"
            class="p-2 bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white rounded-full transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex-shrink-0"
          >
            <Send class="h-5 w-5" />
          </button>
        </form>
        
        <!-- Selected Files Preview -->
        <div v-if="form.attachments.length > 0" class="flex gap-2 mt-2 flex-wrap">
          <div
            v-for="(file, index) in form.attachments"
            :key="index"
            class="relative group"
          >
            <img
              v-if="file instanceof File"
              :src="URL.createObjectURL(file)"
              :alt="file.name"
              class="h-16 w-16 object-cover rounded-lg border border-gray-300 dark:border-gray-600"
            />
            <button
              @click="form.attachments.splice(index, 1)"
              class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"
            >
              <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

<style scoped>
.chat-pattern-bg {
  background-image: url('data:image/svg+xml,%3Csvg width=\"60\" height=\"60\" viewBox=\"0 0 60 60\" xmlns=\"http://www.w3.org/2000/svg\"%3E%3Cg fill=\"none\" fill-rule=\"evenodd\"%3E%3Cg fill=\"%239C92AC\" fill-opacity=\"0.03\"%3E%3Cpath d=\"M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');
}

/* Custom scrollbar */
.overflow-y-auto::-webkit-scrollbar {
  width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
  background: transparent;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
  background: #cbd5e0;
  border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
  background: #a0aec0;
}
</style>
