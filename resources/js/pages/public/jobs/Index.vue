<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router, Head } from '@inertiajs/vue3'
import MainLayout from '@/components/layout/MainLayout.vue'
import { 
  Filter, X, ChevronDown, Briefcase, Building2, 
  Users, Calendar, MapPin, SlidersHorizontal, ArrowRight, TrendingUp, Clock, DollarSign, Share2, Send, Copy
} from 'lucide-vue-next'

const props = defineProps({
  jobs: {
    type: Object,
    required: true
  },
  departments: {
    type: Array,
    default: () => []
  },
  vendors: {
    type: Array,
    default: () => []
  },
  filters: {
    type: Object,
    default: () => ({})
  },
  cartCount: { type: Number, default: 0 },
  favoriteCount: { type: Number, default: 0 },
  compareCount: { type: Number, default: 0 },
  categories: { type: Array, default: () => [] },
  jobsPreview: { type: Array, default: () => [] },
  logisticsAgentsPreview: { type: Array, default: () => [] },
  favoriteIds: { type: Array, default: () => [] },
  compareIds: { type: Array, default: () => [] },
  searchType: { type: String, default: 'jobs' },
  searchPlaceholder: { type: String, default: 'Search jobs...' },
  searchRoute: { type: String, default: '/jobs' },
  sponsoredProducts: { type: Array, default: () => [] },
})

// Filter states
const selectedDepartment = ref(props.filters.department || '')
const selectedVendor = ref(props.filters.vendor_id || '')
const minSalary = ref(props.filters.min_salary || '')
const maxSalary = ref(props.filters.max_salary || '')
const salaryCurrency = ref(props.filters.salary_currency || 'NGN')
const sortBy = ref(props.filters.sort || 'newest')

// Mobile filters
const showMobileFilters = ref(false)
const showDepartmentFilters = ref(true)
const showVendorFilters = ref(false)
const showSalaryFilters = ref(true)

const closeMobileFilters = () => {
  showMobileFilters.value = false
}

// Currency options
const currencies = [
  { code: 'NGN', symbol: '₦', name: 'Naira' },
  { code: 'USD', symbol: '$', name: 'US Dollar' },
  { code: 'GBP', symbol: '£', name: 'British Pound' },
  { code: 'EUR', symbol: '€', name: 'Euro' },
]

// Salary range options based on currency
const getSalaryRanges = (currency) => {
  const ranges = {
    'NGN': [
      { label: 'Any Salary', min: '', max: '' },
      { label: '₦0 - ₦200,000', min: 0, max: 200000 },
      { label: '₦200,000 - ₦400,000', min: 200000, max: 400000 },
      { label: '₦400,000 - ₦600,000', min: 400000, max: 600000 },
      { label: '₦600,000 - ₦1,000,000', min: 600000, max: 1000000 },
      { label: '₦1,000,000+', min: 1000000, max: '' },
    ],
    'USD': [
      { label: 'Any Salary', min: '', max: '' },
      { label: '$0 - $500', min: 0, max: 500 },
      { label: '$500 - $1,000', min: 500, max: 1000 },
      { label: '$1,000 - $2,000', min: 1000, max: 2000 },
      { label: '$2,000 - $3,000', min: 2000, max: 3000 },
      { label: '$3,000+', min: 3000, max: '' },
    ],
    'GBP': [
      { label: 'Any Salary', min: '', max: '' },
      { label: '£0 - £400', min: 0, max: 400 },
      { label: '£400 - £800', min: 400, max: 800 },
      { label: '£800 - £1,500', min: 800, max: 1500 },
      { label: '£1,500 - £2,500', min: 1500, max: 2500 },
      { label: '£2,500+', min: 2500, max: '' },
    ],
    'EUR': [
      { label: 'Any Salary', min: '', max: '' },
      { label: '€0 - €450', min: 0, max: 450 },
      { label: '€450 - €900', min: 450, max: 900 },
      { label: '€900 - €1,800', min: 900, max: 1800 },
      { label: '€1,800 - €2,700', min: 1800, max: 2700 },
      { label: '€2,700+', min: 2700, max: '' },
    ],
  }
  return ranges[currency] || ranges['NGN']
}

const salaryRanges = computed(() => getSalaryRanges(salaryCurrency.value))

