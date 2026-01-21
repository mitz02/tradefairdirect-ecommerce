<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Truck, Search, Eye, CheckCircle, XCircle, Clock, AlertCircle } from 'lucide-vue-next'

const props = defineProps({
  logistics: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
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
  searchForm.get('/admin/kyc/logistics', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getStatusColor = (status) => {
  const colors = {
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'suspended': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const getStatusIcon = (status) => {
  if (status === 'approved') return CheckCircle
  if (status === 'pending') return Clock
  if (status === 'rejected') return XCircle
  return AlertCircle
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Logistics KYC Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Review and manage logistics KYC submissions</p>
        </div>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <form @submit.prevent="applyFilters" class="flex gap-4">
            <div class="flex-1">
              <Input
                v-model="searchForm.search"
                placeholder="Search by name, phone, ID number, or email..."
                class="w-full"
              />
            </div>
            <select
              v-model="searchForm.status"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
            </select>
            <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
              <Search class="h-4 w-4 mr-2" />
              Filter
            </Button>
          </form>
        </CardContent>
      </Card>

      <!-- Logistics List -->
      <div v-if="logistics.data && logistics.data.length > 0" class="space-y-4">
        <Card
          v-for="logistic in logistics.data"
          :key="logistic.id"
          class="hover:shadow-lg transition-shadow"
        >
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-4">
                  <Truck class="h-5 w-5 text-[#F68B1E]" />
                  <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                      {{ logistic.user?.name || 'N/A' }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      {{ logistic.phone || 'N/A' }} • {{ logistic.user?.email || 'N/A' }}
                    </p>
                  </div>
                  <span
                    :class="[
                      'px-3 py-1 rounded-full text-xs font-medium flex items-center gap-1',
                      getStatusColor(logistic.status)
                    ]"
                  >
                    <component :is="getStatusIcon(logistic.status)" class="h-3 w-3" />
                    {{ logistic.status.toUpperCase() }}
                  </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">ID Type</p>
                    <p class="font-medium">{{ logistic.government_id_type || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">ID Number</p>
                    <p class="font-medium">{{ logistic.government_id_number || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">Coverage</p>
                    <p class="font-medium">
                      {{ logistic.delivery_coverage?.replace('_', ' ').toUpperCase() || 'N/A' }}
                    </p>
                  </div>
                </div>
              </div>

              <div class="flex gap-2 ml-4">
                <Button
                  variant="outline"
                  size="sm"
                  @click="router.visit(`/admin/kyc/logistics/${logistic.id}`)"
                >
                  <Eye class="h-4 w-4 mr-2" />
                  View Details
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="logistics.links && logistics.links.length > 3" class="flex justify-center gap-2 mt-6">
          <Button
            v-for="link in logistics.links"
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

      <!-- Empty State -->
      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Truck class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No KYC Submissions</h3>
          <p class="text-gray-500 dark:text-gray-400">No logistics KYC submissions found.</p>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

