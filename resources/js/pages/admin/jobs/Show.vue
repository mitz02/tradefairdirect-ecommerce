<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Briefcase, ArrowLeft, CheckCircle, XCircle, Edit, Trash2, Clock, DollarSign, User, Building2, FileText, Calendar, Users, AlertCircle, Download, File } from 'lucide-vue-next'
import { ref } from 'vue'
import { toast } from 'sonner'

const props = defineProps({
  job: {
    type: Object,
    required: true
  }
})

const rejectReason = ref('')
const showRejectModal = ref(false)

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

const formatFileType = (type) => {
  return type.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())
}

const getFileUrl = (path) => {
  if (!path) return '#'
  if (path.startsWith('http')) return path
  if (path.startsWith('/storage/')) return path
  if (path.startsWith('/')) return path
  return `/storage/${path}`
}

const getVendorLogo = (vendor) => {
  if (!vendor || !vendor.store_logo) return null
  const logo = vendor.store_logo
  if (logo.startsWith('http')) return logo
  if (logo.startsWith('/')) return logo
  return `/storage/${logo}`
}

const approveJob = () => {
  router.post(`/admin/jobs/${props.job.id}/approve`, {}, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Job approved successfully!')
    },
    onError: () => {
      toast.error('Failed to approve job.')
    }
  })
}

const openRejectModal = () => {
  rejectReason.value = props.job.rejection_reason || ''
  showRejectModal.value = true
}

const closeRejectModal = () => {
  showRejectModal.value = false
  rejectReason.value = ''
}

