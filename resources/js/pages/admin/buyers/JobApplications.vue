<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Briefcase, ArrowLeft, Eye } from 'lucide-vue-next'

const props = defineProps({
  applications: {
    type: Object,
    default: () => ({})
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const getStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800',
    'reviewed': 'bg-blue-100 text-blue-800',
    'accepted': 'bg-green-100 text-green-800',
    'rejected': 'bg-red-100 text-red-800',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/buyers')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Buyers
      </Button>

      <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Job Applications</h1>
      <p class="text-gray-600 dark:text-gray-400 mb-6">View all job applications from buyers</p>

      <div v-if="applications && (applications.data || applications).length > 0" class="grid gap-4">
        <Card v-for="application in (applications.data || applications)" :key="application.id">
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-3 mb-2">
                  <Briefcase class="h-5 w-5 text-[#F68B1E]" />
                  <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ application.job?.title || 'N/A' }}</h3>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Buyer</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.buyer?.name || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Vendor</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ application.job?.vendor?.store_name || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Status</p>
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(application.status)]">
                      {{ application.status }}
                    </span>
                  </div>
                  <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Applied</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ new Date(application.created_at).toLocaleDateString() }}</p>
                  </div>
                </div>
              </div>
              <Button @click="router.visit(`/admin/buyers/${application.buyer_id}`)" variant="outline" size="sm" class="ml-4">
                <Eye class="h-4 w-4 mr-2" />
                View Buyer
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
      <div v-else class="text-center py-12">
        <Briefcase class="h-12 w-12 text-gray-400 mx-auto mb-4" />
        <p class="text-gray-600 dark:text-gray-400">No job applications found.</p>
      </div>

      <div v-if="applications && applications.links && applications.links.length > 3" class="mt-6 flex justify-center">
        <div class="flex gap-2">
          <Button
            v-for="link in applications.links"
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
    </div>
  </AdminDashboardLayout>
</template>

