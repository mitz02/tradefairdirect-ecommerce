<script setup>
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { ArrowLeft, User, File, Download, Mail, Calendar, FileText } from 'lucide-vue-next'

const props = defineProps({
  job: {
    type: Object,
    required: true
  },
  applications: {
    type: Array,
    default: () => []
  }
})

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', { 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const getStatusColor = (status) => {
  const colors = {
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const getFileUrl = (path) => {
  if (!path) return '#'
  if (path.startsWith('http')) return path
  if (path.startsWith('/storage/')) return path
  if (path.startsWith('/')) return path
  return `/storage/${path}`
}
</script>

<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6 max-w-6xl">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Job Applications</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">{{ job.title }}</p>
        </div>
        <Button variant="outline" @click="router.visit('/vendor/jobs')">
          <ArrowLeft class="mr-2 h-4 w-4" /> Back to Jobs
        </Button>
      </div>

      <Card class="shadow-lg mb-6">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Job Information</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Job Title</p>
              <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ job.title }}</p>
            </div>
            <div>
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Department</p>
              <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ job.department || 'N/A' }}</p>
            </div>
            <div>
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Applications</p>
              <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ applications.length }}</p>
            </div>
            <div>
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
              <span :class="['px-2 py-1 text-xs font-semibold rounded-full', job.status === 'open' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800']">
                {{ job.status }}
              </span>
            </div>
          </div>
        </CardContent>
      </Card>

      <Card class="shadow-lg">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Applications ({{ applications.length }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div v-if="applications.length > 0" class="space-y-4">
            <div
              v-for="application in applications"
              :key="application.id"
              class="border border-gray-200 dark:border-gray-700 rounded-lg p-6 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
            >
              <div class="flex items-start justify-between mb-4">
                <div class="flex-1">
                  <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 rounded-full bg-orange-100 dark:bg-orange-900/20 flex items-center justify-center">
                      <User class="h-5 w-5 text-orange-600 dark:text-orange-400" />
                    </div>
                    <div>
                      <h3 class="font-semibold text-gray-900 dark:text-white text-lg">
                        {{ application.buyer?.user?.name || 'N/A' }}
                      </h3>
                      <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-1 mt-1">
                        <Mail class="h-3 w-3" />
                        {{ application.buyer?.user?.email || 'N/A' }}
                      </p>
                    </div>
                  </div>
                  <div class="flex items-center gap-4 mt-3 text-sm text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1">
                      <Calendar class="h-4 w-4" />
                      Applied: {{ formatDate(application.created_at) }}
                    </span>
                  </div>
                </div>
                <span
                  :class="[
                    'px-3 py-1 text-xs font-semibold rounded-full',
                    getStatusColor(application.status || 'pending')
                  ]"
                >
                  {{ application.status || 'pending' }}
                </span>
              </div>

              <!-- Cover Letter -->
              <div v-if="application.cover_letter" class="mb-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-2 mb-2">
                  <FileText class="h-4 w-4 text-gray-500" />
                  <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Cover Letter</p>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ application.cover_letter }}</p>
              </div>

              <!-- Application Documents -->
              <div v-if="application.formatted_files && application.formatted_files.length > 0" class="mt-4">
                <div class="flex items-center gap-2 mb-3">
                  <File class="h-4 w-4 text-gray-500" />
                  <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Application Documents</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                  <a
                    v-for="(file, fileIndex) in application.formatted_files"
                    :key="fileIndex"
                    :href="getFileUrl(file.path)"
                    target="_blank"
                    class="flex items-center gap-3 p-3 bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors border border-blue-200 dark:border-blue-800"
                  >
                    <div class="flex-shrink-0">
                      <File class="h-5 w-5" />
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium truncate">{{ file.name }}</p>
                      <p class="text-xs text-blue-600 dark:text-blue-400 truncate">{{ file.type }}</p>
                    </div>
                    <Download class="h-4 w-4 flex-shrink-0" />
                  </a>
                </div>
              </div>
              <div v-else class="mt-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400 italic text-center">No documents attached</p>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-12">
            <User class="h-16 w-16 text-gray-400 mx-auto mb-4" />
            <p class="text-gray-500 dark:text-gray-400 text-lg font-semibold">No applications yet</p>
            <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Applications will appear here when buyers apply for this job</p>
          </div>
        </CardContent>
      </Card>
    </div>
  </VendorDashboardLayout>
</template>

