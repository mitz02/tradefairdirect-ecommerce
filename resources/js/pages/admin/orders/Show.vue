<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ShoppingCart, ArrowLeft, User, Store, MapPin, DollarSign } from 'lucide-vue-next'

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
  status: props.order.status
})

const updateStatus = () => {
  statusForm.post(`/admin/orders/${props.order.id}/update-status`, {
    preserveScroll: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/orders')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Orders
      </Button>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Order #{{ order.order_number }}</h1>
        <p class="text-gray-600 dark:text-gray-400">{{ new Date(order.created_at).toLocaleString() }}</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Order Items</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div v-for="item in order.items" :key="item.id" class="flex items-center justify-between p-3 border rounded-lg">
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ item.product?.name || 'N/A' }}</p>
                    <p class="text-sm text-gray-500">Qty: {{ item.quantity }} × {{ formatCurrency(item.unit_price) }}</p>
                  </div>
                  <p class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(item.total_price) }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Shipping Address</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-2">
                <p class="text-gray-900 dark:text-white">{{ order.shipping_address?.address_line_1 || 'N/A' }}</p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address?.city }}, {{ order.shipping_address?.state }}</p>
                <p class="text-gray-600 dark:text-gray-400">{{ order.shipping_address?.country }}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Order Summary</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                  <span class="font-medium text-gray-900 dark:text-white">{{ formatCurrency(order.subtotal || order.total) }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                  <span class="font-medium text-gray-900 dark:text-white">{{ formatCurrency(order.shipping_cost || 0) }}</span>
                </div>
                <div class="flex items-center justify-between border-t pt-3">
                  <span class="font-semibold text-gray-900 dark:text-white">Total</span>
                  <span class="font-bold text-[#F68B1E] text-lg">{{ formatCurrency(order.total) }}</span>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Update Status</CardTitle>
            </CardHeader>
            <CardContent>
              <form @submit.prevent="updateStatus" class="space-y-4">
                <select v-model="statusForm.status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800">
                  <option value="pending">Pending</option>
                  <option value="processing">Processing</option>
                  <option value="picked">Picked</option>
                  <option value="in_transit">In Transit</option>
                  <option value="delivered">Delivered</option>
                  <option value="completed">Completed</option>
                  <option value="cancelled">Cancelled</option>
                </select>
                <Button type="submit" class="w-full" :disabled="statusForm.processing">
                  Update Status
                </Button>
              </form>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Customer Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Buyer</p>
                  <p class="font-medium text-gray-900 dark:text-white">{{ order.buyer?.name || 'N/A' }}</p>
                  <p class="text-sm text-gray-500">{{ order.buyer?.email || 'N/A' }}</p>
                </div>
                <Button
                  @click="router.visit(`/admin/vendors/${order.vendor_id}`)"
                  variant="outline"
                  class="w-full"
                >
                  <Store class="h-4 w-4 mr-2" />
                  View Vendor
                </Button>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

