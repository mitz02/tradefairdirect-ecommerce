<script setup>
import { computed } from 'vue'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { ArrowLeft, Ruler, Palette } from 'lucide-vue-next'

const props = defineProps({
  section: { type: Object, required: true },
  products: { type: Array, default: () => [] },
  sectionBanners: { type: Array, default: () => [] },
  advertBannerSlots: { type: Array, default: () => [] },
  availableBannersBySlot: { type: Object, default: () => ({}) },
})

const page = usePage()
const flashSuccess = () => page.props.flash?.success || ''

const sectionType = computed(() => props.section.section_type ?? 'products')
const advertLayout = computed(() => props.section.advert_layout ?? 'one_column')

const slotOneColumn = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_ONE_COLUMN'))
const slotTwoLeft = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT'))
const slotTwoRight = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT'))

const bannersOneColumn = computed(() => slotOneColumn.value ? (props.availableBannersBySlot[slotOneColumn.value.id] || props.availableBannersBySlot['HOMEPAGE_ADVERT_ONE_COLUMN'] || []) : [])
const bannersLeft = computed(() => slotTwoLeft.value ? (props.availableBannersBySlot[slotTwoLeft.value.id] || props.availableBannersBySlot['HOMEPAGE_ADVERT_TWO_COLUMN_LEFT'] || []) : [])
const bannersRight = computed(() => slotTwoRight.value ? (props.availableBannersBySlot[slotTwoRight.value.id] || props.availableBannersBySlot['HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT'] || []) : [])

const currentBannerId = computed(() => (props.sectionBanners || []).find(b => b.position === 'single')?.id ?? null)
const currentBannerLeftId = computed(() => (props.sectionBanners || []).find(b => b.position === 'left')?.id ?? null)
const currentBannerRightId = computed(() => (props.sectionBanners || []).find(b => b.position === 'right')?.id ?? null)

function formatDimensionRange(min, max) {
  if (min != null && max != null && min === max) return `${min} px`
  if (min != null && max != null) return `${min}–${max} px`
  if (min != null) return `${min}+ px`
  if (max != null) return `≤ ${max} px`
  return '—'
}

function slotDimensionsText(slot) {
  if (!slot) return ''
  const dw = formatDimensionRange(slot.desktop_width_min, slot.desktop_width_max)
  const dh = formatDimensionRange(slot.desktop_height_min, slot.desktop_height_max)
  const mw = formatDimensionRange(slot.mobile_width_min, slot.mobile_width_max)
  const mh = formatDimensionRange(slot.mobile_height_min, slot.mobile_height_max)
  const hasMobile = (slot.mobile_width_min != null || slot.mobile_width_max != null) && (slot.mobile_height_min != null || slot.mobile_height_max != null)
  let t = `Desktop: ${dw} × ${dh}`
  if (hasMobile) t += ` · Mobile: ${mw} × ${mh}`
  return t
}

const requiredDimensionsOneColumn = computed(() => slotOneColumn.value ? slotDimensionsText(slotOneColumn.value) : '')
const requiredDimensionsTwoColumn = computed(() => ({
  left: slotTwoLeft.value ? slotDimensionsText(slotTwoLeft.value) : '',
  right: slotTwoRight.value ? slotDimensionsText(slotTwoRight.value) : '',
}))

const form = useForm({
  name: props.section.name,
  slug: props.section.slug || '',
  description: props.section.description || '',
  image: null,
  is_active: props.section.is_active ?? false,
  sort_order: props.section.sort_order ?? 0,
  layout: props.section.layout ?? 'trending',
  section_type: sectionType.value,
  advert_layout: advertLayout.value,
  icon: props.section.icon ?? 'bi bi-collection',
  banner_id: currentBannerId.value,
  banner_left_id: currentBannerLeftId.value,
  banner_right_id: currentBannerRightId.value,
})

