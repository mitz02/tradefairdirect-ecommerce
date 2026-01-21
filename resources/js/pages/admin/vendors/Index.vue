<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Store, Search, Eye, CheckCircle, XCircle, AlertCircle, CreditCard } from 'lucide-vue-next'
import { ref } from 'vue'

const props = defineProps({
  vendors: {
    type: Object,
    default: () => ({})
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
  searchForm.get('/admin/vendors', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getStatusColor = (status) => {
  const colors = {
    'active': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'suspended': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'rejected': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <!-- Header -->
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Vendors Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage all vendors on the platform</p>
        </div>
        <Button @click="router.visit('/admin/vendors/applications')" variant="outline">
          <AlertCircle class="h-4 w-4 mr-2" />
          View Applications
        </Button>
      </div>

      <!-- Filters -->
      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1">
              <div class="relative">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <Input
                  v-model="searchForm.search"
                  type="text"
                  placeholder="Search vendors..."
                  class="pl-10"
                  @keyup.enter="applyFilters"
                />
              </div>
            </div>
            <select
              v-model="searchForm.status"
              @change="applyFilters"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="active">Active</option>
              <option value="pending">Pending</option>
              <option value="suspended">Suspended</option>
              <option value="rejected">Rejected</option>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <!-- Vendors Table -->
      <Card>
        <CardHeader>
          <CardTitle>All Vendors ({{ vendors.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Store Name</th>
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Owner</th>
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Email</th>
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Status</th>
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Verified</th>
                  <th class="text-left p-3 text-sm font-medium text-gray-700 dark:text-gray-300">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="vendor in vendors.data" :key="vendor.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Store class="h-4 w-4 text-[#F68B1E]" />
                      <span class="font-medium text-gray-900 dark:text-white">{{ vendor.store_name }}</span>
                    </div>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ vendor.user?.name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ vendor.user?.email || 'N/A' }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(vendor.status)]">
                      {{ vendor.status }}
                    </span>
                  </td>
                  <td class="p-3">
                    <span v-if="vendor.is_verified" class="text-green-600 dark:text-green-400">
                      <CheckCircle class="h-4 w-4" />
                    </span>
                    <span v-else class="text-gray-400">
                      <XCircle class="h-4 w-4" />
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button @click="router.visit(`/admin/vendors/${vendor.id}`)" variant="ghost" size="sm">
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button @click="router.visit(`/admin/vendors/${vendor.id}/payouts`)" variant="ghost" size="sm">
                        <CreditCard class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div v-if="vendors.links && vendors.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in vendors.links"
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
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

