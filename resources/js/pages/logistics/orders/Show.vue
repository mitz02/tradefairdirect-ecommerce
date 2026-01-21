<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { MapPin, Package, Truck, CheckCircle, Clock, DollarSign, MessageSquare } from 'lucide-vue-next'

const props = defineProps({
  order: {
    type: Object,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const statusForm = useForm({
  status: props.order.status,
})

const updateStatus = () => {
  statusForm.post(`/logistics/orders/${props.order.id}/update-status`, {
    preserveScroll: true,
  })
}

const completeOrder = useForm({
  delivery_proof_image: null,
  delivery_notes: '',
})

const handleFileChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    completeOrder.delivery_proof_image = file
  }
}

const submitComplete = () => {
  completeOrder.post(`/logistics/orders/${props.order.id}/complete`, {
    preserveScroll: true,
    forceFormData: true,
  })
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <Button variant="outline" @click="router.visit('/logistics/orders')" class="mb-4">
          ← Back to Orders
        </Button>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Order Details</h1>
        <p class="text-gray-600 dark:text-gray-400">Order #{{ order.order_number }}</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Order Info -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Status Card -->
          <Card>
            <CardHeader>
              <CardTitle>Order Status</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-600 dark:text-gray-400">Current Status</span>
                  <span class="px-3 py-1 rounded-full text-sm font-medium bg-[#F68B1E] text-white">
                    {{ order.status.replace('_', ' ') }}
                  </span>
                </div>

                <div v-if="['accepted', 'picked_up', 'in_transit', 'near_delivery', 'delivered'].includes(order.status) && order.status !== 'completed'">
                  <div v-if="order.buyer_order?.payment_status !== 'paid'" class="mb-3 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg">
                    <p class="text-sm text-yellow-800 dark:text-yellow-200 font-medium">
                      <i class="bi bi-exclamation-triangle mr-2"></i>
                      Cannot update status. Buyer has not completed payment yet.
                    </p>
                  </div>
                  <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Update Status</label>
                  <select
                    v-model="statusForm.status"
                    :disabled="order.buyer_order?.payment_status !== 'paid'"
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <option value="picked">Picked</option>
                    <option value="in_transit">In Transit</option>
                    <option value="delivered">Delivered</option>
                    <option value="completed">Completed</option>
                  </select>
                  <Button
                    @click="updateStatus"
                    :disabled="statusForm.processing || order.buyer_order?.payment_status !== 'paid'"
                    class="mt-2 w-full bg-[#F68B1E] hover:bg-[#F68B1E]/90 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    Update Status
                  </Button>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Locations -->
          <Card>
            <CardHeader>
              <CardTitle>Locations</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <div class="flex items-start gap-2 mb-2">
                  <MapPin class="h-5 w-5 text-[#F68B1E] mt-1" />
                  <div class="flex-1">
                    <p class="font-semibold text-gray-900 dark:text-white">Pickup Location</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                      {{ order.pickup_location?.address_line_1 }}, {{ order.pickup_location?.city }}, {{ order.pickup_location?.state }}
                    </p>
                  </div>
                </div>
              </div>
              <div>
                <div class="flex items-start gap-2">
                  <MapPin class="h-5 w-5 text-green-600 mt-1" />
                  <div class="flex-1">
                    <p class="font-semibold text-gray-900 dark:text-white">Delivery Location</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                      {{ order.delivery_location?.address_line_1 }}, {{ order.delivery_location?.city }}, {{ order.delivery_location?.state }}
                    </p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Product Info -->
          <Card>
            <CardHeader>
              <CardTitle>Product Information</CardTitle>
            </CardHeader>
            <CardContent>
              <p class="text-gray-700 dark:text-gray-300 mb-4">{{ order.product_description || 'N/A' }}</p>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Estimated Weight</p>
                  <p class="font-semibold">{{ order.estimated_weight_kg || 'N/A' }} kg</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Distance</p>
                  <p class="font-semibold">{{ order.estimated_distance_km || 'N/A' }} km</p>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Earnings -->
          <Card>
            <CardHeader>
              <CardTitle>Earnings</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Negotiated Price</span>
                  <span class="font-semibold">{{ formatCurrency(order.negotiated_price) }}</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Platform Fee</span>
                  <span class="font-semibold">{{ formatCurrency(order.platform_fee) }}</span>
                </div>
                <div class="border-t pt-3 flex justify-between">
                  <span class="font-bold text-gray-900 dark:text-white">Your Earnings</span>
                  <span class="font-bold text-[#F68B1E] text-lg">{{ formatCurrency(order.logistics_earnings) }}</span>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Actions -->
          <Card>
            <CardHeader>
              <CardTitle>Quick Actions</CardTitle>
            </CardHeader>
            <CardContent class="space-y-2">
              <Button
                @click="router.visit(`/buyer/messages/order/${order.buyer_order_id}`)"
                variant="outline"
                class="w-full"
              >
                <MessageSquare class="h-4 w-4 mr-2" />
                Contact Buyer
              </Button>
              <Button
                @click="router.visit(`/logistics/disputes?order=${order.id}`)"
                variant="outline"
                class="w-full"
              >
                Report Issue
              </Button>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </LogisticsDashboardLayout>
</template>

