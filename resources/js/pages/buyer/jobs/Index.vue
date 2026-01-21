<script setup>
import { ref } from 'vue'
import BuyerDashboardLayout from "@/components/layout/buyer/BuyerDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Briefcase, Search, Filter, MapPin, DollarSign, Clock, X } from 'lucide-vue-next'

const showMobileFilters = ref(false)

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

const form = useForm({
  vendor_id: props.filters.vendor_id || '',
  department: props.filters.department || '',
  min_salary: props.filters.min_salary || '',
})

const formatCurrency = (amount, currency = 'NGN') => {
  if (!amount && amount !== 0) return ''
  
  const localeMap = {
    'NGN': 'en-NG',
    'USD': 'en-US',
    'GBP': 'en-GB',
    'EUR': 'de-DE'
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
    return 'Negotiable'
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
  
  return 'Negotiable'
}

const filterJobs = () => {
  form.get('/buyer/jobs', {
    preserveState: true,
    preserveScroll: true,
  })
  // Close mobile sidebar after filtering
  showMobileFilters.value = false
}

const closeMobileFilters = () => {
  showMobileFilters.value = false
}
</script>

<template>
  <BuyerDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6 flex justify-between items-center">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Vendor Jobs Listing</h1>
          <p class="text-gray-600 dark:text-gray-400">Browse available job opportunities</p>
        </div>
        <div class="flex items-center gap-3">
          <!-- Mobile Filter Button -->
          <Button 
            @click="showMobileFilters = true"
            class="md:hidden bg-[#F68B1E] hover:bg-[#F68B1E]/90 flex items-center gap-2"
          >
            <Filter class="h-4 w-4" />
            Filter
          </Button>
          <Button variant="outline" @click="router.visit('/buyer/jobs/applications')" class="hidden md:flex">
            My Applications
          </Button>
        </div>
      </div>

      <!-- Filters - Desktop Only -->
      <Card class="mb-6 hidden md:block">
        <CardContent class="pt-6">
          <form @submit.prevent="filterJobs" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Department</label>
              <Input v-model="form.department" placeholder="e.g. Sales, Marketing" />
            </div>
            <div>
              <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Min Salary</label>
              <Input v-model="form.min_salary" type="number" placeholder="Minimum salary" />
            </div>
            <div class="flex items-end">
              <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 w-full">
                <Filter class="h-4 w-4 mr-2" />
                Filter
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <!-- Jobs List -->
      <div v-if="jobs.data && jobs.data.length > 0" class="space-y-4">
        <Card
          v-for="job in jobs.data"
          :key="job.id"
          class="hover:shadow-lg transition-shadow cursor-pointer"
          @click="router.visit(`/buyer/jobs/${job.id}`)"
        >
          <CardContent class="pt-6">
            <div class="flex justify-between items-start">
              <div class="flex-1">
                <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">{{ job.title }}</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4">{{ job.vendor?.store_name || 'Vendor' }}</p>
                <div class="flex flex-wrap gap-4 mb-4">
                  <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                    <MapPin class="h-4 w-4" />
                    {{ job.location || 'Remote' }}
                  </div>
                  <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                    <DollarSign class="h-4 w-4" />
                    {{ formatSalaryRange(job) }}
                  </div>
                  <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                    <Clock class="h-4 w-4" />
                    {{ job.type || 'Full-time' }}
                  </div>
                </div>
                <p class="text-gray-600 dark:text-gray-400 line-clamp-2">{{ job.description }}</p>
              </div>
              <Button class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 ml-4">
                View Details
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>

      <Card v-else>
        <CardContent class="pt-12 pb-12 text-center">
          <Briefcase class="h-16 w-16 mx-auto mb-4 text-gray-400" />
          <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">No Jobs Found</h3>
          <p class="text-gray-500 dark:text-gray-400">No job listings match your criteria.</p>
        </CardContent>
      </Card>

      <!-- Pagination -->
      <div v-if="jobs.links && jobs.links.length > 3" class="flex justify-center gap-2 mt-6">
        <Button
          v-for="link in jobs.links"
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

    <!-- Mobile Filter Sidebar -->
    <!-- Backdrop -->
    <div
      v-if="showMobileFilters"
      @click="closeMobileFilters"
      class="fixed inset-0 bg-black/50 z-40 md:hidden transition-opacity duration-300"
    ></div>

    <!-- Sidebar -->
    <aside
      class="fixed top-0 left-0 h-full w-full bg-white dark:bg-gray-900 z-50 md:hidden shadow-2xl transform transition-transform duration-300 ease-out overflow-y-auto"
      :class="{ 'translate-x-0': showMobileFilters, '-translate-x-full': !showMobileFilters }"
    >
      <div class="p-6">
        <!-- Header with Close Button -->
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-200 dark:border-gray-700">
          <h2 class="text-xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
            <Filter class="h-5 w-5 text-[#F68B1E]" />
            Filters
          </h2>
          <button
            @click="closeMobileFilters"
            class="p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-full transition-colors"
            aria-label="Close filters"
          >
            <X class="h-5 w-5 text-gray-600 dark:text-gray-400" />
          </button>
        </div>

        <!-- Filter Form -->
        <form @submit.prevent="filterJobs" class="space-y-6">
          <div>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Department</label>
            <Input v-model="form.department" placeholder="e.g. Sales, Marketing" />
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2 block">Min Salary</label>
            <Input v-model="form.min_salary" type="number" placeholder="Minimum salary" />
          </div>
          <div>
            <Button type="submit" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90 w-full">
              <Filter class="h-4 w-4 mr-2" />
              Apply Filters
            </Button>
          </div>
        </form>
      </div>
    </aside>
  </BuyerDashboardLayout>
</template>

