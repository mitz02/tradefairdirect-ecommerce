<script setup>
import { ref, computed, onMounted } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { collectFontValuesFromConfig, getGoogleFontsUrlForFontValues } from '@/lib/bannerFonts'
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Textarea from "@/components/ui/textarea.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import BannerDesignPreview from '@/components/vendor/BannerDesignPreview.vue'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'
import { Monitor, Smartphone, Eye, X, LayoutGrid, MapPin } from 'lucide-vue-next'

// Slot display order and placement labels (where the banner will appear)
const SLOT_ORDER = [
  { code: 'HERO_MAIN_SLIDER', name: 'Main Hero Slider (Large Banner)', placement: 'Large banner on the left of the homepage hero section' },
  { code: 'HERO_SIDE_TOP', name: 'Hero Right Side – Top', placement: 'Small banner at the top right of the homepage hero section' },
  { code: 'HERO_SIDE_BOTTOM', name: 'Hero Right Side – Bottom', placement: 'Small banner at the bottom right of the homepage hero section' },
  { code: 'PRODUCTS_HERO_BANNER_1', name: 'Products Hero Banner Slot 1', placement: 'Large banner slider on the products page' },
]

const page = usePage()
const props = defineProps({
  banners: {
    type: Object,
    default: () => ({ data: [] })
  },
  error: {
    type: String,
    default: ''
  }
})

const notes = ref({})
const editingBanner = ref(null)

function getDesignDimensions(banner) {
  const s = banner?.banner_slot
  const dw = { min: s?.desktop_width_min ?? 800, max: s?.desktop_width_max ?? 1200 }
  const dh = { min: s?.desktop_height_min ?? 350, max: s?.desktop_height_max ?? 550 }
  const mw = s?.mobile_width_min != null ? { min: s.mobile_width_min, max: s.mobile_width_max ?? s.mobile_width_min } : dw
  const mh = s?.mobile_height_min != null ? { min: s.mobile_height_min, max: s.mobile_height_max ?? s.mobile_height_min } : dh
  return {
    desktop: {
      width: dw.min === dw.max ? dw.min : dw.max,
      height: dh.min === dh.max ? dh.min : dh.max,
    },
    mobile: {
      width: mw.min === mw.max ? mw.min : mw.max,
      height: mh.min === mh.max ? mh.min : mh.max,
    },
  }
}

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

function getBannerConfig(banner) {
  return banner?.settings?.banner_config || banner?.settings || {
    textElements: [],
    overlay: { enabled: false, color: '#000000', opacity: 0.45 },
    buttons: [],
  }
}

function getBannerBackgroundColor(banner, mode) {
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
  let link = document.getElementById('banner-approvals-fonts')
  if (url) {
    if (!link) {
      link = document.createElement('link')
      link.id = 'banner-approvals-fonts'
      link.rel = 'stylesheet'
      document.head.appendChild(link)
    }
    link.href = url
  } else if (link) link.remove()
})

// Format date in words (e.g. "January 15, 2026")
function formatDateWords(dateString) {
  if (!dateString) return 'N/A'
  const d = new Date(dateString)
  if (Number.isNaN(d.getTime())) return 'N/A'
  return new Intl.DateTimeFormat('en-US', { dateStyle: 'long' }).format(d)
}

// Group banners by slot for beautiful location-based layout
const bannersBySlot = computed(() => {
  const list = props.banners?.data || []
  const byCode = {}
  list.forEach((b) => {
    const code = b.banner_slot?.code || 'OTHER'
    if (!byCode[code]) byCode[code] = []
    byCode[code].push(b)
  })
  return SLOT_ORDER.map(({ code, name, placement }) => ({
    code,
    name,
    placement,
    banners: byCode[code] || [],
  })).filter((s) => s.banners.length > 0)
})

const previewBanner = ref(null)
const previewMode = ref('desktop')

function openPreview(banner) {
  previewBanner.value = banner
  previewMode.value = 'desktop'
}

function closePreview() {
  previewBanner.value = null
}
const editForm = useForm({
  title: '',
  subtitle: '',
  discount: '',
  brand: '',
  button_text: '',
  button_link: '',
  desktop_image: null,
  mobile_image: null,
  admin_note: '',
})

const canApprove = (banner) => {
  const paymentStatus = String(banner.payment_status ?? '').toLowerCase().trim()
  const hasTransactionId = !!(banner.transaction_id && String(banner.transaction_id).trim())
  return paymentStatus === 'paid' || hasTransactionId
}

