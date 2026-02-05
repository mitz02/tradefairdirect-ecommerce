<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Sparkles, Search, Eye, Plus, Trash2, Edit, Clock, TrendingUp, MousePointerClick, CheckCircle, XCircle } from 'lucide-vue-next'
import { PLACEHOLDER_PRODUCT } from '@/lib/constants'

const props = defineProps({
  sponsoredProducts: {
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
  approval_status: props.filters.approval_status || '',
})

const applyFilters = () => {
  searchForm.get('/admin/sponsored-products', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getApprovalLabel = (sp) => {
  if (!sp.vendor_id) return { label: '—', color: 'bg-gray-100 dark:bg-gray-700 text-gray-600' }
  const s = sp.approval_status || 'pending'
  if (s === 'approved') return { label: 'Approved', color: 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' }
  if (s === 'rejected') return { label: 'Rejected', color: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300' }
  return { label: 'Pending', color: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300' }
}

const formatDate = (date) => {
  if (!date) return 'N/A'
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const isActive = (sponsoredProduct) => {
  if (!sponsoredProduct.is_active) return false
  const now = new Date()
  const start = new Date(sponsoredProduct.start_date)
  const end = new Date(sponsoredProduct.end_date)
  return now >= start && now <= end
}

const getStatus = (sponsoredProduct) => {
  if (!sponsoredProduct.is_active) return { label: 'Inactive', color: 'bg-gray-500' }
  const now = new Date()
  const start = new Date(sponsoredProduct.start_date)
  const end = new Date(sponsoredProduct.end_date)
  
  if (now < start) return { label: 'Upcoming', color: 'bg-blue-500' }
  if (now > end) return { label: 'Ended', color: 'bg-gray-500' }
  return { label: 'Active', color: 'bg-green-500' }
}

const getCTR = (sponsoredProduct) => {
  if (!sponsoredProduct.impressions || sponsoredProduct.impressions === 0) return '0.00%'
  const ctr = (sponsoredProduct.clicks / sponsoredProduct.impressions) * 100
  return ctr.toFixed(2) + '%'
}

const deleteSponsoredProduct = (sponsoredProductId) => {
  if (confirm('Are you sure you want to delete this sponsored product?')) {
    router.delete(`/admin/sponsored-products/${sponsoredProductId}`, {
      preserveScroll: true,
    })
  }
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Sponsored Products Management</h1>
          <p class="text-gray-600 dark:text-gray-400">Manage sponsored product placements and campaigns</p>
        </div>
        <Button @click="router.visit('/admin/sponsored-products/create')">
          <Plus class="h-4 w-4 mr-2" />
          Create Sponsored Product
        </Button>
      </div>

      <Card class="mb-6">
        <CardContent class="pt-6">
          <div class="flex flex-wrap gap-4 items-end">
            <div class="flex-1 min-w-[200px] relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="searchForm.search"
                type="text"
                placeholder="Search by product name..."
                class="pl-10"
                @keyup.enter="applyFilters"
              />
            </div>
            <div class="w-40">
              <select
                v-model="searchForm.approval_status"
                class="w-full rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-sm"
              >
                <option value="">All</option>
                <option value="vendor_paid">Vendor-paid only</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
              </select>
            </div>
            <Button @click="applyFilters">Search</Button>
          </div>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>All Sponsored Products ({{ sponsoredProducts.total || 0 }})</CardTitle>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b dark:border-gray-700">
                  <th class="text-left p-3 text-sm font-medium">Product</th>
                  <th class="text-left p-3 text-sm font-medium">Source</th>
                  <th class="text-left p-3 text-sm font-medium">Approval</th>
                  <th class="text-left p-3 text-sm font-medium">Amount paid</th>
                  <th class="text-left p-3 text-sm font-medium">Start Date</th>
                  <th class="text-left p-3 text-sm font-medium">End Date</th>
                  <th class="text-left p-3 text-sm font-medium">Position</th>
                  <th class="text-left p-3 text-sm font-medium">Performance</th>
                  <th class="text-left p-3 text-sm font-medium">Status</th>
                  <th class="text-left p-3 text-sm font-medium">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="sponsoredProducts.data && sponsoredProducts.data.length === 0" class="border-b dark:border-gray-700">
                  <td colspan="10" class="p-8 text-center text-gray-500">
                    No sponsored products found. Create your first sponsored product!
                  </td>
                </tr>
                <tr
                  v-for="sponsoredProduct in sponsoredProducts.data"
                  :key="sponsoredProduct.id"
                  class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800"
                >
                  <td class="p-3">
                    <div class="flex items-center gap-3">
                      <img
                        :src="productImageUrl(sponsoredProduct)"
                        :alt="sponsoredProduct.product?.name"
                        class="w-10 h-10 rounded object-cover bg-gray-100 flex-shrink-0"
                        @error="(e) => { e.target.onerror = null; e.target.src = PLACEHOLDER_PRODUCT }"
                      />
                      <div>
                        <div class="font-medium text-gray-900 dark:text-white">
                          {{ sponsoredProduct.product?.name || 'Unknown Product' }}
                        </div>
                        <div class="text-sm text-gray-500">
                          {{ sponsoredProduct.product?.vendor?.store_name || 'N/A' }}
                        </div>
                      </div>
                    </div>
                  </td>
                  <td class="p-3 text-sm">
                    <span v-if="sponsoredProduct.vendor_id" class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded text-xs">
                      Vendor-purchased
                    </span>
                    <span v-else class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded text-xs">
                      Admin-created
                    </span>
                  </td>
                  <td class="p-3 text-sm">
                    <span :class="['px-2 py-1 rounded text-xs font-medium', getApprovalLabel(sponsoredProduct).color]">
                      {{ getApprovalLabel(sponsoredProduct).label }}
                    </span>
                    <div v-if="sponsoredProduct.vendor_id && sponsoredProduct.approval_status === 'pending'" class="flex gap-1 mt-2">
                      <Button
                        variant="outline"
                        size="sm"
                        class="text-green-600 border-green-300 hover:bg-green-50"
                        @click="router.post(`/admin/sponsored-products/${sponsoredProduct.id}/approve`)"
                      >
                        <CheckCircle class="h-3.5 w-3.5 mr-0.5" /> Approve
                      </Button>
                      <Button
                        variant="outline"
                        size="sm"
                        class="text-red-600 border-red-300 hover:bg-red-50"
                        @click="router.post(`/admin/sponsored-products/${sponsoredProduct.id}/reject`)"
                      >
                        <XCircle class="h-3.5 w-3.5 mr-0.5" /> Reject
                      </Button>
                    </div>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    {{ sponsoredProduct.amount_paid != null ? new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(sponsoredProduct.amount_paid) : '—' }}
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                      <Clock class="h-3 w-3" />
                      {{ formatDate(sponsoredProduct.start_date) }}
                    </div>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                      <Clock class="h-3 w-3" />
                      {{ formatDate(sponsoredProduct.end_date) }}
                    </div>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded text-xs">
                      Position {{ sponsoredProduct.position }}
                    </span>
                  </td>
                  <td class="p-3 text-sm text-gray-600 dark:text-gray-400">
                    <div class="space-y-1">
                      <div class="flex items-center gap-1">
                        <MousePointerClick class="h-3 w-3" />
                        <span>{{ sponsoredProduct.clicks || 0 }} clicks</span>
                      </div>
                      <div class="flex items-center gap-1">
                        <TrendingUp class="h-3 w-3" />
                        <span>{{ sponsoredProduct.impressions || 0 }} views</span>
                      </div>
                      <div class="text-xs text-gray-500">
                        CTR: {{ getCTR(sponsoredProduct) }}
                      </div>
                    </div>
                  </td>
                  <td class="p-3">
                    <span 
                      :class="[
                        'px-2 py-1 text-xs rounded-full text-white',
                        getStatus(sponsoredProduct).color
                      ]"
                    >
                      {{ getStatus(sponsoredProduct).label }}
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="router.visit(`/admin/sponsored-products/${sponsoredProduct.id}`)"
                      >
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="router.visit(`/admin/sponsored-products/${sponsoredProduct.id}/edit`)"
                      >
                        <Edit class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="deleteSponsoredProduct(sponsoredProduct.id)"
                      >
                        <Trash2 class="h-4 w-4 text-red-500" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div v-if="sponsoredProducts.links && sponsoredProducts.links.length > 3" class="mt-6 flex justify-center">
            <div class="flex gap-2">
              <template v-for="(link, index) in sponsoredProducts.links" :key="index">
                <button
                  v-if="link.url"
                  @click="router.visit(link.url)"
                  v-html="link.label"
                  :class="[
                    'px-3 py-2 rounded-md text-sm',
                    link.active ? 'bg-[#F68B1E] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                  ]"
                ></button>
                <span
                  v-else
                  v-html="link.label"
                  class="px-3 py-2 text-gray-500"
                ></span>
              </template>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>

