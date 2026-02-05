<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import DisputeTicketTable from "@/components/orders/DisputeTicketTable.vue"
import DisputeTicketModal from "@/components/orders/DisputeTicketModal.vue"
import Label from "@/components/ui/label.vue"
import Button from "@/components/ui/button.vue"
import { toast } from "sonner"
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  disputes: {
    type: Object,
    required: true
  },
  buyerDisputes: {
    type: Object,
    default: () => ({ data: [], links: [], total: 0 })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const disputeSubTab = ref('tickets') // 'tickets' | 'buyer-disputes'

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
const priorityFilter = ref(props.filters?.priority || '')

const isModalOpen = ref(false)
const selectedTicket = ref(undefined)

const openTickets = computed(() => {
  const disputes = props.disputes.data || props.disputes || []
  return disputes.filter(t => t.status !== "resolved" && t.status !== "closed")
})

const handleViewDetails = (ticket) => {
  selectedTicket.value = ticket
  isModalOpen.value = true
}

const handleUpdateStatus = (id, newStatus) => {
  const form = useForm({ status: newStatus })
  form.patch(`/vendor/orders/disputes-tickets/${id}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`Ticket status updated to ${newStatus.replace(/_/g, ' ')}.`)
      if (selectedTicket.value && selectedTicket.value.id === id) {
        selectedTicket.value = { ...selectedTicket.value, status: newStatus }
      }
    }
  })
}

const handleUpdatePriority = (id, newPriority) => {
  // Priority updates might need a separate endpoint or be included in status update
  toast.info('Priority update functionality coming soon')
}

const handleAddResponse = (id, response) => {
  toast.info('Response functionality coming soon')
}

const handleMarkAsResolved = (id) => {
  handleUpdateStatus(id, "resolved")
}

const applyFilters = () => {
  const params = {}
  if (statusFilter.value) params.status = statusFilter.value
  if (priorityFilter.value) params.priority = priorityFilter.value
  
  router.get('/vendor/orders/disputes-tickets', params, {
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
          <CardTitle class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-50">Disputes & Support</CardTitle>
          <CardDescription class="text-sm sm:text-base">Manage customer issues, disputes, and support requests.</CardDescription>
          <div class="flex gap-2 mt-4">
            <button
              @click="disputeSubTab = 'tickets'"
              :class="[
                'px-3 py-1.5 rounded-lg text-sm font-medium',
                disputeSubTab === 'tickets' ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'
              ]"
            >
              My Tickets ({{ disputes?.total || 0 }})
            </button>
            <button
              @click="disputeSubTab = 'buyer-disputes'"
              :class="[
                'px-3 py-1.5 rounded-lg text-sm font-medium',
                disputeSubTab === 'buyer-disputes' ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'
              ]"
            >
              Buyer Disputes ({{ buyerDisputes?.total || 0 }})
            </button>
          </div>
        </CardHeader>
        <CardContent>
          <!-- Filters -->
          <div v-if="disputeSubTab === 'tickets'" class="mb-4 sm:mb-6 flex flex-col sm:flex-row gap-3 sm:gap-4 items-start sm:items-end">
            <div class="w-full sm:flex-1 sm:max-w-xs">
              <Label for="status-filter" class="text-xs sm:text-sm font-medium">Filter by Status</Label>
              <select
                id="status-filter"
                v-model="statusFilter"
                @change="applyFilters"
                class="mt-1 w-full px-2.5 sm:px-3 py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
              >
                <option value="">All Statuses</option>
                <option value="open">Open</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
              </select>
            </div>
            <div class="w-full sm:flex-1 sm:max-w-xs">
              <Label for="priority-filter" class="text-xs sm:text-sm font-medium">Filter by Priority</Label>
              <select
                id="priority-filter"
                v-model="priorityFilter"
                @change="applyFilters"
                class="mt-1 w-full px-2.5 sm:px-3 py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
              >
                <option value="">All Priorities</option>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>
            </div>
          </div>
          <div v-if="disputeSubTab === 'buyer-disputes'" class="mb-4 sm:mb-6 flex flex-col sm:flex-row gap-3 sm:gap-4 items-start sm:items-end">
            <div class="w-full sm:flex-1 sm:max-w-xs">
              <Label for="buyer-dispute-status" class="text-xs sm:text-sm font-medium">Filter by Status</Label>
              <select
                id="buyer-dispute-status"
                v-model="buyerDisputeStatusFilter"
                @change="applyFilters"
                class="mt-1 w-full px-2.5 sm:px-3 py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
              >
                <option value="">All Statuses</option>
                <option value="open">Open</option>
                <option value="under_review">Under Review</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
          </div>
          
          <!-- My Tickets Table -->
          <div v-if="disputeSubTab === 'tickets'" class="overflow-x-auto">
            <DisputeTicketTable
              :tickets="Array.isArray(disputes) ? disputes : (disputes?.data || [])"
              :on-view-details="handleViewDetails"
              :on-mark-as-resolved="handleMarkAsResolved"
            />
          </div>

          <!-- Buyer Disputes Table -->
          <div v-if="disputeSubTab === 'buyer-disputes'" class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 font-medium">Dispute #</th>
                  <th class="text-left p-3 font-medium">Buyer</th>
                  <th class="text-left p-3 font-medium">Order</th>
                  <th class="text-left p-3 font-medium">Subject</th>
                  <th class="text-left p-3 font-medium">Type</th>
                  <th class="text-left p-3 font-medium">Status</th>
                  <th class="text-left p-3 font-medium">Date</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="d in (buyerDisputes?.data || [])"
                  :key="d.id"
                  class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800"
                >
                  <td class="p-3 font-medium">{{ d.dispute_number }}</td>
                  <td class="p-3">{{ d.buyer?.name || 'N/A' }}</td>
                  <td class="p-3">{{ d.order?.order_number || 'N/A' }}</td>
                  <td class="p-3 max-w-[180px] truncate">{{ d.subject }}</td>
                  <td class="p-3 capitalize">{{ d.type?.replace('_', ' ') }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded text-xs font-medium', getBuyerDisputeStatusColor(d.status)]">
                      {{ d.status }}
                    </span>
                  </td>
                  <td class="p-3 text-gray-500">{{ new Date(d.created_at).toLocaleDateString() }}</td>
                </tr>
                <tr v-if="!buyerDisputes?.data?.length">
                  <td colspan="7" class="p-8 text-center text-gray-500">No buyer disputes found</td>
                </tr>
              </tbody>
            </table>
          </div>
          
          <!-- Pagination -->
          <div v-if="disputeSubTab === 'tickets' && disputes && disputes.links && disputes.links.length > 3" class="mt-4 sm:mt-6 flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4">
            <div class="flex flex-wrap gap-1.5 sm:gap-2 justify-center">
              <Button
                v-for="link in disputes.links"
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
          <div v-if="disputeSubTab === 'buyer-disputes' && buyerDisputes?.links?.length > 3" class="mt-4 sm:mt-6 flex flex-wrap gap-2 justify-center">
            <Button
              v-for="link in buyerDisputes.links"
              :key="link.label || link.url"
              variant="outline"
              size="sm"
              :disabled="!link.url || link.active"
              @click="link.url && !link.active && router.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-orange-500 text-white border-orange-500': link.active }"
            />
          </div>
        </CardContent>
      </Card>

      <!-- Modal -->
      <DisputeTicketModal
        :is-open="isModalOpen"
        :on-close="() => isModalOpen = false"
        :ticket="selectedTicket"
        :on-update-status="handleUpdateStatus"
        :on-update-priority="handleUpdatePriority"
        :on-add-response="handleAddResponse"
      />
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
