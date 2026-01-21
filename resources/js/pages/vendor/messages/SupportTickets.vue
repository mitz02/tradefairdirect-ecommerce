<script setup>
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { ArrowRight, Ticket, Eye, Clock, CheckCircle, XCircle, AlertCircle } from "lucide-vue-next"

const props = defineProps({
  disputes: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const getStatusColor = (status) => {
  const colors = {
    open: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    in_progress: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    resolved: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    closed: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || colors.open
}

const getPriorityColor = (priority) => {
  const colors = {
    low: 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
    medium: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    high: 'bg-orange-100 text-orange-800 dark:bg-orange-900/20 dark:text-orange-300',
    urgent: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[priority] || colors.medium
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  return new Date(dateString).toLocaleDateString()
}

const handleNavigateToDisputes = () => {
  router.visit("/vendor/orders/disputes-tickets")
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="flex justify-between items-center mb-6">
      <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-gray-50">Support Tickets</h2>
      <Button @click="handleNavigateToDisputes" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
        View All Disputes & Tickets <ArrowRight class="ml-2 h-4 w-4" />
      </Button>
    </div>

    <Card class="shadow-lg">
      <CardHeader>
        <CardTitle class="text-gray-900 dark:text-gray-50">Recent Support Tickets & Disputes</CardTitle>
        <CardDescription>
          Manage customer support requests and disputes from buyers.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <div v-if="disputes.data && disputes.data.length > 0" class="space-y-4">
          <div
            v-for="dispute in disputes.data"
            :key="dispute.id"
            class="flex items-start justify-between p-4 border rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
            @click="router.visit(`/vendor/orders/disputes-tickets`)"
          >
            <div class="flex items-start gap-4 flex-1">
              <div class="p-2 rounded-full bg-[#F68B1E]/10">
                <Ticket class="h-5 w-5 text-[#F68B1E]" />
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                  <h3 class="font-semibold text-gray-900 dark:text-white">{{ dispute.ticket_number }}</h3>
                  <span 
                    :class="['px-2 py-0.5 rounded text-xs font-medium', getStatusColor(dispute.status)]"
                  >
                    {{ dispute.status.replace('_', ' ') }}
                  </span>
                  <span 
                    :class="['px-2 py-0.5 rounded text-xs font-medium', getPriorityColor(dispute.priority)]"
                  >
                    {{ dispute.priority }}
                  </span>
                </div>
                <p class="text-sm font-medium text-gray-900 dark:text-white mb-1">{{ dispute.subject }}</p>
                <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">{{ dispute.description }}</p>
                <div class="flex items-center gap-4 mt-2 text-xs text-gray-500 dark:text-gray-400">
                  <span v-if="dispute.buyer">Buyer: {{ dispute.buyer.name }}</span>
                  <span v-if="dispute.buyer_order">Order: #{{ dispute.buyer_order.order_number }}</span>
                  <span>{{ formatDate(dispute.created_at) }}</span>
                </div>
              </div>
            </div>
            <Button variant="outline" size="sm" @click.stop="router.visit(`/vendor/orders/disputes-tickets`)">
              <Eye class="h-4 w-4 mr-1" />
              View
            </Button>
          </div>
        </div>
        <div v-else class="text-center py-12 text-gray-500 dark:text-gray-400">
          <Ticket class="h-12 w-12 mx-auto mb-4 text-gray-400" />
          <p>No support tickets or disputes yet</p>
          <p class="text-sm mt-2">All support requests will appear here</p>
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


