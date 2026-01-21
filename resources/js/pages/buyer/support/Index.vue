<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { HelpCircle, AlertTriangle, Package } from 'lucide-vue-next'

const props = defineProps({
  recentOrders: {
    type: Array,
    default: () => []
  }
})
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Support & Disputes</h1>
        <p class="text-gray-600 dark:text-gray-400">Get help or submit a dispute for your orders</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <Card class="hover:shadow-lg transition-shadow cursor-pointer" @click="router.visit('/buyer/support/disputes')">
          <CardContent class="pt-6 text-center">
            <AlertTriangle class="h-12 w-12 mx-auto mb-4 text-[#F68B1E]" />
            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Submit a Dispute</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Report issues with your orders</p>
          </CardContent>
        </Card>
        <Card class="hover:shadow-lg transition-shadow cursor-pointer">
          <CardContent class="pt-6 text-center">
            <HelpCircle class="h-12 w-12 mx-auto mb-4 text-[#F68B1E]" />
            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Help Center</h3>
            <p class="text-sm text-gray-600 dark:text-gray-400">Find answers to common questions</p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Recent Orders (For Disputes)</CardTitle>
        </CardHeader>
        <CardContent>
          <div v-if="recentOrders.length > 0" class="space-y-4">
            <div
              v-for="order in recentOrders"
              :key="order.id"
              class="flex justify-between items-center p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800"
            >
              <div>
                <p class="font-semibold text-gray-900 dark:text-white">Order #{{ order.order_number }}</p>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ order.status }}</p>
              </div>
              <Button
                variant="outline"
                @click="router.visit(`/buyer/support/disputes?order_id=${order.id}`)"
              >
                Create Dispute
              </Button>
            </div>
          </div>
          <div v-else class="text-center py-12">
            <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <p class="text-gray-500 dark:text-gray-400">No recent orders available for disputes</p>
          </div>
        </CardContent>
      </Card>
    </div>
  </BuyerDashboardLayout>
</template>

