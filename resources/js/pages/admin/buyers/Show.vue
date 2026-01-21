<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { User, Mail, Phone, MapPin, ShoppingCart, Briefcase, Star, Ban, UserCheck } from 'lucide-vue-next'

const props = defineProps({
  buyer: {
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

const banBuyer = () => {
  if (confirm('Are you sure you want to ban this buyer?')) {
    router.post(`/admin/buyers/${props.buyer.id}/ban`, {}, {
      preserveScroll: true,
    })
  }
}

const unbanBuyer = () => {
  router.post(`/admin/buyers/${props.buyer.id}/unban`, {}, {
    preserveScroll: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/buyers')" variant="outline" class="mb-4">
        ← Back to Buyers
      </Button>

      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ buyer.name }}</h1>
          <p class="text-gray-600 dark:text-gray-400">{{ buyer.email }}</p>
        </div>
        <div>
          <Button
            v-if="buyer.role !== 'banned'"
            @click="banBuyer"
            variant="destructive"
          >
            <Ban class="h-4 w-4 mr-2" />
            Ban Buyer
          </Button>
          <Button
            v-else
            @click="unbanBuyer"
            class="bg-green-600 hover:bg-green-700 text-white"
          >
            <UserCheck class="h-4 w-4 mr-2" />
            Unban Buyer
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Personal Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center gap-3">
                  <User class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Name</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ buyer.name }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Mail class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ buyer.email }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <Phone class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Phone</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ buyer.phone || 'N/A' }}</p>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <MapPin class="h-5 w-5 text-gray-400" />
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Address</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ buyer.address || 'N/A' }}</p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Recent Orders</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="buyer.buyer_orders && buyer.buyer_orders.length > 0" class="space-y-2">
                <div v-for="order in buyer.buyer_orders" :key="order.id" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 dark:hover:bg-gray-800">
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

          <Card>
            <CardHeader>
              <CardTitle>Job Applications</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="buyer.buyer_job_applications && buyer.buyer_job_applications.length > 0" class="space-y-2">
                <div v-for="application in buyer.buyer_job_applications" :key="application.id" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 dark:hover:bg-gray-800">
                  <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.job?.title || 'N/A' }}</p>
                    <p class="text-sm text-gray-500">{{ application.status }}</p>
                  </div>
                  <Button @click="router.visit(`/admin/buyers/job-applications`)" variant="ghost" size="sm">
                    View
                  </Button>
                </div>
              </div>
              <p v-else class="text-gray-500 text-center py-4">No job applications</p>
            </CardContent>
          </Card>
        </div>

        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Statistics</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <ShoppingCart class="h-5 w-5 text-[#F68B1E]" />
                    <span class="text-gray-600 dark:text-gray-400">Total Orders</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ buyer.buyer_orders_count || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Briefcase class="h-5 w-5 text-blue-500" />
                    <span class="text-gray-600 dark:text-gray-400">Job Applications</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ buyer.buyer_job_applications_count || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <Star class="h-5 w-5 text-yellow-500" />
                    <span class="text-gray-600 dark:text-gray-400">Ratings Given</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ buyer.buyer_ratings_count || 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2">
                    <span class="text-gray-600 dark:text-gray-400">Wallet Balance</span>
                  </div>
                  <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(buyer.wallet_balance || 0) }}</span>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

