<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Store, User, Mail, Phone, MapPin, CheckCircle, XCircle, Package, ShoppingCart, Star, AlertCircle, CreditCard } from 'lucide-vue-next'

const props = defineProps({
  vendor: {
    type: Object,
    required: true
  }
})

const approveVendor = () => {
  router.post(`/admin/vendors/${props.vendor.id}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectVendor = () => {
  if (confirm('Are you sure you want to reject this vendor?')) {
    router.post(`/admin/vendors/${props.vendor.id}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const suspendVendor = () => {
  if (confirm('Are you sure you want to suspend this vendor?')) {
    router.post(`/admin/vendors/${props.vendor.id}/suspend`, {}, {
      preserveScroll: true,
    })
  }
}

const activateVendor = () => {
  router.post(`/admin/vendors/${props.vendor.id}/activate`, {}, {
    preserveScroll: true,
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6">
        <Button @click="router.visit('/admin/vendors')" variant="outline" class="mb-4">
          ← Back to Vendors
        </Button>
        <div class="flex items-center justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ vendor.store_name }}</h1>
            <p class="text-gray-600 dark:text-gray-400">{{ vendor.store_description }}</p>
          </div>
          <div class="flex gap-2">
            <Button
              v-if="vendor.status === 'pending'"
              @click="approveVendor"
              class="bg-green-600 hover:bg-green-700 text-white"
            >
              <CheckCircle class="h-4 w-4 mr-2" />
              Approve
            </Button>
            <Button
              v-if="vendor.status === 'pending'"
              @click="rejectVendor"
              variant="destructive"
            >
              <XCircle class="h-4 w-4 mr-2" />
              Reject
            </Button>
            <Button
              v-if="vendor.status === 'active'"
              @click="suspendVendor"
              variant="destructive"
            >
              <AlertCircle class="h-4 w-4 mr-2" />
              Suspend
            </Button>
            <Button
              v-if="vendor.status === 'suspended'"
              @click="activateVendor"
              class="bg-green-600 hover:bg-green-700 text-white"
            >
              <CheckCircle class="h-4 w-4 mr-2" />
              Activate
            </Button>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Personal Info -->
          <Card>
            <CardHeader>
              <CardTitle>Personal Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center gap-3">
                  <User class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Owner Name</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ vendor.user?.name || 'N/A' }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Mail class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ vendor.user?.email || 'N/A' }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Phone class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Phone</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ vendor.user?.phone || 'N/A' }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <MapPin class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Address</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ vendor.user?.address || 'N/A' }}</p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Business Info -->
          <Card>
            <CardHeader>
              <CardTitle>Business Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Store Name</p>
                  <p class="font-medium text-gray-900 dark:text-white">{{ vendor.store_name }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Description</p>
                  <p class="text-gray-700 dark:text-gray-300">{{ vendor.store_description || 'No description' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
                  <span :class="[
                    'px-2 py-1 rounded-full text-xs font-medium',
                    vendor.status === 'active' ? 'bg-green-100 text-green-800' : 
                    vendor.status === 'pending' ? 'bg-yellow-100 text-yellow-800' :
                    'bg-red-100 text-red-800'
                  ]">
                    {{ vendor.status }}
                  </span>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Verified</p>
                  <span v-if="vendor.is_verified" class="text-green-600 dark:text-green-400 flex items-center gap-1">
                    <CheckCircle class="h-4 w-4" />
                    Verified
                  </span>
                  <span v-else class="text-gray-400 flex items-center gap-1">
                    <XCircle class="h-4 w-4" />
                    Not Verified
                  </span>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Recent Products -->
          <Card>
            <CardHeader>
              <CardTitle>Recent Products</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="vendor.products && vendor.products.length > 0" class="space-y-2">
                <div v-for="product in vendor.products" :key="product.id" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 dark:hover:bg-gray-800">
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ product.name }}</p>
                    <p class="text-sm text-gray-500">{{ product.status }}</p>
                  </div>
                  <Button @click="router.visit(`/admin/products/${product.id}`)" variant="ghost" size="sm">
                    View
                  </Button>
                </div>
              </div>
              <p v-else class="text-gray-500 text-center py-4">No products yet</p>
            </CardContent>
          </Card>

          <!-- Recent Orders -->
          <Card>
            <CardHeader>
              <CardTitle>Recent Orders</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="vendor.orders && vendor.orders.length > 0" class="space-y-2">
                <div v-for="order in vendor.orders" :key="order.id" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 dark:hover:bg-gray-800">
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ order.order_number }}</p>
                    <p class="text-sm text-gray-500">{{ formatCurrency(order.total) }} • {{ order.status }}</p>
                  </div>
                  <Button @click="router.visit(`/admin/orders/${order.id}`)" variant="ghost" size="sm">
                    View
                  </Button>
                </div>
              </div>
              <p v-else class="text-gray-500 text-center py-4">No orders yet</p>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar Stats -->
        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Statistics</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Package class="h-5 w-5 text-[#F68B1E]" />
                    <span class="text-gray-600 dark:text-gray-400">Total Products</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ vendor.products_count || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <ShoppingCart class="h-5 w-5 text-blue-500" />
                    <span class="text-gray-600 dark:text-gray-400">Total Orders</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ vendor.orders_count || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Star class="h-5 w-5 text-yellow-500" />
                    <span class="text-gray-600 dark:text-gray-400">Average Rating</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">
                    {{ vendor.product_reviews_avg_rating ? vendor.product_reviews_avg_rating.toFixed(1) : '0.0' }}
                  </span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <CreditCard class="h-5 w-5 text-green-500" />
                    <span class="text-gray-600 dark:text-gray-400">Wallet Balance</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(vendor.wallet_balance || 0) }}</span>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Quick Actions</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-2">
                <Button @click="router.visit(`/admin/vendors/${vendor.id}/payouts`)" variant="outline" class="w-full justify-start">
                  <CreditCard class="h-4 w-4 mr-2" />
                  View Payouts
                </Button>
                <Button @click="router.visit(`/admin/products?vendor_id=${vendor.id}`)" variant="outline" class="w-full justify-start">
                  <Package class="h-4 w-4 mr-2" />
                  View Products
                </Button>
                <Button @click="router.visit(`/admin/orders?vendor_id=${vendor.id}`)" variant="outline" class="w-full justify-start">
                  <ShoppingCart class="h-4 w-4 mr-2" />
                  View Orders
                </Button>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

