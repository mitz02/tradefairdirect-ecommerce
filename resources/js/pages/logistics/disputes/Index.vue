<script setup>
import LogisticsDashboardLayout from "@/components/layout/logistics/LogisticsDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { AlertCircle, Clock, CheckCircle, XCircle } from 'lucide-vue-next'

const props = defineProps({
  disputes: {
    type: Object,
    default: () => ({ data: [] })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const getStatusColor = (status) => {
  const colors = {
    'open': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'in_review': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'resolved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'closed': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <LogisticsDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Disputes</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage order disputes and issues</p>
        </div>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <select
            v-model="filters.status"
            @change="router.visit(`/logistics/disputes${filters.status ? '?status=' + filters.status : ''}`)"
            class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
          >
            <option value="">All Status</option>
            <option value="open">Open</option>
            <option value="in_review">In Review</option>
            <option value="resolved">Resolved</option>
            <option value="closed">Closed</option>
          </select>
        </CardContent>
      </Card>

      <!-- Disputes List -->
      <div class="space-y-4">
        <Card v-for="dispute in disputes.data" :key="dispute.id" class="hover:shadow-lg transition-shadow cursor-pointer" @click="router.visit(`/logistics/disputes/${dispute.id}`)">
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <AlertCircle class="h-5 w-5 text-[#F68B1E]" />
                  <h3 class="font-semibold text-gray-900 dark:text-white capitalize">{{ dispute.subject.replace('_', ' ') }}</h3>
                  <span :class="['px-2 py-1 rounded text-xs font-medium', getStatusColor(dispute.status)]">
                    {{ dispute.status }}
                  </span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">{{ dispute.description }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                  Order: {{ dispute.logistics_order?.order_number || 'N/A' }} • 
                  {{ new Date(dispute.created_at).toLocaleDateString() }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card v-if="disputes.data.length === 0">
          <CardContent class="pt-12 pb-12 text-center">
            <AlertCircle class="h-16 w-16 mx-auto mb-4 text-gray-400" />
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Disputes</h3>
            <p class="text-gray-500 dark:text-gray-400">You have no active disputes</p>
          </CardContent>
        </Card>
      </div>

      <!-- Pagination -->
      <div v-if="disputes.links && disputes.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in disputes.links"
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

