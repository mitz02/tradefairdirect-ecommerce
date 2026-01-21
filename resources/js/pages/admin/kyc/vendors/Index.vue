<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Store, Search, Eye, CheckCircle, XCircle, Clock, AlertCircle, FileCheck, Users } from 'lucide-vue-next'

const props = defineProps({
  vendors: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  stats: {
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
  searchForm.get('/admin/kyc/vendors', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getStatusColor = (status) => {
  const colors = {
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'submitted': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
    'pending': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const getStatusIcon = (status) => {
  if (status === 'approved') return CheckCircle
  if (status === 'submitted') return Clock
  if (status === 'rejected') return XCircle
  return AlertCircle
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > KYC > Vendor KYC
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Vendor KYC Management</h1>
        <p class="text-gray-600 dark:text-gray-400">Review and manage vendor KYC submissions</p>
      </div>

      <!-- Statistics - Circular Dots Pattern Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
        <!-- Total -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-indigo-50 via-indigo-100 to-transparent dark:from-indigo-900/10 dark:via-indigo-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <circle cx="50" cy="50" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="100" cy="50" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="150" cy="50" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="50" cy="100" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="100" cy="100" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="150" cy="100" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="50" cy="150" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="100" cy="150" r="8" fill="currentColor" class="text-indigo-500" />
              <circle cx="150" cy="150" r="8" fill="currentColor" class="text-indigo-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-indigo-400 to-indigo-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Users class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.total || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">All KYC submissions</p>
            <!-- Circular dots pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="w-2 h-2 rounded-full"
                   :class="i <= (stats.total / 10) ? 'bg-indigo-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-gray-50 via-gray-100 to-transparent dark:from-gray-900/10 dark:via-gray-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <circle cx="50" cy="50" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="100" cy="50" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="150" cy="50" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="50" cy="100" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="100" cy="100" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="150" cy="100" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="50" cy="150" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="100" cy="150" r="8" fill="currentColor" class="text-gray-500" />
              <circle cx="150" cy="150" r="8" fill="currentColor" class="text-gray-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-gray-400 to-gray-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Clock class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.pending || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Not submitted</p>
            <!-- Circular dots pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="w-2 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.pending / stats.total) * 10 : 0) ? 'bg-gray-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Submitted -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-yellow-50 via-amber-100 to-transparent dark:from-yellow-900/10 dark:via-amber-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <circle cx="50" cy="50" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="100" cy="50" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="150" cy="50" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="50" cy="100" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="100" cy="100" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="150" cy="100" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="50" cy="150" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="100" cy="150" r="8" fill="currentColor" class="text-yellow-500" />
              <circle cx="150" cy="150" r="8" fill="currentColor" class="text-yellow-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Submitted</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-400 to-amber-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <FileCheck class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.submitted || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Under review</p>
            <!-- Circular dots pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="w-2 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.submitted / stats.total) * 10 : 0) ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Approved -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <circle cx="50" cy="50" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="100" cy="50" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="150" cy="50" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="50" cy="100" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="100" cy="100" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="150" cy="100" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="50" cy="150" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="100" cy="150" r="8" fill="currentColor" class="text-green-500" />
              <circle cx="150" cy="150" r="8" fill="currentColor" class="text-green-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Approved</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <CheckCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.approved || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Verified vendors</p>
            <!-- Circular dots pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="w-2 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.approved / stats.total) * 10 : 0) ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Rejected -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-red-50 via-rose-100 to-transparent dark:from-red-900/10 dark:via-rose-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <circle cx="50" cy="50" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="100" cy="50" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="150" cy="50" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="50" cy="100" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="100" cy="100" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="150" cy="100" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="50" cy="150" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="100" cy="150" r="8" fill="currentColor" class="text-red-500" />
              <circle cx="150" cy="150" r="8" fill="currentColor" class="text-red-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Rejected</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-red-400 to-rose-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <XCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.rejected || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Rejected submissions</p>
            <!-- Circular dots pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="w-2 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.rejected / stats.total) * 10 : 0) ? 'bg-red-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Filters -->
      <Card class="mb-6 border-0 shadow-lg">
        <CardContent class="pt-6">
          <form @submit.prevent="applyFilters" class="flex gap-4">
            <div class="flex-1">
              <Input
                v-model="searchForm.search"
                placeholder="Search by store name, ID number, or email..."
                class="w-full"
              />
            </div>
            <select
              v-model="searchForm.status"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="pending">Pending</option>
              <option value="submitted">Submitted</option>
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

      <!-- Vendors List -->
      <div v-if="vendors.data && vendors.data.length > 0" class="space-y-4">
        <Card
          v-for="vendor in vendors.data"
          :key="vendor.id"
          class="hover:shadow-lg transition-shadow border-0 shadow-md"
        >
          <CardContent class="pt-6">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-4 mb-4">
                  <Store class="h-5 w-5 text-[#F68B1E]" />
                  <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                      {{ vendor.store_name }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      {{ vendor.user?.name || 'N/A' }} • {{ vendor.user?.email || 'N/A' }}
                    </p>
                  </div>
                  <span
                    :class="[
                      'px-3 py-1 rounded-full text-xs font-medium flex items-center gap-1',
                      getStatusColor(vendor.kyc_status)
                    ]"
                  >
                    <component :is="getStatusIcon(vendor.kyc_status)" class="h-3 w-3" />
                    {{ vendor.kyc_status.toUpperCase() }}
                  </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">ID Type</p>
                    <p class="font-medium">{{ vendor.kyc_government_id_type || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">ID Number</p>
                    <p class="font-medium">{{ vendor.kyc_government_id_number || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-gray-500 dark:text-gray-400">Submitted</p>
                    <p class="font-medium">
                      {{ vendor.kyc_submitted_at ? new Date(vendor.kyc_submitted_at).toLocaleDateString() : 'N/A' }}
                    </p>
                  </div>
                </div>

                <div v-if="vendor.kyc_rejection_reason" class="mt-4 p-3 bg-red-50 dark:bg-red-900/20 rounded-md">
                  <p class="text-sm text-red-700 dark:text-red-300">
                    <strong>Rejection Reason:</strong> {{ vendor.kyc_rejection_reason }}
                  </p>
                </div>
              </div>

              <div class="flex gap-2 ml-4">
                <Button
                  variant="outline"
                  size="sm"
                  @click="router.visit(`/admin/kyc/vendors/${vendor.id}`)"
                >
                  <Eye class="h-4 w-4 mr-2" />
                  View Details
                </Button>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pagination -->
        <div v-if="vendors.links && vendors.links.length > 3" class="flex justify-center gap-2 mt-6">
          <Button
            v-for="link in vendors.links"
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
      <Card v-else class="border-0 shadow-lg">
        <CardContent class="pt-12 pb-12 text-center">
          <Store class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No KYC Submissions</h3>
          <p class="text-gray-500 dark:text-gray-400">No vendor KYC submissions found.</p>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

