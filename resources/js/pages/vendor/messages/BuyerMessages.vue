<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import { MessageSquare, Search, CheckCheck } from 'lucide-vue-next'

const props = defineProps({
  conversations: {
    type: Array,
    default: () => []
  }
})

const searchQuery = ref('')

const filteredConversations = computed(() => {
  if (!searchQuery.value.trim()) {
    return props.conversations
  }
  const query = searchQuery.value.toLowerCase()
  return props.conversations.filter(conv => {
    const buyerName = conv.buyer?.name?.toLowerCase() || ''
    const buyerEmail = conv.buyer?.email?.toLowerCase() || ''
    const lastMessage = conv.lastMessage?.message?.toLowerCase() || ''
    return buyerName.includes(query) || buyerEmail.includes(query) || lastMessage.includes(query)
  })
})

const formatTime = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  const now = new Date()
  const diff = now - date
  const minutes = Math.floor(diff / 60000)
  const hours = Math.floor(diff / 3600000)
  const days = Math.floor(diff / 86400000)

  if (minutes < 1) return 'Just now'
  if (minutes < 60) return `${minutes}m`
  if (hours < 24) return `${hours}h`
  if (days < 7) return `${days}d`
  
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

const truncateMessage = (message, maxLength = 50) => {
  if (!message) return ''
  return message.length > maxLength ? message.substring(0, maxLength) + '...' : message
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex flex-col bg-gray-100 dark:bg-gray-900" style="height: calc(100vh - 60px); margin-top: 60px;">
      <!-- Header -->
      <div class="bg-white dark:bg-gray-800 border-b shadow-sm px-6 py-4 flex-shrink-0">
        <div class="mb-4">
          <h1 class="text-xl font-semibold text-white mb-1">Messages</h1>
        </div>
        
        <!-- Search Bar -->
        <div class="relative">
          <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-white/70" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search conversations..."
            class="w-full pl-10 pr-4 py-2 bg-white/20 backdrop-blur-sm border border-white/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-white/50 text-white placeholder-white/70"
          />
        </div>
      </div>

      <!-- Conversations List -->
      <div class="flex-1 overflow-y-auto bg-white dark:bg-gray-800">
        <div v-if="filteredConversations.length > 0" class="divide-y divide-gray-200 dark:divide-gray-700">
          <div
            v-for="conversation in filteredConversations"
            :key="conversation.buyer?.id"
            class="flex items-center gap-4 px-6 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors"
            @click="router.visit(`/vendor/messages/buyer/${conversation.buyer?.id}`)"
          >
            <!-- Avatar -->
            <div class="h-12 w-12 rounded-full bg-gradient-to-br from-[#F68B1E] to-[#F68B1E]/80 flex items-center justify-center text-white font-semibold flex-shrink-0">
              {{ conversation.buyer?.name?.charAt(0).toUpperCase() || 'B' }}
            </div>

            <!-- Conversation Info -->
            <div class="flex-1 min-w-0">
              <div class="flex items-center justify-between mb-1">
                <h3 class="font-semibold text-gray-900 dark:text-white truncate">
                  {{ conversation.buyer?.name || 'Buyer' }}
                </h3>
                <span class="text-xs text-gray-500 dark:text-gray-400 flex-shrink-0 ml-2">
                  {{ formatTime(conversation.lastMessage?.created_at) }}
                </span>
              </div>
              <div class="flex items-center justify-between">
                <p class="text-sm text-gray-600 dark:text-gray-400 truncate">
                  <CheckCheck
                    v-if="conversation.lastMessage?.sender_type === 'buyer' && conversation.lastMessage?.is_read"
                    class="h-3 w-3 inline mr-1 text-[#F68B1E]"
                  />
                  {{ truncateMessage(conversation.lastMessage?.message) || 'No messages yet' }}
                </p>
                <span
                  v-if="conversation.unreadCount > 0"
                  class="bg-[#F68B1E] text-white text-xs font-semibold rounded-full h-5 w-5 flex items-center justify-center flex-shrink-0 ml-2"
                >
                  {{ conversation.unreadCount > 9 ? '9+' : conversation.unreadCount }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="flex flex-col items-center justify-center h-full py-12">
          <MessageSquare class="h-16 w-16 text-gray-400 mb-4" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">
            {{ searchQuery ? 'No conversations found' : 'No Messages' }}
          </h3>
          <p class="text-gray-500 dark:text-gray-400 text-center max-w-sm">
            {{ searchQuery ? 'Try adjusting your search terms' : 'You don\'t have any messages from buyers yet.' }}
          </p>
        </div>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

<style scoped>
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


