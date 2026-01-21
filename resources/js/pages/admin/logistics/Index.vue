<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Truck, Search, Eye, CheckCircle, XCircle, AlertCircle, Users, Package, DollarSign } from 'lucide-vue-next'

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const props = defineProps({
  logistics: {
    type: Object,
    default: () => ({})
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
  searchForm.get('/admin/logistics', {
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

const approveLogistics = (id) => {
  router.post(`/admin/logistics/${id}/approve`, {}, {
    preserveScroll: true,
  })
}

const rejectLogistics = (id) => {
  if (confirm('Are you sure you want to reject this logistics user?')) {
    router.post(`/admin/logistics/${id}/reject`, {}, {
      preserveScroll: true,
    })
  }
}

const suspendLogistics = (id) => {
  if (confirm('Are you sure you want to suspend this logistics user?')) {
    router.post(`/admin/logistics/${id}/suspend`, {}, {
      preserveScroll: true,
    })
  }
}

const activateLogistics = (id) => {
  router.post(`/admin/logistics/${id}/activate`, {}, {
    preserveScroll: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-[#FFF8F0] dark:bg-gray-900 min-h-screen">
      <!-- Breadcrumbs -->
      <div class="mb-4 flex items-center justify-between">
        <div class="text-sm text-gray-600 dark:text-gray-400">
          <span class="font-medium text-gray-900 dark:text-white">tradefair-direct.ng</span> > Logistics Management
        </div>
      </div>

      <!-- Header -->
      <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-2">Logistics Management</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage all logistics/dispatchers on the platform</p>
      </div>

      <!-- Statistics - Diamond Pattern Design -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Logistics -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-purple-50 via-purple-100 to-transparent dark:from-purple-900/10 dark:via-purple-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,20 160,80 100,140 40,80" fill="currentColor" class="text-purple-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Logistics</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-purple-400 to-purple-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Users class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.total || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">All logistics users</p>
            <!-- Diamond pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.total / 10) ? 'bg-purple-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Approved -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-green-50 via-emerald-100 to-transparent dark:from-green-900/10 dark:via-emerald-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,20 160,80 100,140 40,80" fill="currentColor" class="text-green-500" />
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
            <p class="text-xs text-gray-500 dark:text-gray-400">Active logistics</p>
            <!-- Diamond pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.approved / stats.total) * 10 : 0) ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Pending -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-yellow-50 via-amber-100 to-transparent dark:from-yellow-900/10 dark:via-amber-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,20 160,80 100,140 40,80" fill="currentColor" class="text-yellow-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-yellow-400 to-amber-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <AlertCircle class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.pending || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Awaiting approval</p>
            <!-- Diamond pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.total > 0 ? (stats.pending / stats.total) * 10 : 0) ? 'bg-yellow-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Total Orders -->
        <Card class="relative overflow-hidden border-0 shadow-xl hover:shadow-2xl transition-all duration-300 bg-white dark:bg-gray-800 group">
          <div class="absolute inset-0 bg-gradient-to-br from-blue-50 via-blue-100 to-transparent dark:from-blue-900/10 dark:via-blue-800/10"></div>
          <div class="absolute top-0 right-0 w-40 h-40 opacity-10">
            <svg viewBox="0 0 200 200" class="w-full h-full">
              <polygon points="100,20 160,80 100,140 40,80" fill="currentColor" class="text-blue-500" />
            </svg>
          </div>
          <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2 relative z-10">
            <CardTitle class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Orders</CardTitle>
            <div class="h-12 w-12 rounded-xl bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
              <Package class="h-6 w-6 text-white" />
            </div>
          </CardHeader>
          <CardContent class="relative z-10">
            <div class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ stats.total_orders || 0 }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">Completed deliveries</p>
            <!-- Diamond pattern progress -->
            <div class="mt-4 flex items-center gap-1">
              <div v-for="i in 10" :key="i" 
                   class="flex-1 h-2 rounded-full"
                   :class="i <= (stats.total_orders / 100) ? 'bg-blue-500' : 'bg-gray-200 dark:bg-gray-700'">
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card class="mb-6 border-0 shadow-lg">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search logistics..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <select
              v-model="searchForm.status"
              @change="applyFilters"
              class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800"
            >
              <option value="">All Status</option>
              <option value="approved">Approved</option>
              <option value="pending">Pending</option>
              <option value="rejected">Rejected</option>
              <option value="suspended">Suspended</option>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <Card class="border-0 shadow-lg">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white text-xl">All Logistics ({{ logistics.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Name</th>
                  <th class="text-left p-3 text-sm font-medium">Phone</th>
                  <th class="text-left p-3 text-sm font-medium">Email</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Deliveries</th>
                  <th class="text-left p-3 text-sm font-medium">Rating</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="logistic in logistics.data" :key="logistic.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ logistic.user?.name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ logistic.phone }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ logistic.email || 'N/A' }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusColor(logistic.status)]">
                      {{ logistic.status }}
                    </span>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ logistic.completed_deliveries || 0 }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">
                    {{ Number(logistic.average_rating || 0).toFixed(1) }} ⭐
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button @click="router.visit(`/admin/logistics/${logistic.id}`)" variant="ghost" size="sm">
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="logistic.status === 'pending'"
                        @click="approveLogistics(logistic.id)"
                        variant="ghost"
                        size="sm"
                        class="text-green-600"
                      >
                        <CheckCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="logistic.status === 'pending'"
                        @click="rejectLogistics(logistic.id)"
                        variant="ghost"
                        size="sm"
                        class="text-red-600"
                      >
                        <XCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="logistic.status === 'approved'"
                        @click="suspendLogistics(logistic.id)"
                        variant="ghost"
                        size="sm"
                        class="text-red-600"
                      >
                        <AlertCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="logistic.status === 'suspended'"
                        @click="activateLogistics(logistic.id)"
                        variant="ghost"
                        size="sm"
                        class="text-green-600"
                      >
                        <CheckCircle class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div v-if="logistics.links && logistics.links.length > 3" class="mt-4 flex justify-center">
            <div class="flex gap-2">
              <Button
                v-for="link in logistics.links"
                :key="link.label"
                @click="link.url ? router.visit(link.url) : null"
                :disabled="!link.url"
                variant="outline"
                size="sm"
                :class="link.active ? 'bg-[#F68B1E] text-white border-[#F68B1E]' : ''"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