const approveBanner = (bannerId) => {
  router.post(`/admin/banner-approvals/${bannerId}/approve`, {
    admin_note: notes.value[bannerId] || null
  }, { preserveScroll: true })
}

const rejectBanner = (bannerId) => {
  router.post(`/admin/banner-approvals/${bannerId}/reject`, {
    admin_note: notes.value[bannerId] || ''
  }, { preserveScroll: true })
}

const deleteBanner = (bannerId) => {
  if (confirm('Are you sure you want to delete this banner? If payment was made, it will be refunded to the vendor.')) {
    router.delete(`/admin/banner-approvals/${bannerId}`, { preserveScroll: true })
  }
}

const showEditDialog = (banner) => {
  editingBanner.value = banner
  editForm.title = banner.title || ''
  editForm.subtitle = banner.subtitle || ''
  editForm.discount = banner.discount || ''
  editForm.brand = banner.brand || ''
  editForm.button_text = banner.button_text || ''
  editForm.button_link = banner.button_link || ''
  editForm.admin_note = banner.admin_note || ''
  editForm.desktop_image = null
  editForm.mobile_image = null
}

const closeEditDialog = () => {
  editingBanner.value = null
  editForm.reset()
}

const updateBanner = () => {
  if (!editingBanner.value) return
  
  editForm.post(`/admin/banner-approvals/${editingBanner.value.id}`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      closeEditDialog()
    }
  })
}

const handleDesktopImage = (e) => {
  editForm.desktop_image = e.target.files[0] || null
}

