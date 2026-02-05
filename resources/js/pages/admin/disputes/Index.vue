<script setup>
import { ref, watch } from 'vue'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { Link, router, useForm } from '@inertiajs/vue3'
import { Scale, Search, Eye, AlertCircle, RotateCcw } from 'lucide-vue-next'

const props = defineProps({
  disputes: {
    type: Object,
    default: () => ({ data: [], total: 0 })
  },
  returns: {
    type: Object,
    default: () => ({ data: [], total: 0 })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const activeTab = ref(props.filters.tab || 'disputes')

const searchForm = useForm({
  search: props.filters.search || '',
  status: props.filters.status || '',
  tab: activeTab.value
})

watch(activeTab, (tab) => {
  searchForm.tab = tab
  applyFilters()
})

const applyFilters = () => {
  router.get('/admin/disputes', {
    tab: activeTab.value,
    search: searchForm.search || undefined,
    status: searchForm.status || undefined,
  }, { preserveState: true, preserveScroll: true })
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getDisputeStatusColor = (status) => {
  const colors = {
    open: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    under_review: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    resolved: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
    closed: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const getReturnStatusColor = (status) => {
  const colors = {
    pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
    approved: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
    refunded: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Disputes & Refunds</h1>
        <p class="text-gray-600 dark:text-gray-400">Manage buyer disputes and return requests</p>
      </div>

      <div class="flex gap-2 mb-6">
        <button
          @click="activeTab = 'disputes'"
          :class="[
            'px-4 py-2 rounded-lg font-medium transition-colors',
            activeTab === 'disputes'
              ? 'bg-orange-600 text-white'
              : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'
          ]"
        >
          <AlertCircle class="h-4 w-4 inline mr-2" />
          Disputes ({{ disputes.total || 0 }})
        </button>
        <button
          @click="activeTab = 'returns'"
          :class="[
            'px-4 py-2 rounded-lg font-medium transition-colors',
            activeTab === 'returns'
              ? 'bg-orange-600 text-white'
              : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'
          ]"
        >
          <RotateCcw class="h-4 w-4 inline mr-2" />
          Return Requests ({{ returns.total || 0 }})
        </button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-col md:flex-row gap-4">
            <div class="flex-1 relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                :placeholder="activeTab === 'disputes' ? 'Search disputes...' : 'Search returns...'"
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
              <template v-if="activeTab === 'disputes'">
                <option value="open">Open</option>
                <option value="under_review">Under Review</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
                <option value="rejected">Rejected</option>
              </template>
              <template v-else>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="refunded">Refunded</option>
              </template>
            </select>
            <Button @click="applyFilters">Filter</Button>
          </div>
        </CardContent>
      </Card>

      <!-- Disputes Tab -->
      <Card v-if="activeTab === 'disputes'">
        <CardHeader>
          <CardTitle>Buyer Disputes</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Dispute #</th>
                  <th class="text-left p-3 text-sm font-medium">Buyer</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Subject</th>
                  <th class="text-left p-3 text-sm font-medium">Order</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Date</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="d in disputes.data" :key="d.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ d.dispute_number }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ d.buyer?.name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ d.vendor?.store_name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400 max-w-[200px] truncate">{{ d.subject }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ d.order?.order_number || 'N/A' }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded text-xs font-medium', getDisputeStatusColor(d.status)]">
                      {{ d.status }}
                    </span>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">{{ new Date(d.created_at).toLocaleDateString() }}</td>
                  <td class="p-3">
                    <Link :href="`/admin/disputes/disputes/${d.id}`">
                      <Button variant="outline" size="sm">
                        <Eye class="h-4 w-4 mr-1" />
                        View
                      </Button>
                    </Link>
                  </td>
                </tr>
                <tr v-if="!disputes.data?.length">
                  <td colspan="8" class="p-8 text-center text-gray-500 dark:text-gray-400">No disputes found</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="disputes.links" class="mt-4 flex justify-center gap-2">
            <template v-for="(link, i) in disputes.links" :key="i">
              <Link
                v-if="link.url"
                :href="link.url"
                :class="['px-3 py-1 rounded', link.active ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 hover:bg-gray-200']"
                v-html="link.label"
              />
            </template>
          </div>
        </CardContent>
      </Card>

      <!-- Returns Tab -->
      <Card v-if="activeTab === 'returns'">
        <CardHeader>
          <CardTitle>Return Requests</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Request #</th>
                  <th class="text-left p-3 text-sm font-medium">Customer</th>
                  <th class="text-left p-3 text-sm font-medium">Vendor</th>
                  <th class="text-left p-3 text-sm font-medium">Amount</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Date</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="r in returns.data" :key="r.id" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ r.request_number }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ r.buyer?.name || r.customer_name || 'N/A' }}</td>
                  <td class="p-3 text-gray-600 dark:text-gray-400">{{ r.vendor?.store_name || 'N/A' }}</td>
                  <td class="p-3 font-medium text-gray-900 dark:text-white">{{ formatCurrency(r.amount) }}</td>
                  <td class="p-3">
                    <span :class="['px-2 py-1 rounded text-xs font-medium', getReturnStatusColor(r.status)]">
                      {{ r.status }}
                    </span>
                  </td>
                  <td class="p-3 text-gray-600 dark:text-gray-400 text-sm">{{ new Date(r.requested_at || r.created_at).toLocaleDateString() }}</td>
                  <td class="p-3">
                    <Link :href="`/admin/disputes/returns/${r.id}`">
                      <Button variant="outline" size="sm">
                        <Eye class="h-4 w-4 mr-1" />
                        View
                      </Button>
                    </Link>
                  </td>
                </tr>
                <tr v-if="!returns.data?.length">
                  <td colspan="7" class="p-8 text-center text-gray-500 dark:text-gray-400">No return requests found</td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-if="returns.links" class="mt-4 flex justify-center gap-2">
            <template v-for="(link, i) in returns.links" :key="i">
              <Link
                v-if="link.url"
                :href="link.url"
                :class="['px-3 py-1 rounded', link.active ? 'bg-orange-600 text-white' : 'bg-gray-100 dark:bg-gray-800 hover:bg-gray-200']"
                v-html="link.label"
              />
            </template>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>
