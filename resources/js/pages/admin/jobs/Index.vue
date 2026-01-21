<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Briefcase, Search, Eye, CheckCircle, XCircle, Edit, Trash2, Clock, DollarSign, Settings, Users } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  jobs: {
    type: Object,
    default: () => ({ data: [], links: [], meta: {} })
  },
  filters: {
    type: Object,
    default: () => ({})
  }
})

const filterForm = useForm({
  search: props.filters.search || '',
  approval_status: props.filters.approval_status || '',
  payment_status: props.filters.payment_status || '',
  status: props.filters.status || '',
})

const rejectReason = ref('')
const rejectJobId = ref(null)
const showRejectModal = ref(false)

const applyFilters = () => {
  filterForm.get('/admin/jobs', {
    preserveState: true,
    preserveScroll: true,
  })
}

const getApprovalStatusColor = (status) => {
  const colors = {
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const getStatusColor = (status) => {
  const colors = {
    'open': 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
    'closed': 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300',
  }
  return colors[status] || 'bg-gray-100 text-gray-800'
}

const formatCurrency = (amount, currency = 'NGN') => {
  if (!amount && amount !== 0) return 'N/A'
  
  const localeMap = {
    'NGN': 'en-NG',
    'USD': 'en-US',
    'GBP': 'en-GB',
    'EUR': 'de-DE' // Using German locale for EUR formatting
  }
  const locale = localeMap[currency] || 'en-NG'
  
  try {
    return new Intl.NumberFormat(locale, {
      style: 'currency',
      currency: currency,
      minimumFractionDigits: 0,
      maximumFractionDigits: 2
    }).format(parseFloat(amount) || 0)
  } catch (error) {
    // Fallback to simple formatting if Intl fails
    const symbolMap = {
      'NGN': '₦',
      'USD': '$',
      'GBP': '£',
      'EUR': '€'
    }
    const symbol = symbolMap[currency] || currency
    return `${symbol}${parseFloat(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}`
  }
}

const formatSalaryRange = (job) => {
  const currency = job.salary_currency || 'NGN'
  
  // Fixed salary
  if (job.salary_type === 'fixed' && job.salary_amount) {
    return formatCurrency(job.salary_amount, currency)
  }
  
  // Salary range
  if (job.salary_type === 'range') {
    if (job.salary_min && job.salary_max) {
      const minFormatted = formatCurrency(job.salary_min, currency)
      const maxFormatted = formatCurrency(job.salary_max, currency)
      return `${minFormatted} - ${maxFormatted}`
    } else if (job.salary_min && job.salary_min > 0) {
      return `${formatCurrency(job.salary_min, currency)}+`
    } else if (job.salary_max && job.salary_max > 0) {
      return `Up to ${formatCurrency(job.salary_max, currency)}`
    }
  }
  
  // Legacy support (for jobs without salary_type)
  if ((!job.salary_min || job.salary_min === 0) && (!job.salary_max || job.salary_max === 0) && !job.salary_amount) {
    return 'Not specified'
  }
  
  if (job.salary_min && job.salary_max) {
    const minFormatted = formatCurrency(job.salary_min, currency)
    const maxFormatted = formatCurrency(job.salary_max, currency)
    return `${minFormatted} - ${maxFormatted}`
  } else if (job.salary_min && job.salary_min > 0) {
    return `${formatCurrency(job.salary_min, currency)}+`
  } else if (job.salary_max && job.salary_max > 0) {
    return `Up to ${formatCurrency(job.salary_max, currency)}`
  }
  
  return 'Not specified'
}

const getVendorLogo = (vendor) => {
  if (!vendor || !vendor.store_logo) return null
  const logo = vendor.store_logo
  if (logo.startsWith('http')) return logo
  if (logo.startsWith('/')) return logo
  return `/storage/${logo}`
}

const formatDate = (dateString) => {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', { 
    year: 'numeric', 
    month: 'short', 
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const approveJob = (jobId) => {
  router.post(`/admin/jobs/${jobId}/approve`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job approved successfully!')
    },
    onError: () => {
      toast.error('Failed to approve job.')
    }
  })
}

const openRejectModal = (jobId) => {
  rejectJobId.value = jobId
  rejectReason.value = ''
  showRejectModal.value = true
}

const closeRejectModal = () => {
  showRejectModal.value = false
  rejectJobId.value = null
  rejectReason.value = ''
}

const rejectJob = () => {
  if (!rejectReason.value.trim()) {
    toast.error('Please provide a rejection reason.')
    return
  }

  router.post(`/admin/jobs/${rejectJobId.value}/reject`, {
    rejection_reason: rejectReason.value
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job rejected successfully!')
      closeRejectModal()
    },
    onError: () => {
      toast.error('Failed to reject job.')
    }
  })
}

