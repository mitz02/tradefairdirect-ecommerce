<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { Briefcase, Eye, Clock, CheckCircle, XCircle } from 'lucide-vue-next'

const props = defineProps({
  applications: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  }
})

const getStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    reviewed: 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    accepted: 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || colors.pending
}

const getStatusIcon = (status) => {
  if (status === 'accepted') return CheckCircle
  if (status === 'rejected') return XCircle
  return Clock
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">My Job Applications</h1>
          <p class="text-gray-600 dark:text-gray-400">Track the status of your job applications</p>
        </div>
        <Button variant="outline" @click="router.visit('/buyer/jobs')">
          Browse Jobs
        </Button>
      </div>

      <div v-if="applications.data && applications.data.length > 0" class="space-y-4">
        <Card
          v-for="application in applications.data"
          :key="application.id"
          class="hover:shadow-lg transition-shadow"
        >
          <CardContent class="pt-6">
            <div class="flex justify-between items-start">
              <div class="flex-1">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                  {{ application.job?.title || 'Job' }}
                </h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4">
                  {{ application.job?.vendor?.store_name || 'Vendor' }}
                </p>
                <div class="flex items-center gap-4">
                  <span :class="['px-3 py-1 rounded-full text-xs font-medium flex items-center gap-2', getStatusColor(application.status)]">
                    <component :is="getStatusIcon(application.status)" class="h-4 w-4" />
                    {{ application.status.toUpperCase() }}
                  </span>
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    Applied {{ new Date(application.created_at).toLocaleDateString() }}
                  </p>
                </div>
                <p v-if="application.rejection_reason" class="text-sm text-red-600 dark:text-red-400 mt-2">
                  {{ application.rejection_reason }}
                </p>
              </div>
              <Button
                variant="outline"
                @click="router.visit(`/buyer/jobs/applications/${application.id}`)"
              >
                <Eye class="h-4 w-4 mr-2" />
                View Details
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Briefcase class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Applications</h3>
          <p class="text-gray-500 dark:text-gray-400 mb-4">You haven't applied for any jobs yet.</p>
          <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90" @click="router.visit('/buyer/jobs')">
            Browse Jobs
          </Button>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="applications.links && applications.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in applications.links"
          :key="link.label"
          variant="outline"
          size="sm"
          :disabled="!link.url"
          :class="{ 'bg-[#F68B1E] text-white': link.active }"
          @click="link.url && router.visit(link.url)"
          v-html="link.label"
        />
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

