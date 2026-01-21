<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import OrderTable from "@/components/orders/OrderTable.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import Button from "@/components/ui/button.vue"
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  orders: {
    type: Object,
    required: true
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const page = usePage()
const currentRoute = computed(() => page.url)

// Tab navigation
const tabs = [
  { id: 'all', label: 'All Orders', route: '/vendor/orders', icon: 'bi-list-ul' },
  { id: 'returns', label: 'Returns & Refunds', route: '/vendor/orders/returns-refunds', icon: 'bi-arrow-counterclockwise' },
  { id: 'shipping', label: 'Shipping & Fulfillment', route: '/vendor/orders/shipping-fulfillment', icon: 'bi-truck' },
  { id: 'disputes', label: 'Disputes & Tickets', route: '/vendor/orders/disputes-tickets', icon: 'bi-chat-dots' },
]

const activeTab = computed(() => {
  // Get current path without query parameters
  const currentPath = currentRoute.value.split('?')[0]
  
  // Sort tabs by route length (longest first) to match more specific routes first
  const sortedTabs = [...tabs].sort((a, b) => b.route.length - a.route.length)
  
  // Check exact match first, then startsWith
  const matchedTab = sortedTabs.find(tab => {
    if (currentPath === tab.route) return true
    if (currentPath.startsWith(tab.route + '/')) return true
    return false
  })
  
  return matchedTab?.id || 'all'
})

// Use reactive refs for filter values instead of useForm
const statusFilter = ref(props.filters?.status || '')
const paymentStatusFilter = ref(props.filters?.payment_status || '')
const searchFilter = ref(props.filters?.search || '')

const handleViewDetails = (order) => {
  router.visit(`/vendor/orders/${order.id}`)
}

const applyFilters = () => {
  const params = {}
  if (statusFilter.value) params.status = statusFilter.value
  if (paymentStatusFilter.value) params.payment_status = paymentStatusFilter.value
  if (searchFilter.value) params.search = searchFilter.value
  
  router.get('/vendor/orders', params, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const clearFilters = () => {
  statusFilter.value = ''
  paymentStatusFilter.value = ''
  searchFilter.value = ''
  
  router.get('/vendor/orders', {}, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const navigateToTab = (route) => {
  router.visit(route)
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="space-y-6">
      <!-- Page Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Orders</h1>
          <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Manage all your orders and customer requests</p>
        </div>
      </div>

      <!-- Tab Navigation -->
      <div class="border-b border-gray-200 dark:border-gray-700 overflow-x-auto">
        <nav class="flex -mb-px scrollbar-hide min-w-max" aria-label="Tabs">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            @click="navigateToTab(tab.route)"
            :class="[
              'flex items-center gap-1.5 sm:gap-2 px-3 py-2.5 sm:px-4 sm:py-3 md:px-6 md:py-4 border-b-2 font-medium text-xs sm:text-sm md:text-base whitespace-nowrap transition-all duration-200',
              activeTab === tab.id
                ? 'border-orange-500 text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-900/20 font-semibold'
                : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 dark:text-gray-400 dark:hover:text-gray-300 dark:hover:border-gray-600'
            ]"
          >
            <i :class="tab.icon" class="text-sm sm:text-base md:text-lg flex-shrink-0"></i>
            <span class="hidden sm:inline">{{ tab.label }}</span>
            <span class="sm:hidden">{{ tab.label.split(' ')[0] }}</span>
          </button>
        </nav>
      </div>

      <!-- Content Card -->
      <Card class="shadow-lg">
        <CardHeader class="pb-4">
          <CardTitle class="text-xl sm:text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">All Orders</CardTitle>
        </CardHeader>
        <CardContent>
          <!-- Filters -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
            <div class="sm:col-span-2 lg:col-span-1">
              <Label for="search" class="text-xs sm:text-sm font-medium">Search</Label>
              <Input
                id="search"
                v-model="searchFilter"
                placeholder="Order number, customer..."
                class="mt-1 text-sm sm:text-base"
                @keyup.enter="applyFilters"
              />
            </div>
            <div>
              <Label for="status" class="text-xs sm:text-sm font-medium">Status</Label>
              <select
                id="status"
                v-model="statusFilter"
                @change="applyFilters"
                class="mt-1 w-full px-2.5 sm:px-3 py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
              >
                <option value="">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="processing">Processing</option>
                <option value="picked">Picked</option>
                <option value="in_transit">In Transit</option>
                <option value="delivered">Delivered</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
            <div>
              <Label for="payment_status" class="text-xs sm:text-sm font-medium">Payment Status</Label>
              <select
                id="payment_status"
                v-model="paymentStatusFilter"
                @change="applyFilters"
                class="mt-1 w-full px-2.5 sm:px-3 py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
              >
                <option value="">All Payment Statuses</option>
                <option value="pending">Pending</option>
                <option value="paid">Paid</option>
                <option value="refunded">Refunded</option>
                <option value="partially_refunded">Partially Refunded</option>
              </select>
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
              <Button @click="applyFilters" variant="outline" size="sm" class="flex-1 sm:flex-none text-xs sm:text-sm">Apply</Button>
              <Button @click="clearFilters" variant="ghost" size="sm" class="flex-1 sm:flex-none text-xs sm:text-sm">Clear</Button>
            </div>
          </div>
          
          <!-- Orders Table -->
          <div class="overflow-x-auto">
            <OrderTable 
              :orders="Array.isArray(orders) ? orders : (orders?.data || [])" 
              :on-view-details="handleViewDetails"
              :allow-status-update="true"
            />
          </div>
          
          <!-- Pagination -->
          <div v-if="orders && orders.links && orders.links.length > 3" class="mt-4 sm:mt-6 flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
            <div class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 text-center sm:text-left">
              Showing {{ orders.from || 0 }} to {{ orders.to || 0 }} of {{ orders.total || 0 }} results
            </div>
            <div class="flex flex-wrap gap-1.5 sm:gap-2 justify-center">
              <Button
                v-for="link in orders.links"
                :key="link.label || link.url"
                variant="outline"
                size="sm"
                :disabled="!link.url || link.active"
                @click="link.url && !link.active && router.visit(link.url)"
                v-html="link.label"
                class="text-xs sm:text-sm px-2 sm:px-3"
                :class="{ 
                  'bg-orange-500 text-white border-orange-500 hover:bg-orange-600': link.active,
                  'cursor-not-allowed opacity-50': !link.url || link.active
                }"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

<style scoped>
.scrollbar-hide {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
.scrollbar-hide::-webkit-scrollbar {
  display: none;
}
</style>
