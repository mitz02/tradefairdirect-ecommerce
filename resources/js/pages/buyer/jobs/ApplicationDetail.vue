<script setup>
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { ArrowLeft, Download, Clock, CheckCircle, XCircle } from 'lucide-vue-next'

const props = defineProps({
  application: {
    type: Object,
    required: true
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
      <Button variant="outline" @click="router.visit('/buyer/jobs/applications')" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Applications
      </Button>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <Card>
            <CardHeader>
              <div class="flex justify-between items-start">
                <div>
                  <CardTitle class="text-2xl">{{ application.job?.title || 'Job Application' }}</CardTitle>
                  <p class="text-gray-600 dark:text-gray-400">{{ application.job?.vendor?.store_name || 'Vendor' }}</p>
                </div>
                <span :class="['px-3 py-1 rounded-full text-xs font-medium flex items-center gap-2', getStatusColor(application.status)]">
                  <component :is="getStatusIcon(application.status)" class="h-4 w-4" />
                  {{ application.status.toUpperCase() }}
                </span>
              </div>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <h3 class="font-semibold mb-2">Cover Letter</h3>
                <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ application.cover_letter }}</p>
              </div>
              <div v-if="application.rejection_reason">
                <h3 class="font-semibold mb-2 text-red-600">Rejection Reason</h3>
                <p class="text-gray-600 dark:text-gray-400">{{ application.rejection_reason }}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <div>
          <Card>
            <CardHeader>
              <CardTitle>Application Details</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 text-sm">
              <div>
                <p class="text-gray-500 dark:text-gray-400">Applied Date</p>
                <p class="font-semibold">{{ new Date(application.created_at).toLocaleDateString() }}</p>
              </div>
              <div v-if="application.reviewed_at">
                <p class="text-gray-500 dark:text-gray-400">Reviewed Date</p>
                <p class="font-semibold">{{ new Date(application.reviewed_at).toLocaleDateString() }}</p>
              </div>
              <div v-if="application.resume_path">
                <Button
                  variant="outline"
                  class="w-full"
                  :href="application.resume_path"
                  target="_blank"
                >
                  <Download class="h-4 w-4 mr-2" />
                  Download Resume
                </Button>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </BuyerDashboardLayout>
</template>