const rejectJob = () => {
  if (!rejectReason.value.trim()) {
    toast.error('Please provide a rejection reason.')
    return
  }

  router.post(`/admin/jobs/${props.job.id}/reject`, {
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

const editJob = () => {
  router.visit(`/admin/jobs/${props.job.id}/edit`)
}

const deleteJob = () => {
  if (!confirm('Are you sure you want to delete this job? This action cannot be undone.')) {
    return
  }

  router.delete(`/admin/jobs/${props.job.id}`, {
    onSuccess: () => {
      toast.success('Job deleted successfully!')
      router.visit('/admin/jobs')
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
        <div class="flex items-center gap-4">
          <Button variant="ghost" @click="router.visit('/admin/jobs')" class="hover:bg-orange-100">
            <ArrowLeft class="h-4 w-4 mr-2" />
            Back to Jobs
          </Button>
          <div>
            <h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Job Details</h1>
            <p class="text-gray-600 dark:text-gray-400 mt-1">View complete job information</p>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <Button
            v-if="job.approval_status === 'pending'"
            @click="approveJob"
            class="bg-green-600 hover:bg-green-700 text-white"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Approve
          </Button>
          <Button
            v-if="job.approval_status === 'pending'"
            variant="outline"
            @click="openRejectModal"
            class="border-red-300 text-red-600 hover:bg-red-50"
          >
            <XCircle class="h-4 w-4 mr-2" />
            Reject
          </Button>
          <Button
            variant="outline"
            @click="editJob"
            class="border-blue-300 text-blue-600 hover:bg-blue-50"
          >
            <Edit class="h-4 w-4 mr-2" />
            Edit
          </Button>
          <Button
            variant="outline"
            @click="deleteJob"
            class="border-red-300 text-red-600 hover:bg-red-50"
          >
            <Trash2 class="h-4 w-4 mr-2" />
            Delete
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Job Information -->
          <Card class="shadow-lg">
            <CardHeader>
              <div class="flex items-start justify-between">
                <div>
                  <CardTitle class="text-2xl text-gray-900 dark:text-white mb-2">{{ job.title }}</CardTitle>
                  <div class="flex items-center gap-2 flex-wrap">
                    <span :class="['px-3 py-1 text-xs font-semibold rounded-full', getStatusColor(job.status)]">
                      {{ job.status }}
                    </span>
                    <span :class="['px-3 py-1 text-xs font-semibold rounded-full', getApprovalStatusColor(job.approval_status)]">
                      {{ job.approval_status }}
                    </span>
                  </div>
                </div>
              </div>
            </CardHeader>
            <CardContent class="space-y-6">
              <!-- Department -->
              <div v-if="job.department">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-1">
                  <Building2 class="h-4 w-4" />
                  <span class="font-medium">Department</span>
                </div>
                <p class="text-gray-900 dark:text-white font-semibold">{{ job.department }}</p>
              </div>

              <!-- Description -->
              <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-2">
                  <FileText class="h-4 w-4" />
                  <span class="font-medium">Description</span>
                </div>
                <div class="text-gray-900 dark:text-white whitespace-pre-wrap">{{ job.description || 'N/A' }}</div>
              </div>

              <!-- Salary Range -->
              <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-2">
                  <DollarSign class="h-4 w-4" />
                  <span class="font-medium">Salary Range</span>
                </div>
                <p class="text-lg font-semibold text-gray-900 dark:text-white">
                  {{ formatSalaryRange(job) }}
                </p>
              </div>

              <!-- Required File Types -->
              <div v-if="job.required_file_types && job.required_file_types.length > 0">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-2">
                  <FileText class="h-4 w-4" />
                  <span class="font-medium">Required File Types</span>
                </div>
                <div class="flex flex-wrap gap-2">
                  <span
                    v-for="type in job.required_file_types"
                    :key="type"
                    class="px-3 py-1 bg-orange-100 dark:bg-orange-900/20 text-orange-800 dark:text-orange-300 rounded-full text-xs font-semibold"
                  >
                    {{ formatFileType(type) }}
                  </span>
                </div>
              </div>

              <!-- Rejection Reason (if rejected) -->
              <div v-if="job.approval_status === 'rejected' && job.rejection_reason" class="bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-800 rounded-lg p-4">
                <div class="flex items-start gap-2">
                  <AlertCircle class="h-5 w-5 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" />
                  <div>
                    <p class="text-sm font-semibold text-red-800 dark:text-red-300 mb-1">Rejection Reason</p>
                    <p class="text-sm text-red-700 dark:text-red-400">{{ job.rejection_reason }}</p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Applications -->
          <Card class="shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white flex items-center gap-2">
                <Users class="h-5 w-5" />
                Job Applications ({{ job.applications?.length || 0 }})
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="job.applications && job.applications.length > 0" class="space-y-4">
                <div
                  v-for="application in job.applications"
                  :key="application.id"
                  class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                >
                  <div class="flex items-start justify-between mb-3">
                    <div class="flex-1">
                      <div class="flex items-center gap-2 mb-2">
                        <User class="h-4 w-4 text-gray-500" />
                        <span class="font-semibold text-gray-900 dark:text-white text-lg">
                          {{ application.buyer?.name || 'N/A' }}
                        </span>
                      </div>
                      <div class="space-y-1 mb-2">
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                          <span class="font-medium">Email:</span> {{ application.buyer?.email || 'N/A' }}
                        </p>
                        <p v-if="application.buyer?.phone" class="text-sm text-gray-600 dark:text-gray-400">
                          <span class="font-medium">Phone:</span> {{ application.buyer?.phone || 'N/A' }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-500">
                          <span class="font-medium">Applied:</span> {{ formatDate(application.created_at) }}
                        </p>
                      </div>
                    </div>
                    <span
                      :class="[
                        'px-2 py-1 text-xs font-semibold rounded-full',
                        application.status === 'approved' ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' :
                        application.status === 'rejected' ? 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300' :
                        'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                      ]"
                    >
                      {{ application.status || 'pending' }}
                    </span>
                  </div>

                  <!-- Cover Letter -->
                  <div v-if="application.cover_letter" class="mb-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg">
                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Cover Letter:</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ application.cover_letter }}</p>
                  </div>

                  <!-- Application Documents -->
                  <div v-if="application.formatted_files && application.formatted_files.length > 0" class="mt-4">
                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2 flex items-center gap-2">
                      <FileText class="h-4 w-4" />
                      Documents ({{ application.formatted_files.length }}):
                    </p>
                    <div class="flex flex-wrap gap-2">
                      <a
                        v-for="(file, fileIndex) in application.formatted_files"
                        :key="fileIndex"
                        :href="getFileUrl(file.path)"
                        target="_blank"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/30 transition-colors text-sm border border-blue-200 dark:border-blue-800"
                      >
                        <File class="h-4 w-4" />
                        <span class="font-medium">{{ file.name }}</span>
                        <Download class="h-3 w-3" />
                      </a>
                    </div>
                  </div>
                  <div v-else class="mt-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg text-sm text-gray-500 dark:text-gray-400 italic text-center">
                    No documents attached
                  </div>

                  <!-- Rejection Reason (if rejected) -->
                  <div v-if="application.status === 'rejected' && application.rejection_reason" class="mt-4 p-3 bg-red-50 dark:bg-red-900/10 border border-red-200 dark:border-red-800 rounded-lg">
                    <div class="flex items-start gap-2">
                      <AlertCircle class="h-4 w-4 text-red-600 dark:text-red-400 flex-shrink-0 mt-0.5" />
                      <div>
                        <p class="text-xs font-semibold text-red-800 dark:text-red-300 mb-1">Rejection Reason</p>
                        <p class="text-xs text-red-700 dark:text-red-400">{{ application.rejection_reason }}</p>
                      </div>
                    </div>
                  </div>

                  <!-- Review Date (if reviewed) -->
                  <div v-if="application.reviewed_at" class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Reviewed: {{ formatDate(application.reviewed_at) }}
                  </div>
                </div>
              </div>
              <div v-else class="text-center py-8 text-gray-500 dark:text-gray-400">
                <Users class="h-12 w-12 mx-auto mb-2 opacity-50" />
                <p>No applications yet</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Vendor Information -->
          <Card class="shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white flex items-center gap-2">
                <Building2 class="h-5 w-5" />
                Vendor Information
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <!-- Vendor Logo -->
              <div v-if="getVendorLogo(job.vendor)" class="flex justify-center mb-4">
                <img
                  :src="getVendorLogo(job.vendor)"
                  :alt="job.vendor?.store_name || 'Vendor Logo'"
                  class="w-24 h-24 rounded-lg object-cover border-2 border-gray-200 dark:border-gray-700 shadow-md"
                  @error="$event.target.style.display = 'none'"
                />
              </div>
              <div v-else class="flex justify-center mb-4">
                <div class="w-24 h-24 rounded-lg bg-gray-100 dark:bg-gray-800 flex items-center justify-center border-2 border-gray-200 dark:border-gray-700">
                  <Building2 class="h-12 w-12 text-gray-400" />
                </div>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Store Name</p>
                <p class="text-gray-900 dark:text-white font-semibold">{{ job.vendor?.store_name || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Vendor Name</p>
                <p class="text-gray-900 dark:text-white font-semibold">{{ job.vendor?.user?.name || 'N/A' }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Email</p>
                <p class="text-gray-900 dark:text-white">{{ job.vendor?.user?.email || 'N/A' }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Job Statistics -->
          <Card class="shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white flex items-center gap-2">
                <Briefcase class="h-5 w-5" />
                Job Statistics
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 dark:text-gray-400">Total Applications</span>
                <span class="text-lg font-bold text-gray-900 dark:text-white">{{ job.applicants_count || 0 }}</span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 dark:text-gray-400">Job Status</span>
                <span :class="['px-2 py-1 text-xs font-semibold rounded-full', getStatusColor(job.status)]">
                  {{ job.status }}
                </span>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 dark:text-gray-400">Approval Status</span>
                <span :class="['px-2 py-1 text-xs font-semibold rounded-full', getApprovalStatusColor(job.approval_status)]">
                  {{ job.approval_status }}
                </span>
              </div>
            </CardContent>
          </Card>

          <!-- Payment Information -->
          <Card class="shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white flex items-center gap-2">
                <DollarSign class="h-5 w-5" />
                Payment Information
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div class="flex items-center justify-between">
                <span class="text-sm text-gray-500 dark:text-gray-400">Is Paid Job</span>
                <span :class="[
                  'px-2 py-1 text-xs font-semibold rounded-full',
                  job.is_paid ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-900/20 dark:text-gray-300'
                ]">
                  {{ job.is_paid ? 'Yes' : 'No' }}
                </span>
              </div>
              <div v-if="job.is_paid">
                <div class="flex items-center justify-between mb-2">
                  <span class="text-sm text-gray-500 dark:text-gray-400">Posting Price</span>
                  <span class="text-lg font-bold text-gray-900 dark:text-white">{{ formatCurrency(job.posting_price || 0, 'NGN') }}</span>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-sm text-gray-500 dark:text-gray-400">Payment Status</span>
                  <span :class="[
                    'px-2 py-1 text-xs font-semibold rounded-full',
                    job.payment_status ? 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300'
                  ]">
                    {{ job.payment_status ? 'Paid' : 'Pending' }}
                  </span>
                </div>
                <div v-if="job.payment_reference" class="mt-2">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Payment Reference</p>
                  <p class="text-sm text-gray-900 dark:text-white font-mono">{{ job.payment_reference }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Timestamps -->
          <Card class="shadow-lg">
            <CardHeader>
              <CardTitle class="text-gray-900 dark:text-white flex items-center gap-2">
                <Calendar class="h-5 w-5" />
                Timeline
              </CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Posted</p>
                <p class="text-sm text-gray-900 dark:text-white font-semibold">{{ formatDate(job.created_at) }}</p>
              </div>
              <div v-if="job.approved_at">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Approved</p>
                <p class="text-sm text-gray-900 dark:text-white font-semibold">{{ formatDate(job.approved_at) }}</p>
              </div>
              <div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Last Updated</p>
                <p class="text-sm text-gray-900 dark:text-white font-semibold">{{ formatDate(job.updated_at) }}</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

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