const applyFilters = () => {
  const params = {}
  
  if (props.filters.search) params.search = props.filters.search
  if (selectedDepartment.value) params.department = selectedDepartment.value
  if (selectedVendor.value) params.vendor_id = selectedVendor.value
  if (minSalary.value) params.min_salary = minSalary.value
  if (maxSalary.value) params.max_salary = maxSalary.value
  if (salaryCurrency.value !== 'NGN') params.salary_currency = salaryCurrency.value
  if (sortBy.value !== 'newest') params.sort = sortBy.value

  router.get('/jobs', params, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const clearFilters = () => {
  selectedDepartment.value = ''
  selectedVendor.value = ''
  minSalary.value = ''
  maxSalary.value = ''
  salaryCurrency.value = 'NGN'
  sortBy.value = 'newest'
  
  router.get('/jobs', {}, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  })
}

const hasActiveFilters = computed(() => {
  return props.filters.search || selectedDepartment.value || selectedVendor.value || minSalary.value || maxSalary.value || salaryCurrency.value !== 'NGN' || sortBy.value !== 'newest'
})

const activeFiltersCount = computed(() => {
  let count = 0
  if (props.filters.search) count++
  if (selectedDepartment.value) count++
  if (selectedVendor.value) count++
  if (minSalary.value || maxSalary.value) count++
  if (sortBy.value !== 'newest') count++
  return count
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

const selectSalaryRange = (range) => {
  if (range.min === '' && range.max === '') {
    minSalary.value = ''
    maxSalary.value = ''
  } else {
    minSalary.value = range.min !== '' ? range.min.toString() : ''
    maxSalary.value = range.max !== '' ? range.max.toString() : ''
  }
}

// Watch currency change and reset salary filters
watch(salaryCurrency, () => {
  minSalary.value = ''
  maxSalary.value = ''
})

const isSalaryRangeSelected = (range) => {
  const rangeMin = range.min !== '' ? range.min.toString() : ''
  const rangeMax = range.max !== '' ? range.max.toString() : ''
  return minSalary.value === rangeMin && maxSalary.value === rangeMax
}

// Watch for filter changes and apply with debounce
let filterTimeout
watch([selectedDepartment, selectedVendor, minSalary, maxSalary, salaryCurrency, sortBy], () => {
  clearTimeout(filterTimeout)
  filterTimeout = setTimeout(() => {
    applyFilters()
  }, 300)
}, { deep: true })

// Share functionality
const openShareMenus = ref({})

const getShareUrl = (jobId) => {
  return typeof window !== 'undefined' ? `${window.location.origin}/jobs/${jobId}` : ''
}

const getShareText = (job) => {
  return `Check out this job: ${job.title} at ${job.company}`
}

const toggleShareMenu = (jobId) => {
  openShareMenus.value[jobId] = !openShareMenus.value[jobId]
}

const shareToFacebook = (job) => {
  const url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(getShareUrl(job.id))}`
  window.open(url, '_blank', 'width=600,height=400')
  openShareMenus.value[job.id] = false
}

const shareToTwitter = (job) => {
  const url = `https://twitter.com/intent/tweet?text=${encodeURIComponent(getShareText(job))}&url=${encodeURIComponent(getShareUrl(job.id))}`
  window.open(url, '_blank', 'width=600,height=400')
  openShareMenus.value[job.id] = false
}

const shareToLinkedIn = (job) => {
  const url = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(getShareUrl(job.id))}`
  window.open(url, '_blank', 'width=600,height=400')
  openShareMenus.value[job.id] = false
}

const shareToWhatsApp = (job) => {
  const url = `https://wa.me/?text=${encodeURIComponent(`${getShareText(job)} ${getShareUrl(job.id)}`)}`
  window.open(url, '_blank')
  openShareMenus.value[job.id] = false
}

const shareViaEmail = (job) => {
  const subject = encodeURIComponent(`Job Opportunity: ${job.title}`)
  const body = encodeURIComponent(`${getShareText(job)}\n\n${getShareUrl(job.id)}`)
  const url = `mailto:?subject=${subject}&body=${body}`
  window.location.href = url
  openShareMenus.value[job.id] = false
}

const copyToClipboard = async (job) => {
  try {
    await navigator.clipboard.writeText(getShareUrl(job.id))
    alert('Link copied to clipboard!')
    openShareMenus.value[job.id] = false
  } catch (err) {
    console.error('Failed to copy:', err)
    alert('Failed to copy link')
  }
}

// Sponsored products slider (same layout as homepage)
const sponsoredList = computed(() => Array.isArray(props.sponsoredProducts) ? props.sponsoredProducts : [])
const sponsoredIndex = ref(0)
const breakpointWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1024)
if (typeof window !== 'undefined') {
  window.addEventListener('resize', () => { breakpointWidth.value = window.innerWidth })
}
const sponsoredVisible = computed(() => {
  const w = breakpointWidth.value
  return w >= 1024 ? 3 : w >= 768 ? 2 : 1
})
const sponsoredTotalPages = computed(() => {
  const list = sponsoredList.value
  const v = sponsoredVisible.value
  return v > 0 ? Math.ceil(list.length / v) : 1
})
const goSponsoredPrev = () => {
  sponsoredIndex.value = (sponsoredIndex.value - 1 + sponsoredTotalPages.value) % sponsoredTotalPages.value
}
const goSponsoredNext = () => {
  sponsoredIndex.value = (sponsoredIndex.value + 1) % sponsoredTotalPages.value
}
const sponsoredDotActive = (i) => sponsoredIndex.value === i
const getSponsoredImage = (p) => {
  if (!p) return '/placeholder-product.jpg'
  const img = p.image
  if (img) return (typeof img === 'string' && (img.startsWith('http') || img.startsWith('/'))) ? img : `/storage/${img}`
  const images = p.images || []
  if (images.length === 0) return '/placeholder-product.jpg'
  const first = images[0]
  if (typeof first === 'string') return first.startsWith('http') || first.startsWith('/') ? first : `/storage/${first}`
  if (first?.url) return first.url.startsWith('http') || first.url.startsWith('/') ? first.url : `/storage/${first.url}`
  return '/placeholder-product.jpg'
}
const getSponsoredPrice = (p) => p?.price_display ?? (p?.price_min != null ? `₦${Number(p.price_min).toLocaleString()}` : '')
const getSponsoredUrl = (p) => (p?.sponsored_id ? `/go/sponsored/${p.sponsored_id}` : `/products/${p?.slug || ''}`)
const sponsoredImpressionsSent = new Set()
const registerSponsoredImpression = (el, p) => {
  if (Array.isArray(el)) el = el[0]
  if (!el || !p?.sponsored_id || sponsoredImpressionsSent.has(p.sponsored_id)) return
  const domEl = el?.$el != null ? el.$el : el
  if (!domEl || typeof domEl.nodeType !== 'number' || domEl.nodeType !== 1 || typeof domEl.dataset === 'undefined') return
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return
        const id = entry.target.dataset?.sponsoredId
        if (id && !sponsoredImpressionsSent.has(Number(id))) {
          sponsoredImpressionsSent.add(Number(id))
          fetch(`/sponsored-products/${id}/impression`, { method: 'GET', credentials: 'include' }).catch(() => {})
        }
      })
    },
    { threshold: 0.2, rootMargin: '0px' }
  )
  domEl.dataset.sponsoredId = String(p.sponsored_id)
  observer.observe(domEl)
}
</script>

