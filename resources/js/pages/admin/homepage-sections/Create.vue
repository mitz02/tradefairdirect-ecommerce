<script setup>
import { computed, onMounted } from 'vue'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, Ruler } from 'lucide-vue-next'

const props = defineProps({
  existingSections: { type: Array, default: () => [] },
  advertBannerSlots: { type: Array, default: () => [] },
})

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

const slotOneColumn = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_ONE_COLUMN'))
const slotTwoLeft = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_TWO_COLUMN_LEFT'))
const slotTwoRight = computed(() => (props.advertBannerSlots || []).find(s => s.code === 'HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT'))

const requiredDimensionsOneColumn = computed(() => slotOneColumn.value ? slotDimensionsText(slotOneColumn.value) : '')
const requiredDimensionsTwoColumn = computed(() => ({
  left: slotTwoLeft.value ? slotDimensionsText(slotTwoLeft.value) : '',
  right: slotTwoRight.value ? slotDimensionsText(slotTwoRight.value) : '',
}))

const openBannerCustomizer = (slotCode) => {
  if (!slotCode) return
  const params = new URLSearchParams({ slot_code: slotCode })
  router.visit(`/admin/banner-customizer?${params.toString()}`)
}

const form = useForm({
  name: '',
  slug: '',
  description: '',
  image: null,
  is_active: false,
  section_type: 'products',
  advert_layout: 'one_column',
  layout: 'trending',
  icon: 'bi bi-collection',
  position: 'end',
  position_after_id: null,
})

onMounted(() => {
  try {
    const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '')
    const sectionType = params.get('section_type')
    const advertLayout = params.get('advert_layout')
    if (sectionType === 'advert_banner') {
      form.section_type = 'advert_banner'
      if (advertLayout === 'one_column' || advertLayout === 'two_column') {
        form.advert_layout = advertLayout
      }
    }
  } catch (_) {}
})

