<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { router, useForm, Head, Link, usePage } from '@inertiajs/vue3'
import MainLayout from '@/components/layout/MainLayout.vue'
import { 
  ArrowLeft, Briefcase, MapPin, DollarSign, Clock, 
  Building2, Users, Calendar, CheckCircle2, 
  FileText, Share2, Bookmark, Send, Copy, X, XCircle
} from 'lucide-vue-next'
import Button from '@/components/ui/button.vue'

const props = defineProps({
  job: {
    type: Object,
    required: true
  },
  hasApplied: {
    type: Boolean,
    default: false
  },
  application: {
    type: Object,
    default: null
  },
  buyerFiles: {
    type: Array,
    default: () => []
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
})


const formatCurrency = (amount, currency = 'NGN') => {
  if (!amount && amount !== 0) return 'Negotiable'
  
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


const getApplicationStatusColor = (status) => {
  switch (status) {
    case 'accepted':
      return 'bg-green-100 text-green-800 border-green-200'
    case 'rejected':
      return 'bg-red-100 text-red-800 border-red-200'
    case 'reviewed':
      return 'bg-blue-100 text-blue-800 border-blue-200'
    default:
      return 'bg-yellow-100 text-yellow-800 border-yellow-200'
  }
}

const page = usePage()
const isAuthenticated = computed(() => {
  return page?.props?.auth?.user !== undefined && page?.props?.auth?.user !== null
})

const isBuyer = computed(() => {
  const user = page?.props?.auth?.user
  if (!user) return false
  return user.role === 'buyer' || user.role === 'customer'
})

// Share functionality
const showShareMenu = ref(false)
const shareUrl = computed(() => {
  return typeof window !== 'undefined' ? window.location.href : ''
})
const shareText = computed(() => {
  return `Check out this job: ${job.title} at ${job.vendor?.store_name || 'Company'}`
})

const shareToFacebook = () => {
  const url = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl.value)}`
  window.open(url, '_blank', 'width=600,height=400')
  showShareMenu.value = false
}

const shareToTwitter = () => {
  const url = `https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText.value)}&url=${encodeURIComponent(shareUrl.value)}`
  window.open(url, '_blank', 'width=600,height=400')
  showShareMenu.value = false
}

const shareToLinkedIn = () => {
  const url = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl.value)}`
  window.open(url, '_blank', 'width=600,height=400')
  showShareMenu.value = false
}

const shareToWhatsApp = () => {
  const url = `https://wa.me/?text=${encodeURIComponent(`${shareText.value} ${shareUrl.value}`)}`
  window.open(url, '_blank')
  showShareMenu.value = false
}

const shareViaEmail = () => {
  const subject = encodeURIComponent(`Job Opportunity: ${job.title}`)
  const body = encodeURIComponent(`${shareText.value}\n\n${shareUrl.value}`)
  const url = `mailto:?subject=${subject}&body=${body}`
  window.location.href = url
  showShareMenu.value = false
}

const copyToClipboard = async () => {
  try {
    await navigator.clipboard.writeText(shareUrl.value)
    // You can add a toast notification here if you have toast available
    alert('Link copied to clipboard!')
    showShareMenu.value = false
  } catch (err) {
    console.error('Failed to copy:', err)
    alert('Failed to copy link')
  }
}