<template>
  <MainLayout
    :cart-count="cartCount"
    :favorite-count="favoriteCount"
    :compare-count="compareCount"
    :categories="categories"
    :jobs-preview="jobsPreview"
    :logistics-agents-preview="logisticsAgentsPreview"
    :search-type="searchType"
    :search-placeholder="searchPlaceholder"
    :search-route="searchRoute"
  >
    <Head title="Job Opportunities - Find Your Next Career" />
    
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-orange-50 pb-12">
      <!-- Hero Section -->
      <section class="relative overflow-hidden py-10 md:py-14 min-h-[280px] md:min-h-[320px] flex items-center">
        <!-- Background Image -->
        <div 
          class="absolute inset-0 bg-cover bg-center bg-no-repeat"
          style="background-image: url('https://images.unsplash.com/photo-1521737604893-d14cc237f11d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2084&q=80');"
        ></div>
        
        <!-- Beautiful Overlay -->
        <div class="absolute inset-0 bg-gradient-to-br from-orange-900/85 via-orange-800/80 to-red-900/85"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent"></div>
        
        <!-- Animated gradient overlay for depth -->
        <div class="absolute inset-0 bg-gradient-to-r from-orange-600/20 via-transparent to-red-500/20 animate-pulse"></div>
        
        <!-- Decorative elements for visual interest -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-white/5 rounded-full blur-3xl -mr-48 -mt-48"></div>
        <div class="absolute bottom-0 left-0 w-96 h-96 bg-white/5 rounded-full blur-3xl -ml-48 -mb-48"></div>
        
        <div class="imart-container relative z-10">
          <div class="text-center text-white">
            <h1 class="text-4xl md:text-5xl lg:text-6xl xl:text-7xl font-black tracking-tight mb-4 drop-shadow-2xl">
              Job Opportunities
            </h1>
            <p class="text-lg md:text-xl lg:text-2xl text-white/95 mb-6 max-w-2xl mx-auto font-medium drop-shadow-lg">
              Discover amazing career opportunities from verified employers
            </p>
            <div class="flex items-center justify-center">
              <div class="flex items-center gap-3 bg-white/20 backdrop-blur-lg px-6 py-3 rounded-full border border-white/30 shadow-2xl hover:bg-white/25 transition-all">
                <TrendingUp class="h-5 w-5" />
                <span class="text-base md:text-lg font-bold">{{ jobs.total || jobs.meta?.total || 0 }} Jobs Available</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Sponsored Products -->
      <section v-if="sponsoredList.length > 0" class="pt-1 pb-2 md:pt-2 md:pb-3 my-0">
        <div class="imart-container">
          <div class="flex items-center justify-between mb-2 md:mb-3">
            <h2 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white">ADS</h2>
          </div>
          <div class="imart-promotions-slider-wrap relative">
            <button
              v-if="sponsoredList.length > sponsoredVisible"
              type="button"
              class="imart-promotions-nav imart-promotions-prev"
              aria-label="Previous"
              @click="goSponsoredPrev"
            >
              <i class="bi bi-chevron-left"></i>
            </button>
            <button
              v-if="sponsoredList.length > sponsoredVisible"
              type="button"
              class="imart-promotions-nav imart-promotions-next"
              aria-label="Next"
              @click="goSponsoredNext"
            >
              <i class="bi bi-chevron-right"></i>
            </button>
            <div class="imart-promotions-track overflow-hidden">
              <div
                class="imart-promotions-inner flex gap-6 transition-transform duration-500 ease-out"
                :style="{
                  width: `${(sponsoredList.length / sponsoredVisible) * 100}%`,
                  transform: `translateX(-${sponsoredTotalPages > 0 ? (sponsoredIndex / sponsoredTotalPages) * 100 : 0}%)`,
                }"
              >
                <div
                  v-for="(p, idx) in sponsoredList"
                  :key="p.id"
                  :ref="(el) => registerSponsoredImpression(el, p)"
                  class="imart-promo-card group flex-shrink-0"
                  :style="sponsoredList.length > 0 ? { flex: `0 0 ${100 / sponsoredList.length}%`, minWidth: 0 } : {}"
                >
                  <Link
                    :href="getSponsoredUrl(p)"
                    class="block"
                  >
                    <div class="relative h-64 md:h-80 overflow-hidden rounded-2xl shadow-xl hover:shadow-2xl transition-all duration-300 transform group-hover:-translate-y-2">
                      <img
                        :src="getSponsoredImage(p)"
                        :alt="p.name"
                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                      />
                      <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
                      <div class="absolute bottom-0 left-0 right-0 p-6 text-white">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full backdrop-blur-sm text-sm font-bold mb-3 text-white bg-indigo-500/90">
                          <i class="bi bi-megaphone-fill"></i>
                          <span>ADS</span>
                        </div>
                        <h3 class="text-2xl md:text-3xl font-extrabold mb-2 line-clamp-2">{{ p.name }}</h3>
                        <p class="text-white/90 text-sm mb-4">{{ getSponsoredPrice(p) }}</p>
                        <div class="inline-flex items-center gap-2 text-white font-bold hover:gap-3 transition-all">
                          Shop Now <i class="bi bi-arrow-right"></i>
                        </div>
                      </div>
                    </div>
                  </Link>
                </div>
              </div>
            </div>
            <div
              v-if="sponsoredList.length > sponsoredVisible"
              class="imart-promotions-dots flex justify-center gap-2 mt-1 md:mt-2"
            >
              <button
                v-for="(_, i) in sponsoredTotalPages"
                :key="i"
                type="button"
                class="w-2.5 h-2.5 rounded-full transition-all"
                :class="sponsoredDotActive(i) ? 'bg-indigo-500 scale-125' : 'bg-gray-300 hover:bg-gray-400'"
                :aria-label="`Go to slide ${i + 1}`"
                @click="sponsoredIndex = i"
              />
            </div>
          </div>
        </div>
      </section>

      <div class="imart-container -mt-6 md:-mt-8">
        <div class="flex flex-col lg:flex-row gap-6">
          <!-- Sidebar Filters - Desktop -->
          <aside class="hidden lg:block lg:w-80 flex-shrink-0">
            <div class="bg-gradient-to-br from-orange-50 via-white to-red-50 rounded-2xl shadow-xl border-2 border-orange-100 sticky top-4 overflow-hidden relative">
              <!-- Decorative gradient overlay -->
              <div class="absolute top-0 right-0 w-32 h-32 bg-orange-200/20 rounded-full blur-3xl -mr-16 -mt-16"></div>
              <div class="absolute bottom-0 left-0 w-40 h-40 bg-red-200/20 rounded-full blur-3xl -ml-20 -mb-20"></div>
              
              <!-- Header -->
              <div class="relative px-6 pt-6 pb-4 border-b-2 border-orange-100/50 bg-white/60 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <div class="p-2 bg-gradient-to-br from-orange-400 to-red-500 rounded-lg shadow-md">
                      <SlidersHorizontal class="h-5 w-5 text-white" />
                    </div>
                    Filters
                  </h2>
                  <button
                    v-if="hasActiveFilters"
                    @click="clearFilters"
                    class="text-sm text-orange-600 hover:text-orange-700 font-semibold flex items-center gap-1 transition-colors bg-white/80 px-3 py-1.5 rounded-lg hover:bg-white shadow-sm"
                  >
                    <X class="h-4 w-4" />
                    Clear All
                  </button>
                </div>
              </div>

              <!-- Scrollable Content - No max-height, all content visible -->
              <div class="relative px-6 py-6 space-y-6">
                <!-- Department Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showDepartmentFilters = !showDepartmentFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <Briefcase class="h-4 w-4 text-orange-600" />
                      </div>
                      Department
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showDepartmentFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showDepartmentFilters" class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="selectedDepartment"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">All Departments</span>
                    </label>
                    <label
                      v-for="dept in departments"
                      :key="dept"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="selectedDepartment"
                        type="radio"
                        :value="dept"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">
                        {{ dept }}
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Vendor Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showVendorFilters = !showVendorFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <Building2 class="h-4 w-4 text-orange-600" />
                      </div>
                      Company
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showVendorFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showVendorFilters" class="space-y-2 pl-2 max-h-60 overflow-y-auto custom-scrollbar">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="selectedVendor"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">All Companies</span>
                    </label>
                    <label
                      v-for="vendor in vendors"
                      :key="vendor.id"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="selectedVendor"
                        type="radio"
                        :value="vendor.id"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">
                        {{ vendor.name }}
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Salary Filter -->
                <div class="bg-gradient-to-br from-green-50 via-white to-emerald-50 rounded-xl p-4 border-2 border-green-100/50 shadow-sm hover:shadow-md transition-all duration-300">
                  <button
                    @click="showSalaryFilters = !showSalaryFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-green-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-gradient-to-br from-green-400 to-emerald-500 rounded-lg shadow-sm">
                        <DollarSign class="h-4 w-4 text-white" />
                      </div>
                      Salary Range
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showSalaryFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showSalaryFilters" class="space-y-3 pl-2">
                    <!-- Currency Selector -->
                    <div class="mb-4 pb-3 border-b border-green-100">
                      <label class="block text-xs font-semibold text-gray-600 mb-2 uppercase tracking-wide">Currency</label>
                      <div class="grid grid-cols-2 gap-2">
                        <button
                          v-for="currency in currencies"
                          :key="currency.code"
                          @click="salaryCurrency = currency.code"
                          :class="[
                            'px-3 py-2 rounded-lg text-sm font-semibold transition-all duration-200 border-2',
                            salaryCurrency === currency.code
                              ? 'bg-gradient-to-br from-green-500 to-emerald-600 text-white border-green-600 shadow-md transform scale-105'
                              : 'bg-white text-gray-700 border-green-200 hover:border-green-300 hover:bg-green-50'
                          ]"
                        >
                          <span class="font-bold">{{ currency.symbol }}</span>
                          <span class="ml-1">{{ currency.code }}</span>
                        </button>
                      </div>
                    </div>
                    
                    <!-- Salary Ranges -->
                    <div class="space-y-2">
                      <label
                        v-for="range in salaryRanges"
                        :key="range.label"
                        class="flex items-center cursor-pointer group p-2 rounded-lg hover:bg-green-50 transition-colors"
                        :class="{ 'bg-green-100': isSalaryRangeSelected(range) }"
                      >
                        <input
                          type="radio"
                          :checked="isSalaryRangeSelected(range)"
                          @change="selectSalaryRange(range)"
                          class="mr-3 w-4 h-4 text-green-500 focus:ring-green-500 cursor-pointer"
                        />
                        <span class="text-sm font-medium text-gray-700 group-hover:text-green-600 transition-colors">
                          {{ range.label }}
                        </span>
                      </label>
                    </div>
                  </div>
                </div>

                <!-- Sort By -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <h3 class="text-base font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    <div class="p-1.5 bg-blue-100 rounded-lg">
                      <SlidersHorizontal class="h-4 w-4 text-blue-600" />
                    </div>
                    Sort By
                  </h3>
                  <div class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="newest"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Newest First</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="oldest"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Oldest First</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="applicants_desc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Most Applicants</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="applicants_asc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Least Applicants</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </aside>

          <!-- Mobile Filter Sidebar -->
          <!-- Backdrop -->
          <div
            v-if="showMobileFilters"
            @click="closeMobileFilters"
            class="mobile-filter-backdrop"
          ></div>

          <!-- Mobile Sidebar -->
          <aside
            class="mobile-filter-sidebar"
            :class="{ 'mobile-filter-sidebar--open': showMobileFilters }"
          >
            <div class="bg-gradient-to-br from-orange-50 via-white to-red-50 overflow-hidden relative h-full">
              <!-- Decorative gradient overlay -->
              <div class="absolute top-0 right-0 w-32 h-32 bg-orange-200/20 rounded-full blur-3xl -mr-16 -mt-16"></div>
              <div class="absolute bottom-0 left-0 w-40 h-40 bg-red-200/20 rounded-full blur-3xl -ml-20 -mb-20"></div>
              
              <!-- Header with Close Button -->
              <div class="relative px-6 pt-6 pb-4 border-b-2 border-orange-100/50 bg-white/60 backdrop-blur-sm">
                <div class="flex items-center justify-between">
                  <h2 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <div class="p-2 bg-gradient-to-br from-orange-400 to-red-500 rounded-lg shadow-md">
                      <SlidersHorizontal class="h-5 w-5 text-white" />
                    </div>
                    Filters
                  </h2>
                  <button
                    @click="closeMobileFilters"
                    class="p-2 hover:bg-orange-100 rounded-full transition-colors"
                    aria-label="Close filters"
                  >
                    <X class="h-5 w-5 text-gray-600" />
                  </button>
                </div>
              </div>

              <!-- Scrollable Content -->
              <div class="relative px-6 py-6 space-y-6 overflow-y-auto mobile-filter-content">
                <!-- Department Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showDepartmentFilters = !showDepartmentFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <Briefcase class="h-4 w-4 text-orange-600" />
                      </div>
                      Department
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showDepartmentFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showDepartmentFilters" class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="selectedDepartment"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">All Departments</span>
                    </label>
                    <label
                      v-for="dept in departments"
                      :key="dept"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="selectedDepartment"
                        type="radio"
                        :value="dept"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">
                        {{ dept }}
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Vendor Filter -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <button
                    @click="showVendorFilters = !showVendorFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-orange-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-orange-100 rounded-lg">
                        <Building2 class="h-4 w-4 text-orange-600" />
                      </div>
                      Company
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showVendorFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showVendorFilters" class="space-y-2 pl-2 max-h-60 overflow-y-auto custom-scrollbar">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="selectedVendor"
                        type="radio"
                        value=""
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">All Companies</span>
                    </label>
                    <label
                      v-for="vendor in vendors"
                      :key="vendor.id"
                      class="flex items-center cursor-pointer group"
                    >
                      <input
                        v-model="selectedVendor"
                        type="radio"
                        :value="vendor.id"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">
                        {{ vendor.name }}
                      </span>
                    </label>
                  </div>
                </div>

                <!-- Salary Filter -->
                <div class="bg-gradient-to-br from-green-50 via-white to-emerald-50 rounded-xl p-4 border-2 border-green-100/50 shadow-sm hover:shadow-md transition-all duration-300">
                  <button
                    @click="showSalaryFilters = !showSalaryFilters"
                    class="w-full flex items-center justify-between text-base font-semibold text-gray-900 mb-3 hover:text-green-600 transition-colors"
                  >
                    <span class="flex items-center gap-2">
                      <div class="p-1.5 bg-gradient-to-br from-green-400 to-emerald-500 rounded-lg shadow-sm">
                        <DollarSign class="h-4 w-4 text-white" />
                      </div>
                      Salary Range
                    </span>
                    <ChevronDown :class="['h-5 w-5 transition-transform text-gray-500', showSalaryFilters ? 'rotate-180' : '']" />
                  </button>
                  <div v-show="showSalaryFilters" class="space-y-3 pl-2">
                    <!-- Currency Selector -->
                    <div class="mb-4 pb-3 border-b border-green-100">
                      <label class="block text-xs font-semibold text-gray-600 mb-2 uppercase tracking-wide">Currency</label>
                      <div class="grid grid-cols-2 gap-2">
                        <button
                          v-for="currency in currencies"
                          :key="currency.code"
                          @click="salaryCurrency = currency.code"
                          :class="[
                            'px-3 py-2 rounded-lg text-sm font-semibold transition-all duration-200 border-2',
                            salaryCurrency === currency.code
                              ? 'bg-gradient-to-br from-green-500 to-emerald-600 text-white border-green-600 shadow-md transform scale-105'
                              : 'bg-white text-gray-700 border-green-200 hover:border-green-300 hover:bg-green-50'
                          ]"
                        >
                          <span class="font-bold">{{ currency.symbol }}</span>
                          <span class="ml-1">{{ currency.code }}</span>
                        </button>
                      </div>
                    </div>
                    
                    <!-- Salary Ranges -->
                    <div class="space-y-2">
                      <label
                        v-for="range in salaryRanges"
                        :key="range.label"
                        class="flex items-center cursor-pointer group p-2 rounded-lg hover:bg-green-50 transition-colors"
                        :class="{ 'bg-green-100': isSalaryRangeSelected(range) }"
                      >
                        <input
                          type="radio"
                          :checked="isSalaryRangeSelected(range)"
                          @change="selectSalaryRange(range)"
                          class="mr-3 w-4 h-4 text-green-500 focus:ring-green-500 cursor-pointer"
                        />
                        <span class="text-sm font-medium text-gray-700 group-hover:text-green-600 transition-colors">
                          {{ range.label }}
                        </span>
                      </label>
                    </div>
                  </div>
                </div>

                <!-- Sort By -->
                <div class="bg-white/70 backdrop-blur-sm rounded-xl p-4 border border-orange-100/50">
                  <h3 class="text-base font-semibold text-gray-900 mb-3 flex items-center gap-2">
                    <div class="p-1.5 bg-blue-100 rounded-lg">
                      <SlidersHorizontal class="h-4 w-4 text-blue-600" />
                    </div>
                    Sort By
                  </h3>
                  <div class="space-y-2 pl-2">
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="newest"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Newest First</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="oldest"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Oldest First</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="applicants_desc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Most Applicants</span>
                    </label>
                    <label class="flex items-center cursor-pointer group">
                      <input
                        v-model="sortBy"
                        type="radio"
                        value="applicants_asc"
                        class="mr-3 w-4 h-4 text-orange-500 focus:ring-orange-500 cursor-pointer"
                      />
                      <span class="text-sm text-gray-700 group-hover:text-orange-500 transition-colors">Least Applicants</span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
          </aside>

          <!-- Jobs List -->
          <div class="flex-1">
            <!-- Results Header -->
            <div class="flex items-center justify-between mb-8 bg-gradient-to-r from-orange-50 via-white to-red-50 rounded-2xl p-6 border-2 border-orange-100/50 shadow-lg">
              <div>
                <h2 class="text-3xl font-extrabold text-gray-900 mb-2 flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-orange-500 to-red-500 flex items-center justify-center shadow-md">
                    <Briefcase class="h-5 w-5 text-white" />
                  </div>
                  Available Jobs
                </h2>
                <p class="text-gray-600 font-medium text-base pl-13">
                  Showing <span class="font-bold text-orange-600">{{ jobs.data?.length || 0 }}</span> of <span class="font-bold text-gray-900">{{ jobs.meta?.total || 0 }}</span> jobs
                  <span v-if="activeFiltersCount > 0" class="inline-flex items-center gap-1 ml-2 px-3 py-1 bg-orange-100 text-orange-700 rounded-full text-sm font-bold border border-orange-200">
                    <Filter class="h-3 w-3" />
                    {{ activeFiltersCount }} filter{{ activeFiltersCount > 1 ? 's' : '' }} active
                  </span>
                </p>
              </div>
              <button
                @click="showMobileFilters = !showMobileFilters"
                class="lg:hidden flex items-center gap-2 px-4 py-2 border-2 border-orange-500 text-orange-600 rounded-lg hover:bg-orange-50 transition-colors font-semibold"
              >
                <Filter class="h-5 w-5" />
                <span>Filters</span>
                <span v-if="activeFiltersCount > 0" class="bg-orange-500 text-white rounded-full px-2 py-0.5 text-xs font-bold">
                  {{ activeFiltersCount }}
                </span>
              </button>
            </div>

            <div v-if="jobs.data && jobs.data.length > 0" class="space-y-6">
              <div
                v-for="job in jobs.data"
                :key="job.id"
                class="bg-gradient-to-br from-white via-white to-orange-50/30 rounded-2xl shadow-lg border-2 border-gray-100/50 p-8 hover:shadow-2xl hover:border-orange-200/80 transition-all duration-300 group relative overflow-hidden"
              >
                <!-- Decorative gradient overlay -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-orange-100/20 to-red-100/20 rounded-full blur-3xl -mr-32 -mt-32 group-hover:scale-150 transition-transform duration-700"></div>
                <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-tr from-orange-50/30 to-transparent rounded-full blur-2xl -ml-24 -mb-24"></div>
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-6 relative z-10">
                  <div class="flex-1">
                    <div class="flex items-start justify-between mb-3">
                      <div class="flex-1">
                        <div class="flex items-center gap-3 mb-2">
                          <!-- Vendor Logo -->
                          <div class="flex-shrink-0">
                            <div v-if="job.vendor_logo" class="w-14 h-14 rounded-xl overflow-hidden border-2 border-orange-200 shadow-lg">
                              <img 
                                :src="job.vendor_logo" 
                                :alt="job.company"
                                class="w-full h-full object-cover"
                                @error="$event.target.style.display='none'; $event.target.nextElementSibling.style.display='flex'"
                              />
                              <div class="w-full h-full bg-gradient-to-br from-orange-400 to-red-500 flex items-center justify-center text-white font-bold text-xl" style="display: none;">
                                {{ job.company_initial }}
                              </div>
                            </div>
                            <div v-else class="w-14 h-14 rounded-xl bg-gradient-to-br from-orange-400 to-red-500 flex items-center justify-center text-white font-bold text-xl border-2 border-orange-200 shadow-lg">
                              {{ job.company_initial }}
                            </div>
                          </div>
                          <div class="flex-1 min-w-0">
                            <h3 class="text-2xl md:text-3xl font-extrabold text-gray-900 group-hover:text-orange-600 transition-colors leading-tight mb-1">
                              {{ job.title }}
                            </h3>
                          </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-sm text-gray-600 mb-4">
                          <span class="flex items-center gap-2 bg-gradient-to-r from-orange-50 to-red-50 px-4 py-2 rounded-full border border-orange-200/50 shadow-sm">
                            <Building2 class="h-4 w-4 text-orange-600" />
                            <span class="font-bold text-gray-900">{{ job.company }}</span>
                          </span>
                          <span v-if="job.department" class="flex items-center gap-2 bg-gradient-to-r from-blue-50 to-indigo-50 px-4 py-2 rounded-full border border-blue-200/50 shadow-sm">
                            <Briefcase class="h-4 w-4 text-blue-600" />
                            <span class="font-semibold">{{ job.department }}</span>
                          </span>
                          <span v-if="job.location" class="flex items-center gap-2 bg-gradient-to-r from-green-50 to-emerald-50 px-4 py-2 rounded-full border border-green-200/50 shadow-sm">
                            <MapPin class="h-4 w-4 text-green-600" />
                            <span class="font-semibold">{{ job.location }}</span>
                          </span>
                        </div>
                      </div>
                    </div>
                    
                    <p class="text-gray-700 mb-5 line-clamp-3 leading-relaxed text-base">
                      {{ job.description }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 text-sm">
                      <div class="flex items-center gap-2 text-gray-700 bg-white/80 backdrop-blur-sm px-4 py-2 rounded-xl border border-gray-200 shadow-sm">
                        <Users class="h-4 w-4 text-orange-600" />
                        <span class="font-bold">{{ job.applicants_count || 0 }}</span>
                        <span class="font-medium">applicant{{ (job.applicants_count || 0) !== 1 ? 's' : '' }}</span>
                      </div>
                      <div class="flex items-center gap-2 text-gray-700 bg-white/80 backdrop-blur-sm px-4 py-2 rounded-xl border border-gray-200 shadow-sm">
                        <Calendar class="h-4 w-4 text-blue-600" />
                        <span class="font-medium">Posted {{ job.created_at }}</span>
                      </div>
                      <div v-if="job.salary_type !== 'negotiable' && (job.salary_amount || job.salary_min || job.salary_max)" class="flex items-center gap-2 text-green-700 bg-gradient-to-r from-green-50 to-emerald-50 px-4 py-2 rounded-xl border border-green-200 shadow-sm font-bold">
                        <DollarSign class="h-4 w-4" />
                        <span>{{ formatSalaryRange(job) }}</span>
                      </div>
                      <div v-else class="flex items-center gap-2 text-gray-700 bg-white/80 backdrop-blur-sm px-4 py-2 rounded-xl border border-gray-200 shadow-sm font-semibold">
                        <DollarSign class="h-4 w-4" />
                        <span>Negotiable</span>
                      </div>
                    </div>
                  </div>

                  <div class="flex-shrink-0 flex flex-col gap-3">
                    <div class="flex gap-3">
                      <Link
                        :href="`/jobs/${job.id}`"
                        class="inline-flex items-center justify-center gap-2 px-8 py-4 bg-gradient-to-r from-orange-500 via-orange-600 to-red-500 text-white rounded-xl hover:from-orange-600 hover:via-orange-700 hover:to-red-600 transition-all font-bold shadow-xl hover:shadow-2xl hover:scale-105 whitespace-nowrap flex-1 group"
                      >
                        <span>View Details</span>
                        <ArrowRight class="h-5 w-5 group-hover:translate-x-1 transition-transform" />
                      </Link>
                      <div class="relative share-menu-container">
                        <button
                          @click.stop="toggleShareMenu(job.id)"
                          class="p-4 rounded-xl bg-white border-2 border-gray-200 hover:border-orange-300 hover:bg-orange-50 transition-all shadow-md hover:shadow-lg"
                          title="Share"
                        >
                          <Share2 class="h-5 w-5 text-gray-700 hover:text-orange-600 transition-colors" />
                        </button>
                        
                        <!-- Share Menu Dropdown -->
                        <div 
                          v-if="openShareMenus[job.id]"
                          class="absolute right-0 top-full mt-2 bg-white rounded-xl shadow-2xl border-2 border-gray-100 p-4 z-50 min-w-[240px]"
                          @click.stop
                        >
                          <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
                            <h3 class="text-sm font-bold text-gray-900">Share this job</h3>
                            <button 
                              @click="openShareMenus[job.id] = false"
                              class="p-1 rounded-lg hover:bg-gray-100 transition-colors"
                            >
                              <X class="h-4 w-4 text-gray-500" />
                            </button>
                          </div>
                          <div class="grid grid-cols-2 gap-2">
                            <button
                              @click="shareToFacebook(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition-colors text-sm"
                            >
                              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                              </svg>
                              Facebook
                            </button>
                            <button
                              @click="shareToTwitter(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold transition-colors text-sm"
                            >
                              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                              </svg>
                              Twitter
                            </button>
                            <button
                              @click="shareToLinkedIn(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition-colors text-sm"
                            >
                              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                              </svg>
                              LinkedIn
                            </button>
                            <button
                              @click="shareToWhatsApp(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-green-50 hover:bg-green-100 text-green-700 font-semibold transition-colors text-sm"
                            >
                              <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                              </svg>
                              WhatsApp
                            </button>
                            <button
                              @click="shareViaEmail(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold transition-colors text-sm"
                            >
                              <Send class="w-5 h-5" />
                              Email
                            </button>
                            <button
                              @click="copyToClipboard(job)"
                              class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 font-semibold transition-colors text-sm"
                            >
                              <Copy class="w-5 h-5" />
                              Copy Link
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Pagination -->
              <div v-if="jobs.links && jobs.links.length > 3" class="flex justify-center mt-10">
                <div class="flex gap-3 bg-white rounded-2xl shadow-xl border-2 border-gray-100 p-2">
                  <Link
                    v-for="(link, index) in jobs.links"
                    :key="index"
                    :href="link.url || '#'"
                    :class="[
                      'px-5 py-2.5 rounded-xl border-2 transition-all font-bold text-sm',
                      link.active 
                        ? 'bg-gradient-to-r from-orange-500 to-red-500 text-white border-orange-500 shadow-lg scale-110' 
                        : 'bg-white text-gray-700 border-gray-200 hover:bg-orange-50 hover:border-orange-300 hover:scale-105',
                      !link.url ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
                    ]"
                    v-html="link.label"
                  />
                </div>
              </div>
            </div>

            <!-- Empty State -->
            <div v-else class="bg-gradient-to-br from-white via-orange-50/30 to-white rounded-2xl shadow-2xl border-2 border-gray-100 p-16 text-center relative overflow-hidden">
              <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-orange-100/30 to-red-100/30 rounded-full blur-3xl -mr-32 -mt-32"></div>
              <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-tr from-orange-50/40 to-transparent rounded-full blur-2xl -ml-24 -mb-24"></div>
              <div class="max-w-md mx-auto relative z-10">
                <div class="bg-gradient-to-br from-orange-100 to-red-100 w-24 h-24 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-xl">
                  <Briefcase class="h-12 w-12 text-orange-600" />
                </div>
                <h3 class="text-3xl font-extrabold text-gray-900 mb-3">No jobs found</h3>
                <p class="text-gray-600 mb-8 text-lg">
                  {{ hasActiveFilters ? 'Try adjusting your filters to see more results.' : 'Check back soon for new opportunities.' }}
                </p>
                <button
                  v-if="hasActiveFilters"
                  @click="clearFilters"
                  class="px-8 py-4 bg-gradient-to-r from-orange-500 via-orange-600 to-red-500 text-white rounded-xl hover:from-orange-600 hover:via-orange-700 hover:to-red-600 transition-all font-bold shadow-xl hover:shadow-2xl hover:scale-105"
                >
                  Clear Filters
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </MainLayout>
</template>

