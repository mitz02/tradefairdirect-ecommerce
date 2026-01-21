<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import { PlusCircle } from 'lucide-vue-next'
import JobTable from "@/components/jobs/JobTable.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Label from "@/components/ui/label.vue"
import Switch from "@/components/ui/switch.vue"

const props = defineProps({
  jobs: {
    type: Object,
    default: () => ({ data: [] })
  },
  adminJobSettings: {
    type: Object,
    default: () => ({})
  }
})

const handleCreateJob = () => {
  router.visit('/vendor/jobs/create')
}

const handleEditJob = (job) => {
  router.visit(`/vendor/jobs/${job.id}/edit`)
}

const handleDeleteJob = (id) => {
  if (confirm('Are you sure you want to delete this job posting?')) {
    // TODO: Add delete route
    router.delete(`/vendor/jobs/${id}`, {
      preserveScroll: true
    })
  }
}

const handleToggleJobStatus = (id, currentStatus) => {
  router.patch(`/vendor/jobs/${id}/toggle-status`, {
    status: currentStatus === "open" ? "closed" : "open"
  }, {
    preserveScroll: true
  })
}

const handleViewApplications = (job) => {
  router.visit(`/vendor/jobs/${job.id}/applications`)
}

</script>

<template>
  <VendorDashboardLayout>
    <h2 class="text-2xl font-bold tracking-tight mb-6 text-gray-900 dark:text-gray-50">Job Posting Management</h2>

    <div v-if="adminJobSettings?.is_paid_posting_enabled" class="mb-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
      <p class="text-sm text-yellow-800 dark:text-yellow-300">
        <strong>Note:</strong> Job postings require payment of ${{ parseFloat(adminJobSettings?.default_posting_price || 0).toFixed(2) }} per posting.
      </p>
    </div>

    <Card class="shadow-lg">
      <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
        <CardTitle class="text-xl font-semibold text-gray-900 dark:text-gray-50">Current Job Openings</CardTitle>
        <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black shadow-md" @click="handleCreateJob">
          <PlusCircle class="mr-2 h-4 w-4" /> Post New Job
        </Button>
      </CardHeader>
      <CardContent>
        <JobTable
          :jobs="jobs.data || jobs"
          :on-edit="handleEditJob"
          :on-delete="handleDeleteJob"
          :on-toggle-status="handleToggleJobStatus"
          :on-view-applications="handleViewApplications"
        />
        
        <!-- Pagination -->
        <div v-if="jobs.links && jobs.links.length > 3" class="mt-4 flex items-center justify-between">
          <div class="text-sm text-gray-700 dark:text-gray-300">
            Showing {{ jobs.from || 0 }} to {{ jobs.to || 0 }} of {{ jobs.total || 0 }} results
          </div>
          <div class="flex gap-2">
            <Button
              v-for="link in jobs.links"
              :key="link.label"
              variant="outline"
              size="sm"
              :disabled="!link.url"
              @click="link.url && router.visit(link.url)"
              v-html="link.label"
              :class="{ 'bg-jumia-yellow text-black': link.active }"
            />
          </div>
        </div>
      </CardContent>
    </Card>
  </VendorDashboardLayout>
</template>


