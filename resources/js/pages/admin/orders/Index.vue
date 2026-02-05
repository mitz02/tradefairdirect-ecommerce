<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { ShoppingCart, Search, Eye } from 'lucide-vue-next'

const props = defineProps({
  orders: {
    type: Object,
    default: () => ({})
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const searchForm = useForm({
  search: props.filters.search || '',
  status: props.filters.status || '',
})

const applyFilters = () => {
  searchForm.get('/admin/orders', {
    preserveState: true,
    preserveScroll: true,
  })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'processing': 'bg-blue-100 text-blue-800',
    'picked': 'bg-purple-100 text-purple-800',
    'shipped': 'bg-indigo-100 text-indigo-800',
    'delivered': 'bg-green-100 text-green-800',
    'completed': 'bg-green-100 text-green-800',
    'cancelled': 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Orders Management</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage all orders on the platform</p>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search orders..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <select
              v-model="searchForm.status"
              @change="applyFilters"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="processing">Processing</option>
              <option value="picked">Picked</option>
              <option value="shipped">Shipped</option>
              <option value="delivered">Delivered</option>
              <option value="completed">Completed</option>
              <option value="cancelled">Cancelled</option>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Orders ({{ orders.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Order Number</th>
                  <th class="text-left p-3 text-sm font-medium">Buyer</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Total</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Date</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="order in orders.data" :key="order.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ order.order_number }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ order.buyer?.name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ order.vendor?.store_name || 'N/A' }}</td>
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ formatCurrency(order.total) }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(order.status)]">
                      {{ order.status }}
                    </span>
                  </td>
                  <td class="p-3 text-sm text-gray-500">{{ new Date(order.created_at).toLocaleDateString() }}</td>
                  <td class="p-3">
                    <Button @click="router.visit(`/admin/orders/${order.id}`)" variant="ghost" size="sm">
                      <Eye class="h-4 w-4" />
                    </Button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="orders.links && orders.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in orders.links"
                :key="link.label"
                @click="link.url ? router.visit(link.url) : null"
                :disabled="!link.url"
                variant="outline"
                size="sm"
                :class="link.active ? 'bg-[#F68B1E] text-white' : ''"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