<style scoped>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css');

.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}

.custom-scrollbar::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #f97316;
  border-radius: 10px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background: #ea580c;
}

/* Mobile Filter Sidebar Styles */
.mobile-filter-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 40;
}

.mobile-filter-sidebar {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  z-index: 50;
  transform: translateX(-100%);
  transition: transform 0.3s ease-out;
  overflow: hidden;
}

.mobile-filter-sidebar--open {
  transform: translateX(0);
}

.mobile-filter-content {
  max-height: calc(100vh - 80px);
  overflow-y: auto;
}

/* Hide on desktop */
@media (min-width: 1024px) {
  .mobile-filter-sidebar,
  .mobile-filter-backdrop {
    display: none !important;
  }
}

/* Sponsored products slider (same as homepage) */
.imart-promotions-slider-wrap { position: relative; }
.imart-promotions-track { width: 100%; }
.imart-promotions-inner { gap: 1.5rem; }
.imart-promo-card { display: block; }
.imart-promotions-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  width: 44px; height: 44px; border-radius: 50%;
  background: rgba(255,255,255,.95); box-shadow: 0 4px 16px rgba(0,0,0,.15);
  border: 1px solid rgba(99,102,241,.2); color: #374151;
  display: flex; align-items: center; justify-content: center; z-index: 5;
  cursor: pointer; transition: all 0.2s ease;
}
.imart-promotions-nav:hover { background: #fff; color: #4f46e5; box-shadow: 0 6px 20px rgba(99,102,241,.25); }
.imart-promotions-prev { left: -12px; }
.imart-promotions-next { right: -12px; }
@media (max-width: 768px) {
  .imart-promotions-prev { left: 8px; }
  .imart-promotions-next { right: 8px; }
  .imart-promotions-nav { width: 36px; height: 36px; }
}
.imart-promotions-dots { margin-top: 0.5rem; }
@media (min-width: 768px) {
  .imart-promotions-dots { margin-top: 0.5rem; }
}
</style>