const editJob = (jobId) => {
  router.visit(`/admin/jobs/${jobId}/edit`)
}

const deleteJob = (jobId) => {
  if (!confirm('Are you sure you want to delete this job? This action cannot be undone.')) {
    return
  }

  router.delete(`/admin/jobs/${jobId}`, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job deleted successfully!')
    },
    onError: () => {
      toast.error('Failed to delete job.')
    }
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 bg-gradient-to-br from-orange-50 via-white to-red-50 min-h-screen">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Jobs Management</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Manage all vendor job postings</p>
        </div>
      </div>

      <!-- Filters -->
      <Card class="mb-6 shadow-lg">
        <CardHeader>
          <CardTitle class="text-gray-900 dark:text-white">Filters</CardTitle>
        </CardHeader>
        <CardContent>
          <form @submit.prevent="applyFilters" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Search</label>
              <div class="relative">
                <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
                <Input
                  v-model="filterForm.search"
                  placeholder="Search by title, description, or department..."
                  class="pl-10"
                />
              </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Approval Status</label>
                <select
                  v-model="filterForm.approval_status"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                  <option value="">All Statuses</option>
                  <option value="pending">Pending</option>
                  <option value="approved">Approved</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Status</label>
                <select
                  v-model="filterForm.payment_status"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                  <option value="">All</option>
                  <option value="paid">Paid</option>
                  <option value="unpaid">Unpaid</option>
                </select>
              </div>
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Job Status</label>
                <select
                  v-model="filterForm.status"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                  <option value="">All</option>
                  <option value="open">Open</option>
                  <option value="closed">Closed</option>
                </select>
              </div>
            </div>
            <div class="flex items-end">
              <Button type="submit" :disabled="filterForm.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 text-white">
                <Search class="h-4 w-4 mr-2" />
                Apply Filters
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Jobs Table -->
      <Card class="shadow-lg">
        <CardHeader>
          <div class="flex items-center justify-between">
            <CardTitle class="text-gray-900 dark:text-white">All Jobs ({{ jobs.meta?.total || 0 }})</CardTitle>
            <Button
              @click="router.visit('/admin/jobs/settings')"
              variant="outline"
              class="flex items-center gap-2"
            >
              <Settings class="h-4 w-4" />
              Job Settings
            </Button>
          </div>
        </CardHeader>
        <CardContent>
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Job Title</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Vendor</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Department</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Salary Range</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Status</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Approval</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Payment</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Applicants</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Posted</th>
                  <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="job in jobs.data" :key="job.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                  <td class="px-4 py-4">
                    <div class="font-semibold text-gray-900 dark:text-white">{{ job.title }}</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ job.description?.substring(0, 80) }}...</div>
                  </td>
                  <td class="px-4 py-4">
                    <div class="flex items-center gap-3">
                      <div v-if="getVendorLogo(job.vendor)" class="flex-shrink-0">
                        <img
                          :src="getVendorLogo(job.vendor)"
                          :alt="job.vendor?.store_name || 'Vendor Logo'"
                          class="w-10 h-10 rounded-lg object-cover border border-gray-200 dark:border-gray-700"
                          @error="$event.target.style.display = 'none'"
                        />
                      </div>
                      <div v-else class="flex-shrink-0 w-10 h-10 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center border border-gray-200 dark:border-gray-700">
                        <Briefcase class="h-5 w-5 text-gray-400" />
                      </div>
                      <div class="flex-1 min-w-0">
                        <div class="text-sm text-gray-900 dark:text-white font-medium truncate">{{ job.vendor?.store_name || 'N/A' }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ job.vendor?.user?.name || 'N/A' }}</div>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-4">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ job.department || 'N/A' }}</span>
                  </td>
                  <td class="px-4 py-4">
                    <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">{{ formatSalaryRange(job) }}</span>
                  </td>
                  <td class="px-4 py-4">
                    <span :class="['px-2 py-1 text-xs font-semibold rounded-full', getStatusColor(job.status)]">
                      {{ job.status }}
                    </span>
                  </td>
                  <td class="px-4 py-4">
                    <span :class="['px-2 py-1 text-xs font-semibold rounded-full', getApprovalStatusColor(job.approval_status)]">
                      {{ job.approval_status }}
                    </span>
                  </td>
                  <td class="px-4 py-4">
                    <div class="flex items-center gap-2">
                      <span v-if="job.is_paid && job.payment_status" class="text-green-600 dark:text-green-400 text-sm font-semibold">
                        <DollarSign class="h-4 w-4 inline" /> Paid
                      </span>
                      <span v-else-if="job.is_paid && !job.payment_status" class="text-yellow-600 dark:text-yellow-400 text-sm font-semibold">
                        <Clock class="h-4 w-4 inline" /> Pending
                      </span>
                      <span v-else class="text-gray-500 dark:text-gray-400 text-sm">Free</span>
                    </div>
                    <div v-if="job.is_paid && job.posting_price" class="text-xs text-gray-500 dark:text-gray-400">
                      {{ formatCurrency(job.posting_price, 'NGN') }}
                    </div>
                  </td>
                  <td class="px-4 py-4">
                    <div class="flex items-center gap-2">
                      <div class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                        <Users class="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        <span class="text-sm font-bold text-blue-700 dark:text-blue-300">{{ job.applications_count || 0 }}</span>
                      </div>
                    </div>
                  </td>
                  <td class="px-4 py-4">
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ formatDate(job.created_at) }}</span>
                  </td>
                  <td class="px-4 py-4">
                    <div class="flex items-center justify-end gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="router.visit(`/admin/jobs/${job.id}`)"
                        class="text-gray-600 hover:text-gray-700 hover:bg-gray-50"
                        title="View Job"
                      >
                        <Eye class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="job.approval_status === 'pending'"
                        variant="ghost"
                        size="sm"
                        @click="approveJob(job.id)"
                        class="text-green-600 hover:text-green-700 hover:bg-green-50"
                        title="Approve Job"
                      >
                        <CheckCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        v-if="job.approval_status === 'pending'"
                        variant="ghost"
                        size="sm"
                        @click="openRejectModal(job.id)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                        title="Reject Job"
                      >
                        <XCircle class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="editJob(job.id)"
                        class="text-blue-600 hover:text-blue-700 hover:bg-blue-50"
                        title="Edit Job"
                      >
                        <Edit class="h-4 w-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        @click="deleteJob(job.id)"
                        class="text-red-600 hover:text-red-700 hover:bg-red-50"
                        title="Delete Job"
                      >
                        <Trash2 class="h-4 w-4" />
                      </Button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Empty State -->
          <div v-if="jobs.data?.length === 0" class="text-center py-12">
            <Briefcase class="h-16 w-16 text-gray-400 mx-auto mb-4" />
            <p class="text-gray-500 dark:text-gray-400 text-lg font-semibold">No jobs found</p>
            <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Try adjusting your filters</p>
          </div>

          <!-- Pagination -->
          <div v-if="jobs.links && jobs.links.length > 3" class="mt-6 flex items-center justify-between">
            <div class="text-sm text-gray-700 dark:text-gray-300">
              Showing {{ jobs.meta?.from || 0 }} to {{ jobs.meta?.to || 0 }} of {{ jobs.meta?.total || 0 }} jobs
            </div>
            <div class="flex gap-2">
              <Button
                v-for="link in jobs.links"
                :key="link.label"
                :disabled="!link.url || link.active"
                @click="link.url && router.visit(link.url)"
                :class="[
                  'px-3 py-2 text-sm',
                  link.active ? 'bg-[#F68B1E] text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
                  !link.url ? 'opacity-50 cursor-not-allowed' : ''
                ]"
                v-html="link.label"
              />
            </div>
          </div>
        </CardContent>
      </Card>

      <!-- Reject Modal -->
      <div
        v-if="showRejectModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
        @click.self="closeRejectModal"
      >
        <Card class="w-full max-w-md shadow-2xl">
          <CardHeader>
            <CardTitle class="text-gray-900 dark:text-white">Reject Job</CardTitle>
          </CardHeader>
          <CardContent>
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                  Rejection Reason <span class="text-red-500">*</span>
                </label>
                <textarea
                  v-model="rejectReason"
                  rows="4"
                  class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"
                  placeholder="Please provide a reason for rejecting this job..."
                ></textarea>
              </div>
              <div class="flex gap-2 justify-end">
                <Button variant="outline" @click="closeRejectModal">Cancel</Button>
                <Button @click="rejectJob" class="bg-red-600 hover:bg-red-700 text-white">Reject Job</Button>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