const submit = () => {
  form.post('/admin/homepage-sections', {
    forceFormData: true,
    onSuccess: () => {},
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <Head title="Create Homepage Section" />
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

        <Card class="shadow-lg border-0 overflow-hidden rounded-2xl">
          <CardHeader class="bg-white dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700 px-4 sm:px-6 py-4 sm:py-5">
            <CardTitle class="text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">
              Create Homepage Section
            </CardTitle>
            <CardDescription class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              Choose section type, position, and details. For advert sections, use the banner customizer to create image banners with the exact required dimensions.
            </CardDescription>
          </CardHeader>
          <CardContent class="p-4 sm:p-6">
            <form @submit.prevent="submit" class="space-y-6">
              <!-- Position -->
              <div class="space-y-2">
                <Label for="position" class="text-sm font-medium">Position on homepage</Label>
                <select
                  id="position"
                  v-model="form.position"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                >
                  <option value="top">At top (first section)</option>
                  <option value="end">At end (last section)</option>
                  <option value="after">After a specific section</option>
                </select>
                <div v-if="form.position === 'after' && (existingSections || []).length > 0" class="mt-3">
                  <Label for="position_after_id" class="text-sm">Place after</Label>
                  <select
                    id="position_after_id"
                    v-model="form.position_after_id"
                    class="mt-1 w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                  >
                    <option :value="null">— Select section —</option>
                    <option v-for="s in (existingSections || [])" :key="s.id" :value="s.id">
                      After "{{ s.name }}"
                    </option>
                  </select>
                </div>
                <div v-else-if="form.position === 'after' && (!existingSections || existingSections.length === 0)" class="mt-2 text-sm text-amber-600 dark:text-amber-400">
                  No other sections yet. This section will be placed at the end.
                </div>
              </div>

              <!-- Section type -->
              <div class="space-y-2">
                <Label for="section_type" class="text-sm font-medium">Section type</Label>
                <select
                  id="section_type"
                  v-model="form.section_type"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-orange-500"
                >
                  <option value="products">Products (grid or slider of products)</option>
                  <option value="advert_banner">Advert banner (single image: 1 column or 2 columns)</option>
                </select>
              </div>

              <!-- Advert layout: only for advert_banner -->
              <div v-if="form.section_type === 'advert_banner'" class="space-y-2">
                <Label for="advert_layout" class="text-sm font-medium">Advert layout</Label>
                <select
                  id="advert_layout"
                  v-model="form.advert_layout"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                >
                  <option value="one_column">Banner (1 col) – single full-width image</option>
                  <option value="two_column">Banner (2 col) – left and right banners</option>
                </select>
                <p class="text-xs text-gray-500 dark:text-gray-400">Upload image(s) below. For 2 col, upload two separate banners in Admin → Banners, then assign them when editing this section.</p>
              </div>

              <!-- Required dimensions for advert banners (shown before upload) -->
              <div v-if="form.section_type === 'advert_banner'" class="rounded-xl border-2 border-orange-200 dark:border-orange-800 bg-orange-50/80 dark:bg-orange-900/20 p-4 sm:p-5">
                <div class="flex items-start gap-3">
                  <div class="shrink-0 p-2 rounded-lg bg-orange-100 dark:bg-orange-900/40">
                    <Ruler class="h-5 w-5 text-orange-600 dark:text-orange-400" />
                  </div>
                  <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-semibold text-orange-900 dark:text-orange-100 mb-2">Required image dimensions (upload before creating)</h3>
                    <p class="text-xs text-orange-800 dark:text-orange-200 mb-3">
                      Use these dimensions when preparing your image. After creating, you can edit the banner in the customizer to add text, overlay, or buttons.
                    </p>
                    <div v-if="form.advert_layout === 'one_column' && requiredDimensionsOneColumn" class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                      <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Banner (1 col) – single image</p>
                      <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsOneColumn }}</p>
                      <div class="mt-2 flex flex-wrap gap-2">
                        <Button
                          type="button"
                          size="sm"
                          class="bg-orange-500 hover:bg-orange-600 text-white"
                          @click="openBannerCustomizer('HOMEPAGE_ADVERT_ONE_COLUMN')"
                        >
                          Open banner customizer
                        </Button>
                      </div>
                    </div>
                    <div v-else-if="form.advert_layout === 'two_column'" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                      <div class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Left banner</p>
                        <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsTwoColumn.left || '—' }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                          <Button
                            type="button"
                            size="sm"
                            class="bg-orange-500 hover:bg-orange-600 text-white"
                            @click="openBannerCustomizer('HOMEPAGE_ADVERT_TWO_COLUMN_LEFT')"
                          >
                            Create left banner in customizer
                          </Button>
                        </div>
                      </div>
                      <div class="p-3 rounded-lg bg-white dark:bg-gray-800/80 border border-orange-100 dark:border-orange-800">
                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Right banner</p>
                        <p class="text-sm text-gray-800 dark:text-gray-200 font-mono">{{ requiredDimensionsTwoColumn.right || '—' }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                          <Button
                            type="button"
                            size="sm"
                            class="bg-orange-500 hover:bg-orange-600 text-white"
                            @click="openBannerCustomizer('HOMEPAGE_ADVERT_TWO_COLUMN_RIGHT')"
                          >
                            Create right banner in customizer
                          </Button>
                        </div>
                      </div>
                      <div class="sm:col-span-2 mt-1 text-xs text-gray-600 dark:text-gray-300">
                        For 2-column banners, you should create <strong>both left and right</strong> banners in the banner customizer using the dimensions above,
                        then assign them on the Edit section page. This ensures each side has its own image and animations.
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Product layout: only for products -->
              <div v-if="form.section_type === 'products'" class="space-y-2">
                <Label for="layout" class="text-sm font-medium">Product layout</Label>
                <select
                  id="layout"
                  v-model="form.layout"
                  class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm"
                >
                  <option value="trending">Trending style (grid of cards)</option>
                  <option value="featured">Featured style (slider/carousel)</option>
                </select>
                <p class="text-xs text-gray-500 dark:text-gray-400">How products are displayed on the homepage.</p>
              </div>

              <!-- Icon -->
              <div class="space-y-2">
                <Label for="icon" class="text-sm font-medium">Icon (for category ribbon)</Label>
                <Input
                  id="icon"
                  v-model="form.icon"
                  type="text"
                  placeholder="e.g. bi bi-star or bi bi-collection"
                  class="rounded-lg"
                />
                <p class="text-xs text-gray-500 dark:text-gray-400">Bootstrap Icons class. You can edit later.</p>
              </div>

              <!-- Name, slug, description -->
              <div class="space-y-4 pt-2 border-t border-gray-200 dark:border-gray-700">
                <div class="space-y-2">
                  <Label for="name" class="text-sm font-medium">Name *</Label>
                  <Input
                    id="name"
                    v-model="form.name"
                    type="text"
                    placeholder="e.g. Best Sellers"
                    class="rounded-lg"
                    required
                  />
                  <p v-if="form.errors.name" class="text-sm text-red-600 dark:text-red-400">{{ form.errors.name }}</p>
                </div>
                <div class="space-y-2">
                  <Label for="slug" class="text-sm font-medium">Slug (optional)</Label>
                  <Input id="slug" v-model="form.slug" type="text" placeholder="e.g. best-sellers" class="rounded-lg" />
                  <p class="text-xs text-gray-500 dark:text-gray-400">Leave blank to auto-generate from name.</p>
                </div>
                <div class="space-y-2">
                  <Label for="description" class="text-sm font-medium">Description (optional)</Label>
                  <textarea
                    id="description"
                    v-model="form.description"
                    rows="2"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2.5 text-gray-900 dark:text-white text-sm placeholder:text-gray-400"
                    placeholder="Short description"
                  />
                </div>
                <div class="space-y-2">
                  <Label class="text-sm font-medium">Image (optional)</Label>
                  <input
                    type="file"
                    accept="image/*"
                    class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2.5 file:text-orange-700 dark:file:bg-orange-900/30 dark:file:text-orange-300"
                    @change="(e) => { form.image = e.target.files?.[0] || null }"
                  />
                  <p v-if="form.section_type === 'advert_banner' && form.advert_layout === 'one_column'" class="text-xs text-amber-600 dark:text-amber-400">
                    For 1-col adverts, you can optionally upload a base image here. For richer designs, use the banner customizer button above to create the banner with the exact dimensions and animations.
                  </p>
                  <p v-if="form.section_type === 'advert_banner' && form.advert_layout === 'two_column'" class="text-xs text-amber-600 dark:text-amber-400">
                    For 2-col adverts, you must create <strong>two banner images</strong> (left and right) in the banner customizer using the dimensions above, then assign them on the Edit page. This ensures both columns have the correct size and design.
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <input
                    id="is_active"
                    v-model="form.is_active"
                    type="checkbox"
                    class="rounded border-gray-300 text-orange-600 focus:ring-orange-500"
                  />
                  <Label for="is_active" class="text-sm">Active (show on homepage)</Label>
                </div>
              </div>

              <!-- Actions -->
              <div class="flex flex-col-reverse sm:flex-row gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                <Button
                  type="button"
                  variant="outline"
                  class="w-full sm:w-auto"
                  @click="router.visit('/admin/homepage-sections')"
                >
                  Cancel
                </Button>
                <Button
                  type="submit"
                  :disabled="form.processing"
                  class="w-full sm:w-auto bg-orange-500 hover:bg-orange-600"
                >
                  Create Section
                </Button>
              </div>
            </form>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>
