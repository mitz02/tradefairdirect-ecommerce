<script setup>
import { ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import Button from '@/components/ui/button.vue'
import BannerDesignPreview from '@/components/vendor/BannerDesignPreview.vue'
import Dialog from '@/components/ui/dialog.vue'
import DialogContent from '@/components/ui/dialog-content.vue'
import DialogHeader from '@/components/ui/dialog-header.vue'
import DialogTitle from '@/components/ui/dialog-title.vue'
import DialogDescription from '@/components/ui/dialog-description.vue'
import { Monitor, Smartphone, Eye, X, Palette, Plus, Power, PowerOff, Trash2, Pencil } from 'lucide-vue-next'

const props = defineProps({
  banners: { type: Array, default: () => [] },
  slots: { type: Array, default: () => [] },
})

const page = usePage()

function placementLabel(banner) {
  const code = banner.banner_slot?.code ?? ''
  if (['HERO_MAIN_SLIDER', 'HERO_SIDE_TOP', 'HERO_SIDE_BOTTOM'].includes(code)) return 'Homepage'
  if (['PRODUCTS_HERO_BANNER', 'PRODUCTS_HERO_BANNER_1'].includes(code)) return 'Products page'
  return 'Site'
}

function isActive(banner) {
  if (banner.status !== 'approved') return false
  const now = new Date()
  const start = banner.starts_at ? new Date(banner.starts_at) : null
  const end = banner.ends_at ? new Date(banner.ends_at) : null
  if (start && now < start) return false
  if (end && now > end) return false
  return true
}

function getDesignDimensions(banner) {
  const code = banner?.banner_slot?.code
  const slotFromList = props.slots.find((s) => s.code === code)
  if (slotFromList?.dimensions) {
    const d = slotFromList.dimensions
    const desktop = d.desktop || { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 }
    const mobile = d.mobile || { minWidth: 380, maxWidth: 380, minHeight: 550, maxHeight: 550 }
    return {
      desktop: {
        width: desktop.minWidth === desktop.maxWidth ? desktop.minWidth : desktop.maxWidth,
        height: desktop.minHeight === desktop.maxHeight ? desktop.minHeight : desktop.maxHeight,
      },
      mobile: {
        width: mobile.minWidth === mobile.maxWidth ? mobile.minWidth : mobile.maxWidth,
        height: mobile.minHeight === mobile.maxHeight ? mobile.minHeight : mobile.maxHeight,
      },
    }
  }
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

// Background image URL: prefer customizer config (background_image) then banner desktop/mobile image
function getBackgroundImageUrl(banner, mode) {
  const config = getBannerConfig(banner)
  if (mode === 'mobile' && config.background_image_mobile) {
    const path = config.background_image_mobile
    return path.startsWith('http') || path.startsWith('/') ? path : `/storage/${path}`
  }
  if (config.background_image) {
    const path = config.background_image
    return path.startsWith('http') || path.startsWith('/') ? path : `/storage/${path}`
  }
  if (mode === 'mobile' && banner.mobile_image) return `/storage/${banner.mobile_image}`
  if (banner.desktop_image) return `/storage/${banner.desktop_image}`
  return null
}

// Background color from customizer config (for solid-color backgrounds)
function getBannerBackgroundColor(banner, mode) {
  const config = getBannerConfig(banner)
  if (mode === 'mobile' && config.background_color_mobile) return config.background_color_mobile
  if (config.background_color) return config.background_color
  return null
}

const previewBanner = ref(null)
const previewMode = ref('desktop')

function openPreview(banner) {
  previewBanner.value = banner
  previewMode.value = 'desktop'
}

function closePreview() {
  previewBanner.value = null
}

function goToCreate(slot) {
  router.visit(`/admin/admin-banners/create?slot_code=${slot.code}`)
}

function openBannerCustomizer(slot) {
  const d = slot.dimensions
  const desktop = d?.desktop || { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 }
  const mobile = d?.mobile || { minWidth: 360, maxWidth: 540, minHeight: 240, maxHeight: 360 }
  const params = new URLSearchParams({
    slot_code: slot.code,
    desktop_min_w: desktop.minWidth,
    desktop_max_w: desktop.maxWidth,
    desktop_min_h: desktop.minHeight,
    desktop_max_h: desktop.maxHeight,
    mobile_min_w: mobile.minWidth,
    mobile_max_w: mobile.maxWidth,
    mobile_min_h: mobile.minHeight,
    mobile_max_h: mobile.maxHeight,
  })
  router.visit(`/admin/banner-customizer?${params.toString()}`)
}

function activate(bannerId) {
  router.post(`/admin/admin-banners/${bannerId}/activate`, {}, { preserveScroll: true })
}

function deactivate(bannerId) {
  router.post(`/admin/admin-banners/${bannerId}/deactivate`, {}, { preserveScroll: true })
}

function deleteBanner(bannerId) {
  if (!confirm('Delete this admin banner? It will stop showing on the site.')) return
  router.delete(`/admin/admin-banners/${bannerId}`, { preserveScroll: true })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6 space-y-6">
      <div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Admin Banners</h1>
        <p class="text-gray-600 dark:text-gray-400">
          Create banners either by uploading images with the exact dimensions or by using the banner customizer (text, overlay, buttons). Set dimensions in Banner Slots & Pricing. Activate banners to show on the homepage or products page.
        </p>
      </div>

      <div v-if="page.props.flash?.success" class="rounded-lg border border-green-200 bg-green-50 dark:bg-green-900/20 p-4 text-green-800 dark:text-green-200">
        {{ page.props.flash.success }}
      </div>
      <div v-if="page.props.flash?.error || page.props.errors?.error" class="rounded-lg border border-red-200 bg-red-50 dark:bg-red-900/20 p-4 text-red-800 dark:text-red-200">
        {{ page.props.flash.error || page.props.errors.error }}
      </div>

      <!-- Create: slot picker -->
      <Card>
        <CardHeader>
          <CardTitle class="flex items-center gap-2">
            <Palette class="h-5 w-5" />
            Create banner
          </CardTitle>
          <p class="text-sm text-gray-500 mt-1">
            Choose a slot, then create via upload (exact-size images) or customizer (design with text, overlay, buttons). Edit dimensions in Banner Slots & Pricing.
          </p>
        </CardHeader>
        <CardContent>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div
              v-for="slot in slots"
              :key="slot.id"
              class="rounded-xl border-2 border-gray-200 bg-gray-50 dark:bg-gray-800/50 p-4 hover:border-gray-300 hover:shadow-md transition-all group"
            >
              <div class="flex items-start gap-3">
                <div class="p-2 bg-gray-200 dark:bg-gray-700 rounded-lg group-hover:bg-gray-300 dark:group-hover:bg-gray-600 transition-colors">
                  <Plus class="h-5 w-5 text-gray-600 dark:text-gray-300" />
                </div>
                <div class="flex-1 min-w-0">
                  <h3 class="font-semibold text-gray-900 dark:text-white truncate">{{ slot.name }}</h3>
                  <p class="text-xs text-gray-500 mt-0.5">{{ placementLabel({ banner_slot: { code: slot.code } }) }}</p>
                  <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                    Desktop {{ slot.dimensions?.desktop?.minWidth }}–{{ slot.dimensions?.desktop?.maxWidth }} × {{ slot.dimensions?.desktop?.minHeight }}–{{ slot.dimensions?.desktop?.maxHeight }}px
                  </p>
                  <p v-if="slot.dimensions?.mobile" class="text-xs text-gray-600 dark:text-gray-400 mt-0.5">
                    Mobile {{ slot.dimensions.mobile.minWidth }}×{{ slot.dimensions.mobile.minHeight }}px
                  </p>
                </div>
              </div>
              <div class="mt-4 flex flex-col sm:flex-row gap-2">
                <Button class="flex-1" size="sm" @click="goToCreate(slot)">
                  Upload images
                </Button>
                <Button class="flex-1" variant="outline" size="sm" @click="openBannerCustomizer(slot)">
                  <Palette class="h-4 w-4 mr-1.5 inline" />
                  Customizer
                </Button>
              </div>
            </div>
          </div>
          <p v-if="slots.length === 0" class="text-sm text-gray-500">No slots available. Add homepage/products hero slots in Banner Slots & Pricing.</p>
        </CardContent>
      </Card>

      <!-- List -->
      <div>
        <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-4">Your admin banners</h2>
        <div v-if="banners.length === 0" class="rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 p-12 text-center text-gray-500">
          No admin banners yet. Create one above, then activate it to show on the homepage or products page.
        </div>
        <div v-else class="space-y-4">
          <Card v-for="banner in banners" :key="banner.id" class="overflow-hidden">
            <CardHeader class="pb-2">
              <CardTitle class="flex flex-wrap items-center gap-2">
                <span>{{ banner.banner_slot?.name || 'Banner' }}</span>
                <span class="text-xs font-medium px-2 py-0.5 rounded-full" :class="isActive(banner) ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400'">
                  {{ isActive(banner) ? 'Active' : 'Inactive' }}
                </span>
                <span class="text-xs text-gray-500">{{ placementLabel(banner) }}</span>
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
                      class="rounded-xl border-2 border-gray-300 overflow-hidden flex items-start justify-start bg-white"
                      :style="getPreviewWrapperStyle(banner, 'desktop')"
                    >
                      <div class="origin-top-left flex-shrink-0" :style="getPreviewInnerStyle(banner, 'desktop')">
                        <BannerDesignPreview
                          :config="getBannerConfig(banner)"
                          :background-image-url="getBackgroundImageUrl(banner, 'desktop')"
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
                      class="rounded-xl border-2 border-gray-300 overflow-hidden flex items-start justify-start bg-white"
                      :style="getPreviewWrapperStyle(banner, 'mobile')"
                    >
                      <div class="origin-top-left flex-shrink-0" :style="getPreviewInnerStyle(banner, 'mobile')">
                        <BannerDesignPreview
                          :config="getBannerConfig(banner)"
                          :background-image-url="getBackgroundImageUrl(banner, 'mobile')"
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
                <div class="flex-1 space-y-3 min-w-0">
                  <p v-if="banner.title" class="text-sm text-gray-600 dark:text-gray-400">{{ banner.title }}</p>
                  <div class="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" @click="router.visit(`/admin/admin-banners/${banner.id}/edit`)">
                      <Pencil class="h-4 w-4 mr-1.5" />
                      Edit
                    </Button>
                    <Button variant="outline" size="sm" @click="openPreview(banner)">
                      <Eye class="h-4 w-4 mr-1.5" />
                      Preview
                    </Button>
                    <Button
                      v-if="!isActive(banner)"
                      size="sm"
                      @click="activate(banner.id)"
                    >
                      <Power class="h-4 w-4 mr-1.5" />
                      Activate
                    </Button>
                    <Button
                      v-else
                      variant="outline"
                      size="sm"
                      @click="deactivate(banner.id)"
                    >
                      <PowerOff class="h-4 w-4 mr-1.5" />
                      Deactivate
                    </Button>
                    <Button variant="destructive" size="sm" @click="deleteBanner(banner.id)">
                      <Trash2 class="h-4 w-4 mr-1.5" />
                      Delete
                    </Button>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Preview modal -->
      <Dialog :open="!!previewBanner" @update:open="(v) => !v && closePreview()">
        <DialogContent class="max-w-[98vw] max-h-[98vh] p-0 flex flex-col">
          <DialogHeader class="p-6 pb-4 border-b flex-shrink-0">
            <div class="flex items-center justify-between">
              <div>
                <DialogTitle class="text-xl font-bold">
                  {{ previewBanner?.banner_slot?.name }} – Preview
                </DialogTitle>
                <DialogDescription class="mt-1">
                  Full dimensions, animations, and design as on site.
                </DialogDescription>
              </div>
              <button type="button" @click="closePreview" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <X class="h-5 w-5 text-gray-500" />
              </button>
            </div>
          </DialogHeader>
          <div v-if="previewBanner" class="flex-1 overflow-auto p-6 space-y-6">
            <div class="flex items-center justify-center gap-2 bg-gray-50 p-2 rounded-lg">
              <button
                type="button"
                @click="previewMode = 'desktop'"
                :class="['px-4 py-2 rounded-md text-sm font-semibold transition-all', previewMode === 'desktop' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:text-gray-900 bg-white']"
              >
                <Monitor class="h-4 w-4 inline mr-2" />
                Desktop
              </button>
              <button
                type="button"
                @click="previewMode = 'mobile'"
                :class="['px-4 py-2 rounded-md text-sm font-semibold transition-all', previewMode === 'mobile' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:text-gray-900 bg-white']"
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
                  :background-image-url="getBackgroundImageUrl(previewBanner, previewMode)"
                  :background-color="getBannerBackgroundColor(previewBanner, previewMode)"
                  :mode="previewMode"
                  :width="previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.width}px` : `${getDesignDimensions(previewBanner).mobile.width}px`"
                  :height="previewMode === 'desktop' ? `${getDesignDimensions(previewBanner).desktop.height}px` : `${getDesignDimensions(previewBanner).mobile.height}px`"
                  class="rounded-lg"
                />
              </div>
            </div>
            <div class="text-center text-sm text-gray-600">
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