const submit = () => {
  form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/homepage-sections/${props.section.id}`, {
    forceFormData: !!form.image,
    preserveScroll: true,
  })
}

function openBannerCustomizer(slotCode) {
  const params = new URLSearchParams({ slot_code: slotCode })
  router.visit(`/admin/banner-customizer?${params.toString()}`)
}
</script>

<template>
  <AdminDashboardLayout>
    <Head :title="`Edit: ${section.name}`" />
    <div class="min-h-screen bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
      <div class="p-4 sm:p-6 lg:p-8 max-w-3xl mx-auto">
        <Button
          variant="ghost"
          class="mb-4 sm:mb-6 -ml-1 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
          @click="router.visit('/admin/homepage-sections')"
        >
          <ArrowLeft class="h-4 w-4 mr-2 shrink-0" />
          Back to sections
        </Button>

        <div v-if="flashSuccess()" class="mb-6 rounded-xl border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 px-4 py-3 text-green-800 dark:text-green-200 text-sm">
          {{ flashSuccess() }}
        </div>

        <Card class="shadow-lg border-0 overflow-hidden rounded-2xl">
          <CardHeader class="bg-white dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700 px-4 sm:px-6 py-4 sm:py-5">
            <CardTitle class="text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">
              Edit section
            </CardTitle>
            <CardDescription class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              {{ sectionType === 'products' ? 'To add products, use "Add products" on the homepage sections list.' : 'Assign banner(s) below. Upload banners with the required dimensions in Admin → Banners.' }}
            </CardDescription>
          </CardHeader>
          <CardContent class="p-4 sm:p-6">
            <form @submit.prevent="submit" class="space-y-6">
              <!-- Product layout -->
              <div v-if="sectionType === 'products'" class="space-y-2">
                <Label for="layout" class="text-sm font-medium">Product layout</Label>
                <select
                  id="layout"
                  v-model="form.layout"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                >
                  <option value="trending">Trending style (grid of cards)</option>
                  <option value="featured">Featured style (slider/carousel)</option>
                </select>
              </div>

              <!-- Advert: required dimensions + assign banners -->
              <template v-if="sectionType === 'advert_banner'">
                <div class="rounded-xl border-2 border-orange-200 dark:border-orange-800 bg-orange-50/80 dark:bg-orange-900/20 p-4 sm:p-5">
                  <div class="flex items-start gap-3">
                    <div class="shrink-0 p-2 rounded-lg bg-orange-100 dark:bg-orange-900/40">
                      <Ruler class="h-5 w-5 text-orange-600 dark:text-orange-400" />
                    </div>
                    <div class="min-w-0 flex-1">
                      <h3 class="text-sm font-semibold text-orange-900 dark:text-orange-100 mb-2">Required banner dimensions</h3>
                      <p class="text-xs text-orange-800 dark:text-orange-200 mb-3">
                        Banners must match these dimensions (set in Settings → Banner upload dimensions). Upload in Admin → Banners, then assign below.
                      </p>
                      <div v-if="advertLayout === 'one_column' && requiredDimensionsOneColumn" class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Single banner (full width)</p>
                        <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsOneColumn }}</p>
                      </div>
                      <div v-else-if="advertLayout === 'two_column'" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                          <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Left banner</p>
                          <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsTwoColumn.left || '—' }}</p>
                        </div>
                        <div class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                          <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Right banner</p>
                          <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsTwoColumn.right || '—' }}</p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <div v-if="advertLayout === 'one_column'" class="space-y-2">
                  <Label for="banner_id" class="text-sm font-medium">Banner (full width)</Label>
                  <div class="flex gap-2">
                    <select
                      id="banner_id"
                      v-model="form.banner_id"
                      class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                    >
                      <option :value="null">— Select banner —</option>
                      <option v-for="b in bannersOneColumn" :key="b.id" :value="b.id">{{ b.title }}</option>
                    </select>
                    <Button type="button" variant="outline" size="sm" class="shrink-0" @click="openBannerCustomizer('HOMEPAGE_ADVERT_ONE_COLUMN')">
                      <Palette class="h-4 w-4 mr-1.5" />
                      Customizer
                    </Button>
                  </div>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Upload in Admin Banners or use the customizer to add text, overlay, buttons. Then assign above.</p>
                </div>
                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="space-y-2">
                    <Label for="banner_left_id" class="text-sm font-medium">Left banner</Label>
                    <div class="flex gap-2">
                      <select
                        id="banner_left_id"
                        v-model="form.banner_left_id"
                        class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                      >
                        <option :value="null">— Select —</option>
                        <option v-for="b in bannersLeft" :key="b.id" :value="b.id">{{ b.title }}</option>
                      </select>
                      <Button type="button" variant="outline" size="sm" class="shrink-0" @click="openBannerCustomizer('HOMEPAGE_ADVERT_TWO_COLUMN_LEFT')">
                        <Palette class="h-4 w-4" title="Create left banner in customizer" />
                      </Button>
                    </div>
                  </div>
                  <div class="space-y-2">
                    <Label for="banner_right_id" class="text-sm font-medium">Right banner</Label>
                    <div class="flex gap-2">
                      <select
                        id="banner_right_id"
                        v-model="form.banner_right_id"
                        class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                      >
                        <option :value="null">— Select —</option>
                        <option v-for="b in bannersRight" :key="b.id" :value="b.id">{{ b.title }}</option>
                      </select>
                      <Button type="button" variant="outline" size="sm" class="shrink-0" @click="openBannerCustomizer('HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT')">
                        <Palette class="h-4 w-4" title="Create right banner in customizer" />
                      </Button>
                    </div>
                  </div>
                  <p class="sm:col-span-2 text-xs text-gray-500 dark:text-gray-400">Create banners in Admin Banners or use the customizer (palette icon). Assign left and right banners above.</p>
                </div>
              </template>

              <!-- Icon -->
              <div class="space-y-2">
                <Label for="icon" class="text-sm font-medium">Icon (for category ribbon)</Label>
                <Input id="icon" v-model="form.icon" type="text" placeholder="e.g. bi bi-star" class="rounded-lg" />
                <p class="text-xs text-gray-500 dark:text-gray-400">Bootstrap Icons class.</p>
              </div>

              <!-- Name, slug, description, image -->
              <div class="space-y-4 pt-2 border-t border-gray-200 dark:border-gray-700">
                <div class="space-y-2">
                  <Label for="name" class="text-sm font-medium">Name *</Label>
                  <Input id="name" v-model="form.name" type="text" class="rounded-lg" required />
                  <p v-if="form.errors.name" class="text-sm text-red-600 dark:text-red-400">{{ form.errors.name }}</p>
                </div>
                <div class="space-y-2">
                  <Label for="slug" class="text-sm font-medium">Slug</Label>
                  <Input id="slug" v-model="form.slug" type="text" class="rounded-lg" />
                </div>
                <div class="space-y-2">
                  <Label for="description" class="text-sm font-medium">Description</Label>
                  <textarea
                    id="description"
                    v-model="form.description"
                    rows="2"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                  />
                </div>
                <div class="space-y-2">
                  <Label class="text-sm font-medium">Image</Label>
                  <input
                    type="file"
                    accept="image/*"
                    class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2.5 file:text-orange-700 dark:file:bg-orange-900/30 dark:file:text-orange-300"
                    @change="(e) => { form.image = e.target.files?.[0] || null }"
                  />
                  <img v-if="section.image && !form.image" :src="section.image" :alt="section.name" class="mt-2 h-24 rounded-lg object-cover" />
                </div>
                <div class="flex flex-wrap items-center gap-4">
                  <div class="flex items-center gap-2">
                    <input
                      id="is_active"
                      v-model="form.is_active"
                      type="checkbox"
                      class="rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                    />
                    <Label for="is_active" class="text-sm">Active on homepage</Label>
                  </div>
                  <div class="flex items-center gap-2">
                    <Label for="sort_order" class="text-sm">Order</Label>
                    <Input id="sort_order" v-model.number="form.sort_order" type="number" min="0" class="w-24 rounded-lg" />
                  </div>
                </div>
              </div>

              <!-- Actions -->
              <div class="flex flex-col-reverse sm:flex-row gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                <Button type="button" variant="outline" class="w-full sm:w-auto" @click="router.visit('/admin/homepage-sections')">
                  Cancel
                </Button>
                <Button type="submit" :disabled="form.processing" class="w-full sm:w-auto bg-orange-500 hover:bg-orange-600">
                  Save changes
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>
