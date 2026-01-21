<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import { router } from '@inertiajs/vue3'
import { MessageSquare, Package, Clock, Store } from 'lucide-vue-next'

const props = defineProps({
  ordersWithMessages: {
    type: Array,
    default: () => []
  },
  vendorConversations: {
    type: Array,
    default: () => []
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount)
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Messenger</h1>
        <p class="text-gray-600 dark:text-gray-400">Communicate with vendors and logistics providers</p>
      </div>

      <!-- Vendor Conversations -->
      <div v-if="vendorConversations.length > 0" class="mb-8">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Vendor Conversations</h2>
        <div class="space-y-4">
          <Card
            v-for="conversation in vendorConversations"
            :key="conversation.vendor?.id"
            class="hover:shadow-lg transition-shadow cursor-pointer"
            @click="router.visit(`/buyer/messages/vendor/${conversation.vendor?.id}`)"
          >
            <CardContent class="pt-6">
              <div class="flex justify-between items-start">
                <div class="flex-1">
                  <div class="flex items-center gap-4 mb-2">
                    <Store class="h-5 w-5 text-[#F68B1E]" />
                    <div>
                      <p class="font-semibold text-gray-900 dark:text-white">
                        {{ conversation.vendor?.store_name || 'Vendor' }}
                      </p>
                      <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ conversation.vendor?.user?.name || 'N/A' }}
                      </p>
                    </div>
                  </div>
                  <p v-if="conversation.lastMessage" class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                    {{ conversation.lastMessage.message }}
                  </p>
                  <p v-if="conversation.lastMessage" class="text-xs text-gray-500 dark:text-gray-500 mt-2">
                    {{ new Date(conversation.lastMessage.created_at).toLocaleString() }}
                  </p>
                </div>
                <MessageSquare class="h-5 w-5 text-[#F68B1E]" />
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Order Messages -->
      <div v-if="ordersWithMessages.length > 0">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Order Messages</h2>
        <div class="space-y-4">
          <Card
            v-for="order in ordersWithMessages"
            :key="order.id"
            class="hover:shadow-lg transition-shadow cursor-pointer"
            @click="router.visit(`/buyer/messages/order/${order.id}`)"
          >
            <CardContent class="pt-6">
              <div class="flex justify-between items-start">
                <div class="flex-1">
                  <div class="flex items-center gap-4 mb-2">
                    <Package class="h-5 w-5 text-[#F68B1E]" />
                    <div>
                      <p class="font-semibold text-gray-900 dark:text-white">Order #{{ order.order_number }}</p>
                      <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ order.vendor?.store_name || 'Vendor' }}
                      </p>
                    </div>
                  </div>
                  <p v-if="order.messages && order.messages.length > 0" class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                    {{ order.messages[0].message }}
                  </p>
                  <p class="text-xs text-gray-500 dark:text-gray-500 mt-2">
                    {{ new Date(order.messages?.[0]?.created_at || order.created_at).toLocaleString() }}
                  </p>
                </div>
                <MessageSquare class="h-5 w-5 text-[#F68B1E]" />
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <Card v-if="ordersWithMessages.length === 0 && vendorConversations.length === 0">
        <CardContent class="pt-12 pb-12 text-center">
          <MessageSquare class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Messages</h3>
          <p class="text-gray-500 dark:text-gray-400">You don't have any messages yet.</p>
        </CardContent>
      </Card>
    </div>
  </BuyerDashboardLayout>
</template>

