<script setup>
import { computed, ref, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { collectFontValuesFromConfig, getGoogleFontsUrlForFontValues } from '@/lib/bannerFonts'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import CardContent from "@/components/ui/card-content.vue"
import Button from "@/components/ui/button.vue"
import { 
  Image, Palette, Monitor, Smartphone, TrendingUp, 
  ArrowRight, CheckCircle2, Clock, XCircle, AlertCircle, Trash2, Eye, X, Upload, CreditCard, Wallet
} from 'lucide-vue-next'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import BannerDesignPreview from '@/components/vendor/BannerDesignPreview.vue'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'

const page = usePage()
const props = defineProps({
  slots: { type: Array, default: () => [] },
  banners: { type: Object, default: () => ({ data: [] }) },
  error: { type: String, default: '' },
  wallet_balance: { type: Number, default: 0 },
})
const flashSuccess = computed(() => page.props.flash?.success || '')
const flashError = computed(() => page.props.flash?.error || '')

// Upload direct image modal
const uploadSlot = ref(null)
const uploadForm = ref({
  desktop_image: null,
  mobile_image: null,
  pricing_id: '',
  title: '',
})
const uploadSubmitting = ref(false)
const uploadError = ref('')

function openUploadModal(slot) {
  uploadSlot.value = slot
  uploadForm.value = {
    desktop_image: null,
    mobile_image: null,
    pricing_id: slot.pricings?.[0]?.id ?? '',
    title: '',
  }
  uploadError.value = ''
}
function closeUploadModal() {
  uploadSlot.value = null
  uploadSubmitting.value = false
  uploadError.value = ''
}
function submitUpload() {
  if (!uploadSlot.value) return
  const slot = uploadSlot.value
  if (!uploadForm.value.desktop_image) {
    uploadError.value = 'Please select a desktop image (exact dimensions: ' + getSlotDimensionsLabel(slot, 'desktop') + ').'
    return
  }
  if (slot.dimensions?.requiresMobile && !uploadForm.value.mobile_image) {
    uploadError.value = 'This slot requires a mobile image (exact dimensions: ' + getSlotDimensionsLabel(slot, 'mobile') + ').'
    return
  }
  if (!uploadForm.value.pricing_id) {
    uploadError.value = 'Please select a duration.'
    return
  }
  uploadSubmitting.value = true
  uploadError.value = ''
  const formData = new FormData()
  formData.append('banner_slot_id', slot.id)
  formData.append('pricing_id', uploadForm.value.pricing_id)
  formData.append('pay_later', '1')
  formData.append('desktop_image', uploadForm.value.desktop_image)
  if (uploadForm.value.mobile_image) formData.append('mobile_image', uploadForm.value.mobile_image)
  if (uploadForm.value.title) formData.append('title', uploadForm.value.title)
  router.post('/vendor/banner-promotions', formData, {
    preserveScroll: true,
    onSuccess: () => { closeUploadModal() },
    onError: (err) => { uploadError.value = err.payment || err.desktop_image || err.mobile_image || 'Upload failed.' },
    onFinish: () => { uploadSubmitting.value = false },
  })
}

// Pay for unpaid banner modal: pick duration (admin-set pricings), price auto-calculates, then pay
const payBanner = ref(null)
const payMethod = ref('wallet')
const selectedPayPricingId = ref('')
const paySubmitting = ref(false)

const payBannerSlot = computed(() => {
  if (!payBanner.value) return null
  return bannerSlots.value.find(s => s.id === payBanner.value.banner_slot_id)
})

const payBannerPricings = computed(() => payBannerSlot.value?.pricings || [])

const selectedPayPricing = computed(() => {
  if (!selectedPayPricingId.value || !payBannerPricings.value.length) return null
  return payBannerPricings.value.find(p => String(p.id) === String(selectedPayPricingId.value)) || payBannerPricings.value[0]
})

const payAmount = computed(() => selectedPayPricing.value ? Number(selectedPayPricing.value.price || 0) : Number(payBanner.value?.price || 0))

function openPayModal(banner) {
  payBanner.value = banner
  payMethod.value = 'wallet'
  paySubmitting.value = false
  const slot = bannerSlots.value.find(s => s.id === banner.banner_slot_id)
  const pricings = slot?.pricings || []
  const match = pricings.find(p => Number(p.duration_days) === Number(banner.duration_days))
  selectedPayPricingId.value = match ? String(match.id) : (pricings[0] ? String(pricings[0].id) : '')
}
function closePayModal() {
  payBanner.value = null
  selectedPayPricingId.value = ''
  paySubmitting.value = false
}
function submitPay() {
  if (!payBanner.value) return
  if (!selectedPayPricingId.value && payBannerPricings.value.length) {
    selectedPayPricingId.value = String(payBannerPricings.value[0].id)
  }
  paySubmitting.value = true
  const data = { payment_method: payMethod.value }
  if (selectedPayPricingId.value) data.pricing_id = Number(selectedPayPricingId.value)
  router.post(`/vendor/banner-promotions/${payBanner.value.id}/pay`, data, {
    preserveScroll: true,
    onFinish: () => { paySubmitting.value = false },
  })
  closePayModal()
}

// Define banner slots with their exact dimensions
const bannerSlots = computed(() => {
  const slots = props.slots || []
  
  // Map slot codes to predefined dimensions (ensuring correct values)
  const dimensionMap = {
    'HERO_MAIN_SLIDER': {
      desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
      mobile: { minWidth: 380, maxWidth: 380, minHeight: 220, maxHeight: 220 },
      requiresMobile: true,
    },
    'HERO_SIDE_TOP': {
      desktop: { minWidth: 300, maxWidth: 500, minHeight: 200, maxHeight: 280 },
      mobile: { minWidth: 300, maxWidth: 500, minHeight: 200, maxHeight: 280 }, // Same for mobile
      requiresMobile: false,
    },
    'HERO_SIDE_BOTTOM': {
      desktop: { minWidth: 300, maxWidth: 500, minHeight: 200, maxHeight: 280 },
      mobile: { minWidth: 300, maxWidth: 500, minHeight: 200, maxHeight: 280 }, // Same for mobile
      requiresMobile: false,
    },
    'PRODUCTS_HERO_BANNER_1': {
      desktop: { minWidth: 1400, maxWidth: 1400, minHeight: 288, maxHeight: 288 },
      mobile: { minWidth: 300, maxWidth: 500, minHeight: 200, maxHeight: 280 },
      requiresMobile: true,
    },
  }

  return slots
    .filter(slot => slot.code !== 'PRODUCTS_HERO_BANNER_2' && slot.code !== 'PRODUCTS_HERO_BANNER') // Remove PRODUCTS_HERO_BANNER_2 and PRODUCTS_HERO_BANNER
    .map(slot => {
      const dims = dimensionMap[slot.code] || {
        desktop: {
          minWidth: slot.desktop_width_min || 800,
          maxWidth: slot.desktop_width_max || 1200,
          minHeight: slot.desktop_height_min || 350,
          maxHeight: slot.desktop_height_max || 550,
        },
        mobile: {
          minWidth: slot.mobile_width_min ?? 380,
          maxWidth: slot.mobile_width_max ?? 380,
          minHeight: slot.mobile_height_min ?? 220,
          maxHeight: slot.mobile_height_max ?? 220,
        },
        requiresMobile: !!slot.mobile_width_min,
      }

      return {
        ...slot,
        dimensions: dims,
      }
    }).sort((a, b) => (a.display_order || 0) - (b.display_order || 0))
})

const getBannerStatusCount = (slotCode, status) => {
  return props.banners.data.filter(b => 
    b.banner_slot?.code === slotCode && b.status === status
  ).length
}
const getUnpaidCount = (slotCode) => {
  return props.banners.data.filter(b => 
    b.banner_slot?.code === slotCode && b.payment_status === 'unpaid'
  ).length
}

const openBannerCustomizer = (slot) => {
  const dims = slot.dimensions
  
  // Build URL with dimensions
  const params = new URLSearchParams({
    slot_code: slot.code,
    desktop_min_w: dims.desktop.minWidth,
    desktop_max_w: dims.desktop.maxWidth,
    desktop_min_h: dims.desktop.minHeight,
    desktop_max_h: dims.desktop.maxHeight,
    mobile_min_w: dims.mobile.minWidth,
    mobile_max_w: dims.mobile.maxWidth,
    mobile_min_h: dims.mobile.minHeight,
    mobile_max_h: dims.mobile.maxHeight,
  })

  router.visit(`/vendor/banner-customizer?${params.toString()}`)
}

const getMinPrice = (slot) => {
  if (!slot.pricings || slot.pricings.length === 0) return 0
  return Math.min(...slot.pricings.map(p => Number(p.price || 0)))
}

const getMaxPrice = (slot) => {
  if (!slot.pricings || slot.pricings.length === 0) return 0
  return Math.max(...slot.pricings.map(p => Number(p.price || 0)))
}

const deleteBanner = (bannerId) => {
  if (confirm('Are you sure you want to delete this banner? If payment was made, it will be refunded to your wallet.')) {
    router.delete(`/vendor/banner-promotions/${bannerId}`, { preserveScroll: true })
  }
}

// Use highest dimensions only (no threshold) — same in modals and cards
const getDesignDimensions = (banner) => {
  const slot = bannerSlots.value.find(s => s.code === banner.banner_slot?.code)
  const dims = slot?.dimensions || {
    desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
    mobile: { minWidth: 380, maxWidth: 380, minHeight: 220, maxHeight: 220 },
  }
  return {
    desktop: {
      width: dims.desktop.maxWidth,
      height: dims.desktop.maxHeight,
    },
    mobile: {
      width: dims.mobile.maxWidth,
      height: dims.mobile.maxHeight,
    },
  }
}

// Get slot for a banner (for dimensions and pricings)
function getSlotForBanner(banner) {
  if (!banner?.banner_slot_id) return null
  return bannerSlots.value.find(s => s.id === banner.banner_slot_id)
}

// Display string for slot: highest dimensions only (e.g. "1200 × 550px")
const getSlotDimensionsLabel = (slot, mode) => {
  const d = slot?.dimensions?.[mode] || {}
  const w = d.maxWidth ?? d.minWidth ?? (mode === 'desktop' ? 1200 : 380)
  const h = d.maxHeight ?? d.minHeight ?? (mode === 'desktop' ? 550 : 220)
  return `${w} × ${h}px`
}

// Scale factor to fit design in preview box (desktop max 360px wide, mobile max 200px wide)
const DESKTOP_PREVIEW_MAX_WIDTH = 360
const MOBILE_PREVIEW_MAX_WIDTH = 200

function getPreviewWrapperStyle(banner, mode) {
  const d = getDesignDimensions(banner)[mode]
  const maxW = mode === 'desktop' ? DESKTOP_PREVIEW_MAX_WIDTH : MOBILE_PREVIEW_MAX_WIDTH
  const scale = Math.min(1, maxW / d.width)
  return {
    width: Math.round(d.width * scale) + 'px',
    height: Math.round(d.height * scale) + 'px',
  }
}

function getPreviewInnerStyle(banner, mode) {
  const d = getDesignDimensions(banner)[mode]
  const maxW = mode === 'desktop' ? DESKTOP_PREVIEW_MAX_WIDTH : MOBILE_PREVIEW_MAX_WIDTH
  const scale = Math.min(1, maxW / d.width)
  return {
    width: d.width + 'px',
    height: d.height + 'px',
    transform: `scale(${scale})`,
  }
}

// Preview modal state
const previewBanner = ref(null)
const previewMode = ref('desktop')

const openPreview = (banner) => {
  previewBanner.value = banner
  previewMode.value = 'desktop'
}

const closePreview = () => {
  previewBanner.value = null
}

// Get banner config for preview (customizer stores banner_config inside settings; manual uploads have no/minimal config)
const getBannerConfig = (banner) => {
  const s = banner.settings || {}
  const config = s.banner_config || (s.textElements ? s : null)
  if (!config) {
    return { textElements: [], overlay: { desktop: { enabled: false }, mobile: { enabled: false } }, buttons: [] }
  }
  return config
}

// Background color for preview (customizer can use color instead of image per mode)
const getBannerBackgroundColor = (banner, mode) => {
  const c = getBannerConfig(banner)
  if (mode === 'mobile' && c.background_color_mobile) return c.background_color_mobile
  if (c.background_color) return c.background_color
  return null
}

// Load Google Fonts for all displayed customizer banners so font type/size match exactly
onMounted(() => {
  const configs = (props.banners?.data || []).map((b) => getBannerConfig(b))
  const fontValues = new Set()
  configs.forEach((c) => collectFontValuesFromConfig(c).forEach((v) => fontValues.add(v)))
  const url = getGoogleFontsUrlForFontValues([...fontValues])
  let link = document.getElementById('banner-promotions-fonts')
  if (url) {
    if (!link) {
      link = document.createElement('link')
      link.id = 'banner-promotions-fonts'
      link.rel = 'stylesheet'
      document.head.appendChild(link)
    }
    link.href = url
  } else if (link) link.remove()
})

// Format date in words (e.g. "January 15, 2026") for display
function formatDateWords(dateString) {
  if (!dateString) return '—'
  const d = new Date(dateString)
  if (Number.isNaN(d.getTime())) return '—'
  return new Intl.DateTimeFormat('en-US', { dateStyle: 'long' }).format(d)
}

// Slot display order for "Your Banner Submissions" (group by placement location)
const SUBMISSION_SLOT_ORDER = [
  { code: 'HERO_MAIN_SLIDER', name: 'Main Hero Slider (Large Banner)', placement: 'Left hero section on homepage' },
  { code: 'HERO_SIDE_TOP', name: 'Hero Right Side – Top', placement: 'Top right of homepage hero' },
  { code: 'HERO_SIDE_BOTTOM', name: 'Hero Right Side – Bottom', placement: 'Bottom right of homepage hero' },
  { code: 'PRODUCTS_HERO_BANNER_1', name: 'Products Hero Banner Slot 1', placement: 'Products page slider' },
]

const bannersBySlot = computed(() => {
  const list = props.banners?.data || []
  const byCode = {}
  list.forEach((b) => {
    const code = b.banner_slot?.code || 'OTHER'
    if (!byCode[code]) byCode[code] = []
    byCode[code].push(b)
  })
  return SUBMISSION_SLOT_ORDER.map(({ code, name, placement }) => ({
    code,
    name,
    placement,
    banners: byCode[code] || [],
  })).filter((s) => s.banners.length > 0)
})

// Get banner dimensions for preview
const getBannerDimensions = (banner) => {
  const slot = bannerSlots.value.find(s => s.code === banner.banner_slot?.code)
  return slot?.dimensions || {
    desktop: { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 },
    mobile: { minWidth: 380, maxWidth: 380, minHeight: 220, maxHeight: 220 },
  }
}

// Pattern background for wallet card
const patternBackground = computed(() => {
  const svg = encodeURIComponent('<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="#ffffff" fill-opacity="0.05"><path d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/></g></g></svg>')
  return `url('data:image/svg+xml,${svg}')`
})
</script>

<template>
  <VendorDashboardLayout>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-gray-50">
      <div class="p-4 lg:p-8 space-y-8">
        <!-- Header Section -->
        <div class="space-y-3">
          <div class="flex items-center gap-3">
            <div class="p-3 bg-gradient-to-br from-[#F68B1E] to-[#E67A0D] rounded-2xl shadow-lg">
              <Image class="h-7 w-7 text-white" />
            </div>
            <div>
              <h1 class="text-4xl font-extrabold text-gray-900 tracking-tight">Banner Promotions</h1>
              <p class="text-gray-600 mt-1.5 text-base">
                Create or upload banners for each slot. Use exact dimensions shown. Pay for a slot to send it for admin approval and activation.
              </p>
            </div>
          </div>
        </div>

        <!-- Success Message -->
        <div v-if="flashSuccess" class="rounded-xl border-2 border-green-300 bg-gradient-to-r from-green-50 to-green-100 p-5 text-sm text-green-800 flex items-start gap-3 shadow-sm">
          <CheckCircle2 class="h-5 w-5 flex-shrink-0 mt-0.5" />
          <p class="font-medium">{{ flashSuccess }}</p>
        </div>
        <!-- Error Message -->
        <div v-if="error || flashError" class="rounded-xl border-2 border-red-300 bg-gradient-to-r from-red-50 to-red-100 p-5 text-sm text-red-800 flex items-start gap-3 shadow-sm">
          <AlertCircle class="h-5 w-5 flex-shrink-0 mt-0.5" />
          <div>
            <p class="font-semibold mb-1">Error</p>
            <p>{{ error || flashError }}</p>
          </div>
        </div>

        <!-- Wallet Balance Card -->
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#F68B1E] via-[#FF9A3C] to-[#FFB366] shadow-2xl border-0">
          <div 
            class="absolute inset-0 opacity-20"
            :style="{ backgroundImage: patternBackground }"
          ></div>
          <div class="relative p-8">
            <div class="flex items-center justify-between">
              <div class="space-y-2">
                <p class="text-white/90 text-sm font-medium tracking-wide uppercase">Available Balance</p>
                <p class="text-5xl font-black text-white tracking-tight">₦{{ Number(wallet_balance || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</p>
                <p class="text-white/80 text-xs mt-2">Use this balance to promote your banners</p>
              </div>
              <div class="p-5 bg-white/20 backdrop-blur-sm rounded-2xl shadow-xl border border-white/30">
                <TrendingUp class="h-10 w-10 text-white" />
              </div>
            </div>
          </div>
        </div>

        <!-- Banner Slots Grid -->
        <div class="space-y-6">
          <div class="flex items-center justify-between">
            <h2 class="text-2xl font-bold text-gray-900">Available Banner Slots</h2>
            <p class="text-sm text-gray-500">{{ bannerSlots.length }} slot{{ bannerSlots.length !== 1 ? 's' : '' }} available</p>
          </div>
          
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div
              v-for="slot in bannerSlots"
              :key="slot.id"
              class="group relative bg-white rounded-2xl border border-gray-200 shadow-sm hover:shadow-xl transition-all duration-300 overflow-hidden"
            >
              <!-- Decorative gradient overlay -->
              <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-[#F68B1E]/5 to-transparent rounded-full -mr-32 -mt-32 group-hover:from-[#F68B1E]/10 transition-all duration-500"></div>
              
              <div class="relative p-6 space-y-5">
                <!-- Header -->
                <div class="flex items-start justify-between">
                  <div class="flex items-start gap-4 flex-1">
                    <div class="p-3 bg-gradient-to-br from-[#F68B1E] to-[#E67A0D] rounded-xl shadow-lg group-hover:shadow-xl transition-shadow">
                      <Image class="h-6 w-6 text-white" />
                    </div>
                    <div class="flex-1 min-w-0">
                      <h3 class="text-xl font-bold text-gray-900 mb-1.5 group-hover:text-[#F68B1E] transition-colors">
                        {{ slot.name }}
                      </h3>
                      <p class="text-sm text-gray-600 leading-relaxed">
                        {{ slot.description }}
                      </p>
                    </div>
                  </div>
                </div>

                <!-- Dimensions Cards -->
                <div class="grid grid-cols-1 gap-3">
                  <!-- Desktop -->
                  <div class="relative p-4 bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-200 hover:border-gray-300 transition-all group-hover:shadow-md">
                    <div class="flex items-center gap-3 mb-3">
                      <div class="p-2 bg-gray-100 rounded-lg">
                        <Monitor class="h-4 w-4 text-gray-700" />
                      </div>
                      <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">Desktop Size</span>
                    </div>
                    <p class="text-base font-bold text-gray-900">
                      {{ getSlotDimensionsLabel(slot, 'desktop') }}
                    </p>
                  </div>

                  <!-- Mobile -->
                  <div 
                    v-if="slot.dimensions.requiresMobile" 
                    class="relative p-4 bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl border-2 border-blue-200 hover:border-blue-300 transition-all group-hover:shadow-md"
                  >
                    <div class="flex items-center gap-3 mb-3">
                      <div class="p-2 bg-blue-100 rounded-lg">
                        <Smartphone class="h-4 w-4 text-blue-700" />
                      </div>
                      <span class="text-xs font-bold text-blue-700 uppercase tracking-wide">Mobile Size (Required)</span>
                    </div>
                    <p class="text-base font-bold text-gray-900">
                      {{ getSlotDimensionsLabel(slot, 'mobile') }}
                    </p>
                  </div>
                  <div 
                    v-else 
                    class="relative p-4 bg-gradient-to-br from-gray-50 to-white rounded-xl border border-gray-200 hover:border-gray-300 transition-all group-hover:shadow-md"
                  >
                    <div class="flex items-center gap-3 mb-3">
                      <div class="p-2 bg-gray-100 rounded-lg">
                        <Smartphone class="h-4 w-4 text-gray-700" />
                      </div>
                      <span class="text-xs font-bold text-gray-700 uppercase tracking-wide">Mobile (Same as Desktop)</span>
                    </div>
                    <p class="text-base font-bold text-gray-900">
                      {{ getSlotDimensionsLabel(slot, 'desktop') }}
                    </p>
                  </div>
                </div>

                <!-- Pricing Section -->
                <div class="pt-4 border-t border-gray-200">
                  <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Starting From</span>
                    <div class="text-right">
                      <span class="text-2xl font-black text-[#F68B1E]">
                        ₦{{ getMinPrice(slot).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                      </span>
                      <span v-if="getMinPrice(slot) !== getMaxPrice(slot)" class="text-sm font-semibold text-gray-500 ml-1">
                        - ₦{{ getMaxPrice(slot).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                      </span>
                    </div>
                  </div>
                  <div class="flex items-center gap-2 text-xs text-gray-500">
                    <div class="px-2.5 py-1 bg-gray-100 rounded-lg font-semibold">
                      {{ slot.pricings?.length || 0 }} Duration{{ (slot.pricings?.length || 0) !== 1 ? 's' : '' }}
                    </div>
                    <span>•</span>
                    <span>Flexible pricing options</span>
                  </div>
                </div>

                <!-- Status Badges -->
                <div class="pt-4 border-t border-gray-200">
                  <div class="flex items-center gap-3 flex-wrap">
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-green-50 rounded-lg border border-green-200">
                      <CheckCircle2 class="h-3.5 w-3.5 text-green-600" />
                      <span class="text-xs font-semibold text-green-700">{{ getBannerStatusCount(slot.code, 'approved') }} approved</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-amber-50 rounded-lg border border-amber-200">
                      <CreditCard class="h-3.5 w-3.5 text-amber-600" />
                      <span class="text-xs font-semibold text-amber-700">{{ getUnpaidCount(slot.code) }} unpaid</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-yellow-50 rounded-lg border border-yellow-200">
                      <Clock class="h-3.5 w-3.5 text-yellow-600" />
                      <span class="text-xs font-semibold text-yellow-700">{{ getBannerStatusCount(slot.code, 'pending') }} pending</span>
                    </div>
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-red-50 rounded-lg border border-red-200">
                      <XCircle class="h-3.5 w-3.5 text-red-600" />
                      <span class="text-xs font-semibold text-red-700">{{ getBannerStatusCount(slot.code, 'rejected') }} rejected</span>
                    </div>
                  </div>
                </div>

                <!-- CTA Buttons: Create banner (customizer) or Upload image (direct) -->
                <div class="mt-5 flex flex-col sm:flex-row gap-3">
                  <Button
                    class="flex-1 h-12 bg-gradient-to-r from-[#F68B1E] via-[#FF9A3C] to-[#F68B1E] hover:from-[#E67A0D] hover:via-[#F68B1E] hover:to-[#E67A0D] text-white font-bold text-sm shadow-lg hover:shadow-xl transition-all duration-300 rounded-xl"
                    @click.stop="openBannerCustomizer(slot)"
                  >
                    <Palette class="h-4 w-4 mr-2" />
                    Create Banner
                    <ArrowRight class="h-4 w-4 ml-2" />
                  </Button>
                  <Button
                    variant="outline"
                    class="flex-1 h-12 border-2 border-[#F68B1E] text-[#F68B1E] hover:bg-[#F68B1E] hover:text-white font-bold text-sm rounded-xl transition-all duration-300"
                    @click.stop="openUploadModal(slot)"
                  >
                    <Upload class="h-4 w-4 mr-2" />
                    Upload Image
                  </Button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Your Banner Submissions -->
        <div class="space-y-6">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="text-2xl font-bold text-gray-900">Your Banner Submissions</h2>
              <p class="text-sm text-gray-600 mt-1">Banners from the customizer (text, animations, buttons) and manually uploaded images both appear here. Pay the slot amount to send for admin approval; then track status and active dates.</p>
            </div>
            <div v-if="banners.data.length > 0" class="px-4 py-2 bg-gray-100 rounded-lg">
              <span class="text-sm font-semibold text-gray-700">{{ banners.data.length }} submission{{ banners.data.length !== 1 ? 's' : '' }}</span>
            </div>
          </div>

          <!-- Empty State -->
          <div v-if="banners.data.length === 0" class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-gray-50 to-white border-2 border-dashed border-gray-300 p-16">
            <div class="text-center">
              <div class="inline-flex p-4 bg-gray-100 rounded-2xl mb-6">
                <Image class="h-12 w-12 text-gray-400" />
              </div>
              <h3 class="text-xl font-bold text-gray-900 mb-2">No banner submissions yet</h3>
              <p class="text-gray-600 mb-6 max-w-md mx-auto">
                Get started by creating your first promotional banner. Choose a slot above and customize your design.
              </p>
              <div class="flex items-center justify-center gap-2 text-sm text-gray-500">
                <ArrowRight class="h-4 w-4" />
                <span>Select a banner slot to begin</span>
              </div>
            </div>
          </div>
          
          <!-- Banner Submissions List – grouped by placement location -->
          <div v-else class="space-y-10">
            <section
              v-for="slot in bannersBySlot"
              :key="slot.code"
              class="rounded-2xl border-2 border-gray-200 overflow-hidden bg-gradient-to-b from-gray-50/50 to-white shadow-sm"
            >
              <div class="px-6 py-4 bg-gradient-to-r from-[#F68B1E]/10 to-[#FF9A3C]/5 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900">{{ slot.name }}</h3>
                <p class="text-sm text-gray-600">{{ slot.placement }}</p>
                <span class="inline-block mt-2 px-3 py-1 rounded-full text-xs font-semibold bg-[#F68B1E]/20 text-[#B45309]">
                  {{ slot.banners.length }} submission{{ slot.banners.length !== 1 ? 's' : '' }}
                </span>
              </div>
              <div class="p-6 space-y-5">
                <div
                  v-for="banner in slot.banners"
                  :key="banner.id"
                  class="group relative bg-white rounded-2xl border-2 overflow-hidden transition-all duration-300 hover:shadow-xl"
              :class="{
                'border-green-300 bg-gradient-to-br from-green-50/50 to-white': banner.status === 'approved',
                'border-yellow-300 bg-gradient-to-br from-yellow-50/50 to-white': banner.status === 'pending' && banner.payment_status === 'paid',
                'border-amber-300 bg-gradient-to-br from-amber-50/50 to-white': banner.payment_status === 'unpaid',
                'border-red-300 bg-gradient-to-br from-red-50/50 to-white': banner.status === 'rejected',
              }"
            >
              <!-- Status indicator bar -->
              <div 
                class="absolute top-0 left-0 right-0 h-1"
                :class="{
                  'bg-gradient-to-r from-green-500 to-green-400': banner.status === 'approved',
                  'bg-gradient-to-r from-yellow-500 to-yellow-400': banner.status === 'pending' && banner.payment_status === 'paid',
                  'bg-gradient-to-r from-amber-500 to-amber-400': banner.payment_status === 'unpaid',
                  'bg-gradient-to-r from-red-500 to-red-400': banner.status === 'rejected',
                }"
              ></div>
              
              <div class="p-6">
                <div class="flex flex-col lg:flex-row gap-6">
                  <div class="flex flex-col md:flex-row gap-4">
                  <!-- Banner Previews -->
                  <div class="flex-shrink-0 flex flex-wrap gap-5 items-start">
                    <!-- Desktop Preview -->
                    <div class="flex flex-col">
                      <div class="flex items-center gap-2 mb-2">
                        <Monitor class="h-3.5 w-3.5 text-gray-500" />
                        <span class="text-xs font-bold text-gray-600 uppercase tracking-wide">Desktop</span>
                      </div>
                      <div
                        class="banner-preview-scaler rounded-xl border-2 border-gray-300 shadow-lg overflow-hidden flex items-start justify-start bg-white"
                        :style="getPreviewWrapperStyle(banner, 'desktop')"
                      >
                        <div
                          class="origin-top-left flex-shrink-0"
                          :style="getPreviewInnerStyle(banner, 'desktop')"
                        >
                          <BannerDesignPreview
                            :config="getBannerConfig(banner)"
                            :background-image-url="banner.desktop_image ? `/storage/${banner.desktop_image}` : null"
                            :background-color="getBannerBackgroundColor(banner, 'desktop')"
                            mode="desktop"
                            :width="getDesignDimensions(banner).desktop.width + 'px'"
                            :height="getDesignDimensions(banner).desktop.height + 'px'"
                            class="rounded-none border-0 shadow-none"
                          />
                        </div>
                      </div>
                    </div>
                    <!-- Mobile Preview -->
                    <div class="flex flex-col">
                      <div class="flex items-center gap-2 mb-2">
                        <Smartphone class="h-3.5 w-3.5 text-gray-500" />
                        <span class="text-xs font-bold text-gray-600 uppercase tracking-wide">Mobile</span>
                      </div>
                      <div
                        class="banner-preview-scaler rounded-xl border-2 border-gray-300 shadow-lg overflow-hidden flex items-start justify-start bg-white"
                        :style="getPreviewWrapperStyle(banner, 'mobile')"
                      >
                        <div
                          class="origin-top-left flex-shrink-0"
                          :style="getPreviewInnerStyle(banner, 'mobile')"
                        >
                          <BannerDesignPreview
                            :config="getBannerConfig(banner)"
                            :background-image-url="banner.mobile_image ? `/storage/${banner.mobile_image}` : null"
                            :background-color="getBannerBackgroundColor(banner, 'mobile')"
                            mode="mobile"
                            :width="getDesignDimensions(banner).mobile.width + 'px'"
                            :height="getDesignDimensions(banner).mobile.height + 'px'"
                            class="rounded-none border-0 shadow-none"
                          />
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Banner Details -->
                  <div class="flex-1 space-y-4 min-w-0">
                    <div class="flex items-start justify-between gap-4">
                      <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-3 mb-2">
                          <h3 class="text-xl font-bold text-gray-900 truncate">{{ banner.banner_slot?.name }}</h3>
                          <!-- Status Badge -->
                          <span
                            class="px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wide flex items-center gap-1.5 flex-shrink-0 shadow-sm"
                            :class="{
                              'bg-green-100 text-green-800 border border-green-300': banner.status === 'approved',
                              'bg-yellow-100 text-yellow-800 border border-yellow-300': banner.status === 'pending' && banner.payment_status === 'paid',
                              'bg-amber-100 text-amber-800 border border-amber-300': banner.payment_status === 'unpaid',
                              'bg-red-100 text-red-800 border border-red-300': banner.status === 'rejected',
                            }"
                          >
                            <CheckCircle2 v-if="banner.status === 'approved'" class="h-3.5 w-3.5" />
                            <Clock v-else-if="banner.status === 'pending' && banner.payment_status === 'paid'" class="h-3.5 w-3.5" />
                            <CreditCard v-else-if="banner.payment_status === 'unpaid'" class="h-3.5 w-3.5" />
                            <XCircle v-else class="h-3.5 w-3.5" />
                            {{ banner.payment_status === 'unpaid' ? 'Unpaid' : banner.status }}
                          </span>
                        </div>
                        <p v-if="banner.title" class="text-sm text-gray-600 mb-4">{{ banner.title }}</p>
                      </div>
                    </div>

                    <!-- Slot dimensions -->
                    <div v-if="getSlotForBanner(banner)" class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                      <span class="font-medium text-gray-600">Dimensions:</span>
                      <span>Desktop {{ getSlotDimensionsLabel(getSlotForBanner(banner), 'desktop') }}</span>
                      <span class="text-gray-400">·</span>
                      <span>Mobile {{ getSlotDimensionsLabel(getSlotForBanner(banner), 'mobile') }}</span>
                    </div>

                    <!-- Info Grid: Payment, Duration, Price -->
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                      <div class="p-3 bg-gray-50 rounded-xl border border-gray-200">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Payment</p>
                        <p
                          class="text-sm font-bold"
                          :class="{
                            'text-green-600': banner.payment_status === 'paid',
                            'text-red-600': banner.payment_status === 'refunded',
                            'text-amber-600': banner.payment_status === 'unpaid',
                            'text-yellow-600': banner.payment_status === 'pending',
                          }"
                        >
                          {{ banner.payment_status === 'unpaid' ? 'Unpaid' : banner.payment_status }}
                        </p>
                      </div>
                      <div class="p-3 bg-gray-50 rounded-xl border border-gray-200">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Duration</p>
                        <p class="text-sm font-bold text-gray-900">
                          {{ banner.payment_status === 'unpaid' ? (banner.duration_days ? `${banner.duration_days} days (default)` : 'Pick in Pay') : `${banner.duration_days} days` }}
                        </p>
                      </div>
                      <div class="p-3 bg-gradient-to-br from-[#F68B1E]/10 to-[#FF9A3C]/5 rounded-xl border border-[#F68B1E]/20">
                        <p class="text-xs font-semibold text-[#F68B1E] uppercase tracking-wide mb-1">Price</p>
                        <p class="text-base font-black text-[#F68B1E]">₦{{ Number(banner.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</p>
                        <p v-if="banner.payment_status === 'unpaid'" class="text-[10px] text-amber-700 mt-0.5">Pick duration in Pay to update</p>
                      </div>
                    </div>

                    <!-- Dates (only meaningful after payment) – in words -->
                    <div class="flex flex-wrap items-center gap-4 text-xs">
                      <div class="flex items-center gap-2 px-3 py-2 bg-blue-50 rounded-lg border border-blue-200">
                        <span class="font-semibold text-blue-700">Starts:</span>
                        <span class="text-gray-700">{{ banner.payment_status === 'paid' ? formatDateWords(banner.starts_at) : 'After payment' }}</span>
                      </div>
                      <div class="flex items-center gap-2 px-3 py-2 bg-purple-50 rounded-lg border border-purple-200">
                        <span class="font-semibold text-purple-700">Ends:</span>
                        <span class="text-gray-700">{{ banner.payment_status === 'paid' ? formatDateWords(banner.ends_at) : 'After payment' }}</span>
                      </div>
                    </div>

                    <!-- Admin Note -->
                    <div v-if="banner.admin_note" class="p-4 bg-amber-50 rounded-xl border-2 border-amber-200">
                      <div class="flex items-start gap-2">
                        <AlertCircle class="h-4 w-4 text-amber-600 flex-shrink-0 mt-0.5" />
                        <div>
                          <p class="text-xs font-bold text-amber-800 uppercase tracking-wide mb-1">Admin Note</p>
                          <p class="text-sm text-amber-900 leading-relaxed">{{ banner.admin_note }}</p>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Actions -->
                  <div class="flex flex-col gap-2 lg:min-w-[140px]">
                    <Button
                      v-if="banner.payment_status === 'unpaid'"
                      size="sm"
                      @click.stop="openPayModal(banner)"
                      class="bg-gradient-to-r from-[#F68B1E] to-[#FF9A3C] text-white font-bold shadow-md hover:shadow-lg transition-all rounded-lg"
                    >
                      <CreditCard class="h-4 w-4 mr-1.5" />
                      Pay & Submit
                    </Button>
                    <Button
                      variant="outline"
                      size="sm"
                      @click.stop="openPreview(banner)"
                      class="border-2 border-[#F68B1E] text-[#F68B1E] hover:bg-[#F68B1E] hover:text-white font-semibold shadow-sm hover:shadow-md transition-all rounded-lg"
                    >
                      <Eye class="h-4 w-4 mr-1.5" />
                      Preview
                    </Button>
                    <Button
                      variant="destructive"
                      size="sm"
                      @click.stop="deleteBanner(banner.id)"
                      class="flex items-center justify-center font-semibold shadow-sm hover:shadow-md transition-all rounded-lg"
                    >
                      <Trash2 class="h-4 w-4 mr-1.5" />
                      Delete
                    </Button>
                  </div>
                  </div>
                </div>
              </div>
            </div>
              </div>
            </section>
          </div>
        </div>
      </div>

      <!-- Preview Modal -->
      <Dialog :open="!!previewBanner" @update:open="(val) => !val && closePreview()">
        <DialogContent class="max-w-[98vw] max-h-[98vh] p-0 flex flex-col">
          <DialogHeader class="p-6 pb-4 border-b flex-shrink-0">
            <div class="flex items-center justify-between">
              <div>
                <DialogTitle class="text-xl font-bold">
                  {{ previewBanner?.banner_slot?.name }} - Preview
                </DialogTitle>
                <DialogDescription class="mt-1">
                  View your banner design in real dimensions with exact behaviors
                </DialogDescription>
              </div>
              <button
                @click="closePreview"
                class="p-2 hover:bg-gray-100 rounded-lg transition-colors"
              >
                <X class="h-5 w-5 text-gray-500" />
              </button>
            </div>
          </DialogHeader>
          
          <div v-if="previewBanner" class="flex-1 overflow-auto p-6 space-y-6">
            <!-- Preview Mode Toggle -->
            <div class="flex items-center justify-center gap-2 bg-gray-50 p-2 rounded-lg flex-shrink-0">
              <button
                @click="previewMode = 'desktop'"
                :class="[
                  'px-4 py-2 rounded-md text-sm font-semibold transition-all',
                  previewMode === 'desktop'
                    ? 'bg-[#F68B1E] text-white shadow-sm'
                    : 'text-gray-600 hover:text-gray-900 bg-white'
                ]"
              >
                <Monitor class="h-4 w-4 inline mr-2" />
                Desktop
              </button>
              <button
                @click="previewMode = 'mobile'"
                :class="[
                  'px-4 py-2 rounded-md text-sm font-semibold transition-all',
                  previewMode === 'mobile'
                    ? 'bg-[#F68B1E] text-white shadow-sm'
                    : 'text-gray-600 hover:text-gray-900 bg-white'
                ]"
              >
                <Smartphone class="h-4 w-4 inline mr-2" />
                Mobile
              </button>
            </div>

            <!-- Full Size Preview - Scrollable Container -->
            <div class="flex justify-center items-start bg-gray-100 p-6 rounded-lg overflow-auto min-h-0">
              <div
                class="relative bg-white shadow-2xl rounded-lg flex-shrink-0"
                :style="{
                  width: previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.width}px` 
                    : `${getDesignDimensions(previewBanner).mobile.width}px`,
                  height: previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.height}px` 
                    : `${getDesignDimensions(previewBanner).mobile.height}px`,
                  minWidth: previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.width}px` 
                    : `${getDesignDimensions(previewBanner).mobile.width}px`,
                  minHeight: previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.height}px` 
                    : `${getDesignDimensions(previewBanner).mobile.height}px`,
                }"
              >
                <BannerDesignPreview
                  :config="getBannerConfig(previewBanner)"
                  :background-image-url="previewMode === 'desktop' 
                    ? (previewBanner.desktop_image ? `/storage/${previewBanner.desktop_image}` : null)
                    : (previewBanner.mobile_image ? `/storage/${previewBanner.mobile_image}` : null)"
                  :background-color="getBannerBackgroundColor(previewBanner, previewMode)"
                  :mode="previewMode"
                  :width="previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.width}px` 
                    : `${getDesignDimensions(previewBanner).mobile.width}px`"
                  :height="previewMode === 'desktop' 
                    ? `${getDesignDimensions(previewBanner).desktop.height}px` 
                    : `${getDesignDimensions(previewBanner).mobile.height}px`"
                  class="rounded-lg"
                />
              </div>
            </div>

            <!-- Dimensions Info -->
            <div class="text-center text-sm text-gray-600 flex-shrink-0">
              <p class="font-semibold">
                {{ previewMode === 'desktop' ? 'Desktop' : 'Mobile' }} Dimensions: 
                {{ previewMode === 'desktop' 
                  ? `${getDesignDimensions(previewBanner).desktop.width} × ${getDesignDimensions(previewBanner).desktop.height}px`
                  : `${getDesignDimensions(previewBanner).mobile.width} × ${getDesignDimensions(previewBanner).mobile.height}px`
                }}
              </p>
            </div>
          </div>
        </DialogContent>
      </Dialog>

      <!-- Upload image modal (direct upload for slot with exact dimensions) -->
      <Dialog :open="!!uploadSlot" @update:open="(v) => !v && closeUploadModal()">
        <DialogContent class="max-w-lg">
          <DialogHeader>
            <DialogTitle class="flex items-center gap-2">
              <Upload class="h-5 w-5 text-[#F68B1E]" />
              Upload banner image
            </DialogTitle>
            <DialogDescription v-if="uploadSlot">
              Use exact dimensions for this slot. Desktop: {{ getSlotDimensionsLabel(uploadSlot, 'desktop') }}
              <span v-if="uploadSlot.dimensions?.requiresMobile"> · Mobile: {{ getSlotDimensionsLabel(uploadSlot, 'mobile') }}</span>
            </DialogDescription>
          </DialogHeader>
          <form v-if="uploadSlot" @submit.prevent="submitUpload" class="space-y-4 mt-4">
            <p v-if="uploadError" class="text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg">{{ uploadError }}</p>
            <div>
              <Label class="text-sm font-semibold">Desktop image (required) · {{ getSlotDimensionsLabel(uploadSlot, 'desktop') }}</Label>
              <input
                type="file"
                accept="image/jpeg,image/png,image/webp,image/jpg"
                class="mt-2 block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#F68B1E] file:text-white file:font-semibold"
                @change="(e) => uploadForm.desktop_image = e.target.files?.[0]"
              />
            </div>
            <div v-if="uploadSlot.dimensions?.requiresMobile">
              <Label class="text-sm font-semibold">Mobile image (required) · {{ getSlotDimensionsLabel(uploadSlot, 'mobile') }}</Label>
              <input
                type="file"
                accept="image/jpeg,image/png,image/webp,image/jpg"
                class="mt-2 block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#F68B1E] file:text-white file:font-semibold"
                @change="(e) => uploadForm.mobile_image = e.target.files?.[0]"
              />
            </div>
            <div>
              <Label class="text-sm font-semibold">Duration</Label>
              <select
                v-model="uploadForm.pricing_id"
                class="mt-2 w-full h-10 rounded-lg border-2 border-gray-300 px-3 text-sm"
                required
              >
                <option value="">Select duration</option>
                <option v-for="p in uploadSlot.pricings" :key="p.id" :value="p.id">{{ p.duration_days }} days — ₦{{ Number(p.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 }) }}</option>
              </select>
            </div>
            <div>
              <Label class="text-sm font-semibold">Title (optional)</Label>
              <Input v-model="uploadForm.title" placeholder="Banner title" class="mt-2" />
            </div>
            <div class="flex gap-2 pt-2">
              <Button type="button" variant="outline" @click="closeUploadModal" class="flex-1">Cancel</Button>
              <Button type="submit" class="flex-1 bg-[#F68B1E] hover:bg-[#E67A0D] text-white font-semibold" :disabled="uploadSubmitting">
                {{ uploadSubmitting ? 'Adding...' : 'Add to submissions' }}
              </Button>
            </div>
          </form>
        </DialogContent>
      </Dialog>

      <!-- Pay & Submit modal (for unpaid banners): pick duration → price auto-calculates → choose payment method → pay -->
      <Dialog :open="!!payBanner" @update:open="(v) => !v && closePayModal()">
        <DialogContent class="max-w-md">
          <DialogHeader>
            <DialogTitle class="flex items-center gap-2">
              <CreditCard class="h-5 w-5 text-[#F68B1E]" />
              Pay & submit for approval
            </DialogTitle>
            <DialogDescription v-if="payBanner">
              Choose a duration (set by admin). Price will auto-calculate. After payment, your banner will be sent to admin for approval.
            </DialogDescription>
          </DialogHeader>
          <div v-if="payBanner" class="mt-4 space-y-4">
            <!-- Duration (admin-set pricings); price auto-calculates -->
            <div v-if="payBannerPricings.length" class="space-y-2">
              <Label class="text-sm font-semibold">Duration</Label>
              <select
                v-model="selectedPayPricingId"
                class="w-full h-11 rounded-xl border-2 border-gray-300 px-4 text-sm font-medium focus:border-[#F68B1E] focus:ring-2 focus:ring-orange-200"
              >
                <option v-for="p in payBannerPricings" :key="p.id" :value="String(p.id)">
                  {{ p.duration_days }} days — ₦{{ Number(p.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                </option>
              </select>
              <p class="text-xs text-gray-500">Admin-set options for this slot. Price updates when you change duration.</p>
            </div>
            <div class="p-4 rounded-xl bg-gradient-to-r from-[#F68B1E]/10 to-[#FF9A3C]/5 border-2 border-[#F68B1E]/20">
              <p class="text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1">Amount to pay</p>
              <p class="text-2xl font-black text-[#F68B1E]">₦{{ payAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</p>
            </div>
            <div class="space-y-2">
              <Label class="text-sm font-semibold">Payment method</Label>
              <div class="flex gap-2">
                <button
                  type="button"
                  :class="['flex-1 flex items-center justify-center gap-2 py-3 rounded-xl border-2 font-semibold text-sm', payMethod === 'wallet' ? 'border-[#F68B1E] bg-orange-50 text-[#F68B1E]' : 'border-gray-200 text-gray-600 hover:border-gray-300']"
                  @click="payMethod = 'wallet'"
                >
                  <Wallet class="h-4 w-4" /> Wallet
                </button>
                <button
                  type="button"
                  :class="['flex-1 flex items-center justify-center gap-2 py-3 rounded-xl border-2 font-semibold text-sm', payMethod === 'stripe' ? 'border-[#F68B1E] bg-orange-50 text-[#F68B1E]' : 'border-gray-200 text-gray-600 hover:border-gray-300']"
                  @click="payMethod = 'stripe'"
                >
                  <CreditCard class="h-4 w-4" /> Stripe
                </button>
                <button
                  type="button"
                  :class="['flex-1 flex items-center justify-center gap-2 py-3 rounded-xl border-2 font-semibold text-sm', payMethod === 'flutterwave' ? 'border-[#F68B1E] bg-orange-50 text-[#F68B1E]' : 'border-gray-200 text-gray-600 hover:border-gray-300']"
                  @click="payMethod = 'flutterwave'"
                >
                  Flutterwave
                </button>
              </div>
            </div>
            <div class="flex gap-2 pt-2">
              <Button type="button" variant="outline" @click="closePayModal" class="flex-1">Cancel</Button>
              <Button type="button" class="flex-1 bg-[#F68B1E] hover:bg-[#E67A0D] text-white font-semibold" :disabled="paySubmitting || (payBannerPricings.length && !selectedPayPricingId)" @click="submitPay">
                {{ paySubmitting ? 'Processing...' : 'Pay & submit' }}
              </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  </VendorDashboardLayout>
</template>
