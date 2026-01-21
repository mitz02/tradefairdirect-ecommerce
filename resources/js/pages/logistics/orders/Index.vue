<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Package, Truck, CheckCircle, Clock, MapPin } from 'lucide-vue-next'

const props = defineProps({
  orders: {
    type: Object,
    default: () => ({ data: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusColor = (status) => {
  const colors = {
    'new': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'accepted': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'picked_up': 'bg-purple-100 text-purple-800 dark:bg-purple-900/20 dark:text-purple-300',
    'in_transit': 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
    'near_delivery': 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/20 dark:text-cyan-300',
    'delivered': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'completed': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'cancelled': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'rejected': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300'
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Orders</h1>
          <p class="text-gray-600 dark:text-gray-400">View and manage your delivery orders</p>
        </div>
        <Button @click="router.visit('/logistics/orders/available')" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
          View Available Orders
        </Button>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex gap-4">
            <select
              v-model="filters.status"
              @change="router.visit(`/logistics/orders${filters.status ? '?status=' + filters.status : ''}`)"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="accepted">Accepted</option>
              <option value="picked_up">Picked Up</option>
              <option value="in_transit">In Transit</option>
              <option value="delivered">Delivered</option>
              <option value="completed">Completed</option>
            </select>
          </div>
        </CardContent>
      </Card>

      <!-- Orders List -->
      <div class="space-y-4">
        <Card v-for="order in orders.data" :key="order.id" class="hover:shadow-lg transition-shadow">
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ order.order_number }}</h3>
                  <span :class="['px-2 py-1 rounded text-xs font-medium', getStatusColor(order.status)]">
                    {{ order.status.replace('_', ' ') }}
                  </span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                  <div class="flex items-start gap-2">
                    <MapPin class="h-4 w-4 text-gray-500 mt-1" />
                    <div>
                      <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Pickup</p>
                      <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ order.pickup_location?.address_line_1 || 'N/A' }}
                      </p>
                    </div>
                  </div>
                  
                  <div class="flex items-start gap-2">
                    <MapPin class="h-4 w-4 text-gray-500 mt-1" />
                    <div>
                      <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Delivery</p>
                      <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ order.delivery_location?.address_line_1 || 'N/A' }}
                      </p>
                    </div>
                  </div>
                </div>

                <div class="mt-4 flex items-center gap-4">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Earnings</p>
                    <p class="text-lg font-bold text-[#F68B1E]">
                      {{ formatCurrency(order.logistics_earnings || order.negotiated_price || 0) }}
                    </p>
                  </div>
                  <div v-if="order.estimated_distance_km">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Distance</p>
                    <p class="text-sm font-semibold">{{ order.estimated_distance_km }} km</p>
                  </div>
                </div>
              </div>

              <Button
                @click="router.visit(`/logistics/orders/${order.id}`)"
                variant="outline"
                class="ml-4"
              >
                View Details
              </Button>
            </div>
          </CardContent>
        </Card>

        <Card v-if="orders.data.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <Package class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Orders Yet</h3>
            <p class="text-gray-500 dark:text-gray-400 mb-4">Start accepting orders to see them here!</p>
            <Button @click="router.visit('/logistics/orders/available')" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              View Available Orders
            </Button>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="orders.links && orders.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in orders.links"
            :key="link.label"
            @click="link.url ? router.visit(link.url) : null"
            :disabled="!link.url"
            variant="outline"
            :class="{ 'bg-[#F68B1E] text-white': link.active }"
            v-html="link.label"
          />
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