const handleMobileImage = (e) => {
  editForm.mobile_image = e.target.files[0] || null
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Banner Approvals</h1>
        <p class="text-gray-600 dark:text-gray-400">Review vendor banner submissions and approve or reject them.</p>
        <p class="text-sm text-amber-700 dark:text-amber-400 mt-1 font-medium">Only paid banners are shown here. After you approve, the banner’s duration starts immediately; when it ends it auto-deactivates and disappears from this list and the frontend until the vendor pays again to reactivate.</p>
      </div>

      <div v-if="page.props.flash?.success" class="rounded-lg border border-green-200 bg-green-50 dark:bg-green-900/20 dark:border-green-800 p-3 text-sm text-green-800 dark:text-green-200">
        {{ page.props.flash.success }}
      </div>
      <div v-if="page.props.flash?.error || page.props.errors?.error" class="rounded-lg border border-red-200 bg-red-50 dark:bg-red-900/20 dark:border-red-800 p-3 text-sm text-red-700 dark:text-red-200">
        {{ page.props.flash?.error || page.props.errors?.error }}
      </div>
      <div v-if="error" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        {{ error }}
      </div>
      <div v-else-if="banners.data.length === 0" class="rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 dark:bg-gray-800/50 p-12 text-center">
        <LayoutGrid class="h-12 w-12 text-gray-400 mx-auto mb-4" />
        <p class="text-gray-600 dark:text-gray-400 font-medium">No banner submissions yet.</p>
        <p class="text-sm text-gray-500 mt-1">Paid submissions will appear here, grouped by placement location.</p>
      </div>

      <!-- Banners grouped by placement location -->
      <div v-else class="space-y-10">
        <section
          v-for="slot in bannersBySlot"
          :key="slot.code"
          class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 overflow-hidden shadow-sm"
        >
          <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-850 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
              <div class="p-2 rounded-lg bg-[#F68B1E]/10">
                <MapPin class="h-5 w-5 text-[#F68B1E]" />
              </div>
              <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ slot.name }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ slot.placement }}</p>
              </div>
              <span class="ml-auto px-3 py-1 rounded-full text-xs font-semibold bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                {{ slot.banners.length }} submission{{ slot.banners.length !== 1 ? 's' : '' }}
              </span>
            </div>
          </div>
          <div class="p-6 space-y-6">
            <Card v-for="banner in slot.banners" :key="banner.id" class="border border-gray-200 dark:border-gray-700">
              <CardHeader>
                <CardTitle class="flex flex-col gap-1">
                  <span class="text-gray-500 text-sm font-medium">{{ slot.name }}</span>
                  <span class="text-sm text-gray-500">
                    Vendor: {{ banner.vendor?.store_name || 'N/A' }}
                    <span class="mx-2">•</span>
                    Status: {{ banner.status }}
                    <span class="mx-2">•</span>
                    Payment: {{ banner.payment_status }}
                  </span>
                </CardTitle>
              </CardHeader>
              <CardContent class="space-y-4">
            <div class="flex flex-col md:flex-row gap-6">
              <div class="flex-shrink-0 flex flex-wrap gap-5 items-start">
                <div class="flex flex-col">
                  <div class="flex items-center gap-2 mb-2">
                    <Monitor class="h-3.5 w-3.5 text-gray-500" />
                    <span class="text-xs font-bold text-gray-600 uppercase tracking-wide">Desktop</span>
                  </div>
                  <div
                    class="banner-preview-scaler rounded-xl border-2 border-gray-300 shadow-lg overflow-hidden flex items-start justify-start bg-white"
                    :style="getPreviewWrapperStyle(banner, 'desktop')"
                  >
                    <div class="origin-top-left flex-shrink-0" :style="getPreviewInnerStyle(banner, 'desktop')">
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
                <div class="flex flex-col">
                  <div class="flex items-center gap-2 mb-2">
                    <Smartphone class="h-3.5 w-3.5 text-gray-500" />
                    <span class="text-xs font-bold text-gray-600 uppercase tracking-wide">Mobile</span>
                  </div>
                  <div
                    class="banner-preview-scaler rounded-xl border-2 border-gray-300 shadow-lg overflow-hidden flex items-start justify-start bg-white"
                    :style="getPreviewWrapperStyle(banner, 'mobile')"
                  >
                    <div class="origin-top-left flex-shrink-0" :style="getPreviewInnerStyle(banner, 'mobile')">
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

              <div class="flex-1 space-y-4 min-w-0">
                <!-- Amount paid – prominent -->
                <div class="p-4 rounded-xl border-2 border-emerald-200 bg-gradient-to-br from-emerald-50 to-green-50">
                  <p class="text-xs font-bold text-emerald-700 uppercase tracking-wide mb-1">Amount paid</p>
                  <p class="text-2xl font-black text-emerald-800">₦{{ Number(banner.price || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-gray-600">
                  <div><strong>Title:</strong> {{ banner.title || 'N/A' }}</div>
                  <div><strong>Discount:</strong> {{ banner.discount || 'N/A' }}</div>
                  <div><strong>Duration:</strong> {{ banner.duration_days }} days</div>
                  <div><strong>Starts:</strong> {{ formatDateWords(banner.starts_at) }}</div>
                  <div><strong>Ends:</strong> {{ formatDateWords(banner.ends_at) }}</div>
                </div>

                <div>
                  <label class="text-sm font-semibold">Admin Note</label>
                  <Textarea v-model="notes[banner.id]" rows="2" class="mt-1" placeholder="Add a note or rejection reason" />
                </div>

                <div class="flex gap-2 flex-wrap">
                  <Button variant="outline" size="sm" @click="openPreview(banner)" class="border-2 border-gray-400 text-gray-700 hover:bg-gray-100">
                    <Eye class="h-4 w-4 mr-1.5" />
                    Preview
                  </Button>
                  <Button 
                    @click="approveBanner(banner.id)"
                    :disabled="!canApprove(banner)"
                  >
                    Approve
                  </Button>
                  <Button variant="destructive" @click="rejectBanner(banner.id)">Reject</Button>
                  <Button 
                    v-if="banner.status === 'rejected'"
                    variant="outline"
                    @click="showEditDialog(banner)"
                  >
                    Edit
                  </Button>
                  <Button variant="destructive" @click="deleteBanner(banner.id)">
                    Delete
                  </Button>
                </div>
                <p v-if="!canApprove(banner)" class="text-xs text-red-600">
                  ⚠️ Cannot approve: Payment not confirmed
                </p>
                <div v-if="banner.admin_note" class="text-sm text-gray-600 mt-2 p-2 bg-gray-50 rounded">
                  <strong>Admin Note:</strong> {{ banner.admin_note }}
                </div>
              </div>
            </div>
              </CardContent>
            </Card>
          </div>
        </section>
      </div>

      <!-- Edit Dialog -->
      <div v-if="editingBanner" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <Card class="max-w-2xl w-full max-h-[90vh] overflow-y-auto">
          <CardHeader>
            <CardTitle>Edit Banner</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Title</Label>
                <Input v-model="editForm.title" type="text" />
              </div>
              <div>
                <Label>Subtitle</Label>
                <Input v-model="editForm.subtitle" type="text" />
              </div>
              <div>
                <Label>Discount</Label>
                <Input v-model="editForm.discount" type="text" />
              </div>
              <div>
                <Label>Brand</Label>
                <Input v-model="editForm.brand" type="text" />
              </div>
              <div>
                <Label>Button Text</Label>
                <Input v-model="editForm.button_text" type="text" />
              </div>
              <div>
                <Label>Button Link</Label>
                <Input v-model="editForm.button_link" type="url" />
              </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <Label>Desktop Image (optional)</Label>
                <Input type="file" accept="image/*" @change="handleDesktopImage" />
                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
              </div>
              <div>
                <Label>Mobile Image (optional)</Label>
                <Input type="file" accept="image/*" @change="handleMobileImage" />
                <p class="text-xs text-gray-500 mt-1">Leave empty to keep current image</p>
              </div>
            </div>
            <div>
              <Label>Admin Note</Label>
              <Textarea v-model="editForm.admin_note" rows="3" />
            </div>
            <div class="flex gap-2">
              <Button @click="updateBanner" :disabled="editForm.processing">
                {{ editForm.processing ? 'Updating...' : 'Update Banner' }}
              </Button>
              <Button variant="outline" @click="closeEditDialog">Cancel</Button>
            </div>
            <div v-if="editForm.errors" class="text-sm text-red-600">
              <div v-for="(error, field) in editForm.errors" :key="field">
                {{ Array.isArray(error) ? error.join(', ') : error }}
              </div>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Preview Modal (full dimensions, as in banner customizer) -->
      <Dialog :open="!!previewBanner" @update:open="(val) => !val && closePreview()">
        <DialogContent class="max-w-[98vw] max-h-[98vh] p-0 flex flex-col">
          <DialogHeader class="p-6 pb-4 border-b flex-shrink-0">
            <div class="flex items-center justify-between">
              <div>
                <DialogTitle class="text-xl font-bold">
                  {{ previewBanner?.banner_slot?.name }} – Preview
                </DialogTitle>
                <DialogDescription class="mt-1">
                  View banner in full dimensions with animations, texts, and design as in the customizer.
                </DialogDescription>
              </div>
              <button type="button" @click="closePreview" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <X class="h-5 w-5 text-gray-500" />
              </button>
            </div>
          </DialogHeader>
          <div v-if="previewBanner" class="flex-1 overflow-auto p-6 space-y-6">
            <div class="flex items-center justify-center gap-2 bg-gray-50 p-2 rounded-lg flex-shrink-0">
              <button
                type="button"
                @click="previewMode = 'desktop'"
                :class="[
                  'px-4 py-2 rounded-md text-sm font-semibold transition-all',
                  previewMode === 'desktop' ? 'bg-gray-800 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 bg-white'
                ]"
              >
                <Monitor class="h-4 w-4 inline mr-2" />
                Desktop
              </button>
              <button
                type="button"
                @click="previewMode = 'mobile'"
                :class="[
                  'px-4 py-2 rounded-md text-sm font-semibold transition-all',
                  previewMode === 'mobile' ? 'bg-gray-800 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900 bg-white'
                ]"
              >
                <Smartphone class="h-4 w-4 inline mr-2" />
                Mobile
              </button>
            </div>
            <div class="flex justify-center items-start bg-gray-100 p-6 rounded-lg overflow-auto min-h-0">
              <div
                class="relative bg-white shadow-2xl rounded-lg flex-shrink-0"
                :style="{
                  width: previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.width}px` : `${getDesignDimensions(previewBanner).mobile.width}px`,
                  height: previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.height}px` : `${getDesignDimensions(previewBanner).mobile.height}px`,
                  minWidth: previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.width}px` : `${getDesignDimensions(previewBanner).mobile.width}px`,
                  minHeight: previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.height}px` : `${getDesignDimensions(previewBanner).mobile.height}px`,
                }"
              >
                <BannerDesignPreview
                  :config="getBannerConfig(previewBanner)"
                  :background-image-url="previewMode === 'desktop' ? (previewBanner.desktop_image ? `/storage/${previewBanner.desktop_image}` : null) : (previewBanner.mobile_image ? `/storage/${previewBanner.mobile_image}` : null)"
                  :background-color="getBannerBackgroundColor(previewBanner, previewMode)"
                  :mode="previewMode"
                  :width="previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.width}px` : `${getDesignDimensions(previewBanner).mobile.width}px`"
                  :height="previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.height}px` : `${getDesignDimensions(previewBanner).mobile.height}px`"
                  class="rounded-lg"
                />
              </div>
            </div>
            <div class="text-center text-sm text-gray-600 flex-shrink-0">
              <p class="font-semibold">
                {{ previewMode === 'desktop' ? 'Desktop' : 'Mobile' }}:
                {{ previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.width} × ${getDesignDimensions(previewBanner).desktop.height}px` : `${getDesignDimensions(previewBanner).mobile.width} × ${getDesignDimensions(previewBanner).mobile.height}px` }}
              </p>
            </div>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  </AdminDashboardLayout>
</template>