// Close share menu when clicking outside
const handleClickOutside = (event) => {
  if (showShareMenu.value && !event.target.closest('.share-menu-container')) {
    showShareMenu.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})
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
    <Head :title="`${job.title} - Job Details`" />
    
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-orange-50 pb-12">
      <!-- Hero Section -->
      <section class="relative overflow-hidden py-8 md:py-12 min-h-[280px] md:min-h-[320px] flex items-center">
        <!-- Background Image -->
        <div 
          class="absolute inset-0 bg-cover bg-center bg-no-repeat scale-105 transition-transform duration-700"
          style="background-image: url('https://images.unsplash.com/photo-1551434678-e076c223a692?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80');"
        ></div>
        
        <!-- Beautiful Overlay -->
        <div class="absolute inset-0 bg-gradient-to-br from-orange-900/90 via-orange-800/85 to-red-900/90"></div>
        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
        
        <!-- Decorative elements -->
        <div class="absolute top-0 right-0 w-72 h-72 bg-white/5 rounded-full blur-3xl -mr-36 -mt-36"></div>
        <div class="absolute bottom-0 left-0 w-72 h-72 bg-white/5 rounded-full blur-3xl -ml-36 -mb-36"></div>
        
        <div class="imart-container relative z-10 w-full hero-content-wrapper">
          <!-- Back Arrow Button - Positioned at top left on mobile, left side vertically centered on desktop -->
          <Link 
            href="/jobs" 
            class="back-arrow-button absolute top-4 left-0 md:top-1/2 md:-translate-y-1/2 inline-flex items-center justify-center text-white/90 hover:text-white transition-all group backdrop-blur-sm bg-white/10 w-10 h-10 rounded-lg border border-white/20 hover:bg-white/20 shadow-lg z-20"
          >
            <ArrowLeft class="h-5 w-5 group-hover:-translate-x-1 transition-transform" />
          </Link>
          
          <div class="hero-content text-white pt-16 md:pt-0">
            <div class="flex flex-col items-center gap-4 mb-5">
              <div class="w-full text-center">
                <h1 class="text-3xl md:text-4xl lg:text-5xl font-black tracking-tight mb-3 drop-shadow-2xl leading-tight">
                  {{ job.title }}
                </h1>
                <div class="flex items-center justify-center gap-3 text-white/95">
                  <!-- Vendor Logo -->
                  <div class="flex-shrink-0">
                    <div v-if="job.vendor?.store_logo" class="w-10 h-10 md:w-12 md:h-12 rounded-lg overflow-hidden border-2 border-white/40 shadow-lg">
                      <img 
                        :src="job.vendor.store_logo" 
                        :alt="job.vendor?.store_name || 'Company'"
                        class="w-full h-full object-cover"
                        @error="$event.target.style.display='none'; $event.target.nextElementSibling.style.display='flex'"
                      />
                      <div class="w-full h-full bg-white/30 backdrop-blur-sm flex items-center justify-center text-white font-bold text-base" style="display: none;">
                        {{ job.vendor?.company_initial || (job.vendor?.store_name?.charAt(0) || 'C') }}
                      </div>
                    </div>
                    <div v-else class="w-10 h-10 md:w-12 md:h-12 rounded-lg bg-white/30 backdrop-blur-sm flex items-center justify-center text-white font-bold text-base border-2 border-white/40 shadow-lg">
                      {{ job.vendor?.company_initial || (job.vendor?.store_name?.charAt(0) || 'C') }}
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="text-base md:text-lg font-bold drop-shadow-lg">{{ job.vendor?.store_name || 'Company' }}</span>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="flex flex-wrap items-center justify-center gap-2.5 mt-6" style="display:flex;flex-direction: row !important;">
              <div v-if="job.location" class="flex items-center gap-2 bg-white/20 backdrop-blur-lg px-4 py-2 rounded-full border border-white/30 shadow-md hover:bg-white/25 transition-all">
                <MapPin class="h-3.5 w-3.5" />
                <span class="text-xs md:text-sm font-semibold">{{ job.location }}</span>
              </div>
              <div v-if="job.department" class="flex items-center gap-2 bg-white/20 backdrop-blur-lg px-4 py-2 rounded-full border border-white/30 shadow-md hover:bg-white/25 transition-all">
                <Briefcase class="h-3.5 w-3.5" />
                <span class="text-xs md:text-sm font-semibold">{{ job.department }}</span>
              </div>
              <div v-if="job.type" class="flex items-center gap-2 bg-white/20 backdrop-blur-lg px-4 py-2 rounded-full border border-white/30 shadow-md hover:bg-white/25 transition-all">
                <Clock class="h-3.5 w-3.5" />
                <span class="text-xs md:text-sm font-semibold">{{ job.type }}</span>
              </div>
              <div class="flex items-center gap-2 bg-white/20 backdrop-blur-lg px-4 py-2 rounded-full border border-white/30 shadow-md hover:bg-white/25 transition-all">
                <Users class="h-3.5 w-3.5" />
                <span class="text-xs md:text-sm font-semibold">{{ job.applicants_count || 0 }} applicants</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <div class="imart-container -mt-4 md:-mt-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Content -->
          <div class="lg:col-span-2 space-y-6">
            <!-- Job Details Card -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
              <!-- Card Header -->
              <div class="bg-gradient-to-r from-gray-50 to-orange-50 px-6 md:px-8 py-5 border-b border-gray-200">
                <div class="flex items-start justify-between">
                  <div>
                    <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-1">Job Description</h2>
                    <p class="text-sm text-gray-600">Detailed information about this position</p>
                  </div>
                  <div class="flex items-center gap-2 relative share-menu-container">
                    <button 
                      @click="showShareMenu = !showShareMenu"
                      class="p-2.5 rounded-lg hover:bg-white transition-colors border border-gray-200 shadow-sm" 
                      title="Share"
                    >
                      <Share2 class="h-5 w-5 text-gray-600" />
                    </button>
                    
                    <!-- Share Menu Dropdown -->
                    <div 
                      v-if="showShareMenu"
                      class="absolute right-0 top-full mt-2 bg-white rounded-xl shadow-2xl border-2 border-gray-100 p-4 z-50 min-w-[240px]"
                    >
                      <div class="flex items-center justify-between mb-3 pb-3 border-b border-gray-200">
                        <h3 class="text-sm font-bold text-gray-900">Share this job</h3>
                        <button 
                          @click="showShareMenu = false"
                          class="p-1 rounded-lg hover:bg-gray-100 transition-colors"
                        >
                          <X class="h-4 w-4 text-gray-500" />
                        </button>
                      </div>
                      <div class="grid grid-cols-2 gap-2">
                        <button
                          @click="shareToFacebook"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition-colors text-sm"
                        >
                          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                          </svg>
                          Facebook
                        </button>
                        <button
                          @click="shareToTwitter"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-semibold transition-colors text-sm"
                        >
                          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                          </svg>
                          Twitter
                        </button>
                        <button
                          @click="shareToLinkedIn"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold transition-colors text-sm"
                        >
                          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                          </svg>
                          LinkedIn
                        </button>
                        <button
                          @click="shareToWhatsApp"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-green-50 hover:bg-green-100 text-green-700 font-semibold transition-colors text-sm"
                        >
                          <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                          </svg>
                          WhatsApp
                        </button>
                        <button
                          @click="shareViaEmail"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold transition-colors text-sm"
                        >
                          <Send class="w-5 h-5" />
                          Email
                        </button>
                        <button
                          @click="copyToClipboard"
                          class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 font-semibold transition-colors text-sm"
                        >
                          <Copy class="w-5 h-5" />
                          Copy Link
                        </button>
                      </div>
                    </div>
                    
                    <button class="p-2.5 rounded-lg hover:bg-white transition-colors border border-gray-200 shadow-sm" title="Save">
                      <Bookmark class="h-5 w-5 text-gray-600" />
                    </button>
                  </div>
                </div>
              </div>
              
              <!-- Card Body -->
              <div class="p-6 md:p-8">
                <div class="prose max-w-none">
                  <div class="text-gray-700 leading-relaxed whitespace-pre-line text-base">
                    {{ job.description }}
                  </div>
                </div>

                <div v-if="job.requirements" class="mt-8 pt-8 border-t border-gray-200">
                  <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center">
                      <FileText class="h-5 w-5 text-orange-600" />
                    </div>
                    <h3 class="text-xl font-bold text-gray-900">Requirements</h3>
                  </div>
                  <div class="text-gray-700 leading-relaxed whitespace-pre-line text-base pl-14">
                    {{ job.requirements }}
                  </div>
                </div>

                <div v-if="job.required_file_types && job.required_file_types.length > 0" class="mt-8 pt-8 border-t border-gray-200">
                  <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                      <FileText class="h-5 w-5 text-blue-600" />
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">Required Documents</h3>
                  </div>
                  <div class="flex flex-wrap gap-2.5 pl-14">
                    <span
                      v-for="fileType in job.required_file_types"
                      :key="fileType"
                      class="px-4 py-2 bg-gradient-to-r from-orange-50 to-red-50 text-orange-700 text-sm font-semibold rounded-lg border border-orange-200 shadow-sm hover:shadow-md transition-shadow"
                    >
                      {{ fileType }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Sidebar -->
          <div class="space-y-6">
            <!-- Application Card -->
            <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
              <!-- Header with gradient -->
              <div class="bg-gradient-to-r from-orange-500 to-red-500 p-6 text-white">
                <h3 class="text-lg font-bold mb-1">Salary Range</h3>
                <div class="flex items-center gap-2 text-2xl md:text-3xl font-extrabold">
                  <DollarSign class="h-6 w-6 md:h-7 md:w-7" />
                  <span>{{ formatSalaryRange(job) }}</span>
                </div>
              </div>

              <div class="p-6">
                <!-- Job Info -->
                <div class="space-y-4 mb-6 pb-6 border-b border-gray-200">
                  <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-orange-50 flex items-center justify-center">
                      <Calendar class="h-5 w-5 text-orange-600" />
                    </div>
                    <div>
                      <p class="text-xs text-gray-500 mb-0.5">Posted Date</p>
                      <p class="text-sm font-semibold text-gray-900">{{ job.created_at }}</p>
                    </div>
                  </div>
                  <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-blue-50 flex items-center justify-center">
                      <Users class="h-5 w-5 text-blue-600" />
                    </div>
                    <div>
                      <p class="text-xs text-gray-500 mb-0.5">Total Applications</p>
                      <p class="text-sm font-semibold text-gray-900">{{ job.applicants_count || 0 }} applicants</p>
                    </div>
                  </div>
                  <div v-if="job.location" class="flex items-start gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-green-50 flex items-center justify-center">
                      <MapPin class="h-5 w-5 text-green-600" />
                    </div>
                    <div>
                      <p class="text-xs text-gray-500 mb-0.5">Location</p>
                      <p class="text-sm font-semibold text-gray-900">{{ job.location }}</p>
                    </div>
                  </div>
                  <div v-if="job.type" class="flex items-start gap-3">
                    <div class="flex-shrink-0 w-10 h-10 rounded-lg bg-purple-50 flex items-center justify-center">
                      <Clock class="h-5 w-5 text-purple-600" />
                    </div>
                    <div>
                      <p class="text-xs text-gray-500 mb-0.5">Job Type</p>
                      <p class="text-sm font-semibold text-gray-900">{{ job.type }}</p>
                    </div>
                  </div>
                </div>

                <!-- Application Status or Apply Button -->
                <div v-if="hasApplied && application" class="space-y-4">
                  <div>
                    <p class="text-xs text-gray-500 mb-2">Application Status</p>
                    <span
                      :class="[
                        'inline-flex items-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold border w-full justify-center',
                        getApplicationStatusColor(application.status)
                      ]"
                    >
                      <CheckCircle2 v-if="application.status === 'accepted'" class="h-4 w-4" />
                      <XCircle v-else-if="application.status === 'rejected'" class="h-4 w-4" />
                      <span>{{ application.status.charAt(0).toUpperCase() + application.status.slice(1) }}</span>
                    </span>
                  </div>
                  <Button
                    variant="outline"
                    class="w-full border-2"
                    @click="router.visit(`/buyer/jobs/applications/${application.id}`)"
                  >
                    View Application Details
                  </Button>
                </div>
                <div v-else class="space-y-3">
                  <Button
                    v-if="isAuthenticated && isBuyer"
                    class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-semibold py-3.5 rounded-lg shadow-lg hover:shadow-xl transition-all"
                    @click="router.visit(`/buyer/jobs/${job.id}/apply`)"
                  >
                    <Send class="h-5 w-5 mr-2 inline" />
                    Apply Now
                  </Button>
                  <div v-else class="space-y-3">
                    <p class="text-xs text-gray-600 text-center leading-relaxed">
                      {{ isAuthenticated && !isBuyer ? 'You must have a buyer account to apply for jobs.' : 'Please log in as a buyer to apply for this job' }}
                    </p>
                    <Button
                      class="w-full bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-semibold py-3.5 rounded-lg shadow-lg hover:shadow-xl transition-all"
                      @click="router.visit(`/buyer/login?redirect=${encodeURIComponent(`/buyer/jobs/${job.id}/apply`)}`)"
                    >
                      <Send class="h-5 w-5 mr-2 inline" />
                      {{ isAuthenticated && !isBuyer ? 'Switch to Buyer Account' : 'Login to Apply' }}
                    </Button>
                    <p v-if="!isAuthenticated" class="text-xs text-gray-500 text-center">
                      Don't have an account? 
                      <Link href="/buyer/register" class="text-orange-600 hover:text-orange-700 font-semibold underline">
                        Sign up here
                      </Link>
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Quick Info Card -->
            <div class="bg-gradient-to-br from-orange-50 via-red-50 to-orange-50 rounded-2xl border-2 border-orange-100 p-6 shadow-sm">
              <div class="flex items-center gap-2 mb-5">
                <div class="w-8 h-8 rounded-lg bg-orange-500 flex items-center justify-center">
                  <Briefcase class="h-4 w-4 text-white" />
                </div>
                <h3 class="text-lg font-bold text-gray-900">Job Summary</h3>
              </div>
              <div class="space-y-4">
                <div class="flex items-center justify-between py-2 border-b border-orange-100 last:border-0">
                  <span class="text-sm text-gray-600 font-medium">Department</span>
                  <span class="text-sm font-bold text-gray-900">{{ job.department || 'N/A' }}</span>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-orange-100 last:border-0">
                  <span class="text-sm text-gray-600 font-medium">Job Type</span>
                  <span class="text-sm font-bold text-gray-900">{{ job.type || 'Full-time' }}</span>
                </div>
                <div class="flex items-center justify-between py-2 border-b border-orange-100 last:border-0">
                  <span class="text-sm text-gray-600 font-medium">Location</span>
                  <span class="text-sm font-bold text-gray-900">{{ job.location || 'Remote' }}</span>
                </div>
                <div class="flex items-center justify-between py-2">
                  <span class="text-sm text-gray-600 font-medium">Applications</span>
                  <span class="text-sm font-bold text-gray-900">{{ job.applicants_count || 0 }}</span>
                </div>
              </div>
            </div>

            <!-- Company Card -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
              <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
                <Building2 class="h-5 w-5 text-orange-500" />
                About Company
              </h3>
              <div class="flex items-start gap-4">
                <div v-if="job.vendor?.store_logo" class="w-16 h-16 rounded-xl overflow-hidden border-2 border-orange-100 shadow-sm flex-shrink-0">
                  <img 
                    :src="job.vendor.store_logo" 
                    :alt="job.vendor?.store_name || 'Company'"
                    class="w-full h-full object-cover"
                    @error="$event.target.style.display='none'; $event.target.nextElementSibling.style.display='flex'"
                  />
                  <div class="w-full h-full bg-gradient-to-br from-orange-400 to-red-500 flex items-center justify-center text-white font-bold text-xl" style="display: none;">
                    {{ job.vendor?.company_initial || (job.vendor?.store_name?.charAt(0) || 'C') }}
                  </div>
                </div>
                <div v-else class="w-16 h-16 rounded-xl bg-gradient-to-br from-orange-400 to-red-500 flex items-center justify-center text-white font-bold text-xl border-2 border-orange-100 shadow-sm flex-shrink-0">
                  {{ job.vendor?.company_initial || (job.vendor?.store_name?.charAt(0) || 'C') }}
                </div>
                <div class="flex-1 min-w-0">
                  <h4 class="text-base font-bold text-gray-900 mb-1 truncate">{{ job.vendor?.store_name || 'Company Name' }}</h4>
                  <p class="text-xs text-gray-600 mb-2">Verified employer</p>
                  <div class="flex items-center gap-1">
                    <CheckCircle2 class="h-4 w-4 text-green-500" />
                    <span class="text-xs text-gray-600">Verified</span>
                  </div>
                </div>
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

/* Hero Content Centering - Enforced with CSS */
.hero-content-wrapper {
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  min-height: 100% !important;
  position: relative !important;
}

.hero-content {
  width: 100% !important;
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
  text-align: center !important;
}

.hero-content h1,
.hero-content > div {
  width: 100% !important;
  display: flex !important;
  flex-direction: column !important;
  align-items: center !important;
  justify-content: center !important;
}

.back-arrow-button {
  position: absolute !important;
  left: 0 !important;
}

@media (min-width: 768px) {
  .back-arrow-button {
    top: 50% !important;
    transform: translateY(-50%) !important;
  }
}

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
</style>
