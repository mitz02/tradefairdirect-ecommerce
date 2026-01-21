<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-8">
        <div>
          <Button variant="outline" @click="router.visit('/vendor/orders')" class="mb-4">
            <ArrowLeft class="mr-2 h-4" />
            Back to Orders
          </Button>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Order #{{ order.order_number }}</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Order Details</p>
        </div>
        <div class="flex gap-2 items-center">
          <Select 
            v-model="statusForm.status" 
            @update:model-value="updateStatus"
            :disabled="order.payment_status !== 'paid'"
          >
            <SelectTrigger class="w-40" :class="{ 'opacity-50 cursor-not-allowed': order.payment_status !== 'paid' }">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value="pending">Pending</SelectItem>
              <SelectItem value="processing">Processing</SelectItem>
              <SelectItem value="picked">Picked</SelectItem>
              <SelectItem value="cancelled">Cancelled</SelectItem>
            </SelectContent>
          </Select>
          <div v-if="order.payment_status !== 'paid'" class="text-xs text-yellow-600 dark:text-yellow-400 font-medium">
            Payment pending
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Order Items -->
          <Card>
            <CardHeader>
              <CardTitle>Order Items</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div 
                  v-for="item in order.items || []" 
                  :key="item.id"
                  class="flex items-start gap-4 p-4 border rounded-lg"
                >
                  <div class="w-20 h-20 rounded-lg overflow-hidden border">
                    <img 
                      v-if="item.product?.images && item.product.images.length > 0"
                      :src="Array.isArray(item.product.images) ? item.product.images[0] : item.product.images"
                      :alt="item.product_name"
                      class="w-full h-full object-cover"
                    />
                    <div v-else class="w-full h-full bg-gray-100 flex items-center justify-center">
                      <span class="text-gray-400 text-xs">No Image</span>
                    </div>
                  </div>
                  <div class="flex-1">
                    <h3 class="font-semibold">{{ item.product_name || item.product?.name }}</h3>
                    <p v-if="item.variation" class="text-sm text-gray-600 dark:text-gray-400">
                      Variation: {{ Object.values(item.variation?.attributes || {}).join(', ') }}
                    </p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Quantity: {{ item.quantity }}</p>
                    <p class="text-sm font-medium">Price: ${{ parseFloat(item.price || 0).toFixed(2) }}</p>
                  </div>
                  <div class="text-right">
                    <p class="font-semibold">${{ parseFloat((item.price || 0) * (item.quantity || 1)).toFixed(2) }}</p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Shipping Information -->
          <Card>
            <CardHeader>
              <CardTitle>Shipping Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="order.shipping_address" class="space-y-2">
                <p class="font-medium">{{ order.shipping_address.name || order.buyer?.name }}</p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address.address }}</p>
                <p class="text-gray-600 dark:text-gray-400">
                  {{ order.shipping_address.city }}, {{ order.shipping_address.state }} {{ order.shipping_address.postal_code }}
                </p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address.country }}</p>
                <p v-if="order.shipping_address.phone" class="text-gray-600 dark:text-gray-400">Phone: {{ order.shipping_address.phone }}</p>
              </div>
              <div v-if="order.tracking_number" class="mt-4">
                <Label>Tracking Number</Label>
                <p class="font-mono text-lg">{{ order.tracking_number }}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Order Summary -->
          <Card>
            <CardHeader>
              <CardTitle>Order Summary</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                <span class="font-medium">${{ parseFloat(order.subtotal || 0).toFixed(2) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Tax</span>
                <span class="font-medium">${{ parseFloat(order.tax || 0).toFixed(2) }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                <span class="font-medium">${{ parseFloat(order.shipping_cost || 0).toFixed(2) }}</span>
              </div>
              <div v-if="order.discount > 0" class="flex justify-between text-green-600">
                <span>Discount</span>
                <span>-${{ parseFloat(order.discount || 0).toFixed(2) }}</span>
              </div>
              <Separator />
              <div class="flex justify-between text-lg font-bold">
                <span>Total</span>
                <span>${{ parseFloat(order.total || 0).toFixed(2) }}</span>
              </div>
            </CardContent>
          </Card>

          <!-- Order Status -->
          <Card>
            <CardHeader>
              <CardTitle>Order Status</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <Label>Status</Label>
                <Badge :class="getStatusBadgeClass(order.status)" class="mt-1">
                  {{ order.status?.replace('_', ' ') }}
                </Badge>
              </div>
              <div>
                <Label>Payment Status</Label>
                <Badge :class="getPaymentStatusBadgeClass(order.payment_status)" class="mt-1">
                  {{ order.payment_status?.replace('_', ' ') }}
                </Badge>
              </div>
              <div>
                <Label>Payment Method</Label>
                <p class="mt-1">{{ order.payment_method || 'N/A' }}</p>
              </div>
              <div v-if="order.shipped_at">
                <Label>Shipped At</Label>
                <p class="mt-1 text-sm">{{ new Date(order.shipped_at).toLocaleString() }}</p>
              </div>
              <div v-if="order.delivered_at">
                <Label>Delivered At</Label>
                <p class="mt-1 text-sm">{{ new Date(order.delivered_at).toLocaleString() }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Customer Information -->
          <Card>
            <CardHeader>
              <CardTitle>Customer Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-2">
              <div>
                <Label>Name</Label>
                <p class="mt-1">{{ order.buyer?.name || 'N/A' }}</p>
              </div>
              <div>
                <Label>Email</Label>
                <p class="mt-1">{{ order.buyer?.email || 'N/A' }}</p>
              </div>
              <div>
                <Label>Phone</Label>
                <p class="mt-1">{{ order.buyer?.phone || order.shipping_address?.phone || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Label from "@/components/ui/label.vue"
import Badge from "@/components/ui/badge.vue"
import Select from "@/components/ui/select.vue"
import SelectContent from "@/components/ui/select-content.vue"
import SelectItem from "@/components/ui/select-item.vue"
import SelectTrigger from "@/components/ui/select-trigger.vue"
import SelectValue from "@/components/ui/select-value.vue"
import Separator from "@/components/ui/separator.vue"
import Input from "@/components/ui/input.vue"
import { ArrowLeft } from 'lucide-vue-next'
import { cn } from "@/lib/utils"

const props = defineProps({
  order: {
    type: Object,
    required: true
  }
})

const statusForm = useForm({
  status: props.order.status || 'pending',
  tracking_number: props.order.tracking_number || '',
})

const getStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "processing": "bg-blue-100 text-blue-800",
    "picked": "bg-purple-100 text-purple-800",
    "in_transit": "bg-indigo-100 text-indigo-800",
    "delivered": "bg-green-100 text-green-800",
    "completed": "bg-green-100 text-green-800",
    "cancelled": "bg-red-100 text-red-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}

const getPaymentStatusBadgeClass = (status) => {
  const statusMap = {
    "pending": "bg-yellow-100 text-yellow-800",
    "paid": "bg-green-100 text-green-800",
    "refunded": "bg-red-100 text-red-800",
    "partially_refunded": "bg-orange-100 text-orange-800",
  }
  return statusMap[status] || "bg-gray-100 text-gray-800"
}

const updateStatus = () => {
  statusForm.patch(`/vendor/orders/${props.order.id}/status`, {
    preserveScroll: true,
    onSuccess: () => {
      // Status updated
    }
  })
}
</script>

