<script setup>
import { useForm } from '@inertiajs/vue3'
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import Label from '@/components/ui/label.vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft } from 'lucide-vue-next'

const props = defineProps({
  slot: {
    type: Object,
    required: true,
  },
})

const d = props.slot?.dimensions || {}
const desktop = d.desktop || { minWidth: 800, maxWidth: 1200, minHeight: 350, maxHeight: 550 }
const mobile = d.mobile || { minWidth: 360, maxWidth: 540, minHeight: 240, maxHeight: 360 }
const requiresMobile = d.requiresMobile !== false && (props.slot?.dimensions?.mobile != null)

const form = useForm({
  slot_code: props.slot?.code || '',
  title: '',
  desktop_image: null,
  mobile_image: null,
})

const submit = () => {
  form.post('/admin/admin-banners', {
    forceFormData: true,
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <Head :title="`Create banner: ${slot?.name}`" />
    <div class="p-4 lg:p-6 max-w-2xl">
      <Link
        href="/admin/admin-banners"
        class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white mb-6"
      >
        <ArrowLeft class="h-4 w-4" />
        Back to Admin Banners
      </Link>

      <Card>
        <CardHeader>
          <CardTitle>Create banner: {{ slot?.name }}</CardTitle>
          <CardDescription>
            Upload images with the exact dimensions below. Set or change dimensions in Banner Slots & Pricing.
          </CardDescription>
        </CardHeader>
        <CardContent>
          <div class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-4 mb-6">
            <p class="text-sm font-semibold text-amber-900 dark:text-amber-200 mb-2">Required dimensions</p>
            <p class="text-sm text-amber-800 dark:text-amber-300">
              Desktop: {{ desktop.minWidth }}×{{ desktop.minHeight }}px
              <span v-if="desktop.minWidth !== desktop.maxWidth || desktop.minHeight !== desktop.maxHeight">
                (range: {{ desktop.minWidth }}–{{ desktop.maxWidth }} × {{ desktop.minHeight }}–{{ desktop.maxHeight }})
              </span>
            </p>
            <p v-if="requiresMobile" class="text-sm text-amber-800 dark:text-amber-300 mt-1">
              Mobile: {{ mobile.minWidth }}×{{ mobile.minHeight }}px
              <span v-if="mobile.minWidth !== mobile.maxWidth || mobile.minHeight !== mobile.maxHeight">
                (range: {{ mobile.minWidth }}–{{ mobile.maxWidth }} × {{ mobile.minHeight }}–{{ mobile.maxHeight }})
              </span>
            </p>
          </div>

          <form @submit.prevent="submit" class="space-y-4">
            <div v-if="Object.keys(form.errors).length" class="rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-300">
              <p v-for="(err, key) in form.errors" :key="key">{{ Array.isArray(err) ? err[0] : err }}</p>
            </div>

            <div>
              <Label for="title">Title (optional)</Label>
              <Input
                id="title"
                v-model="form.title"
                type="text"
                placeholder="e.g. Summer Sale"
                class="mt-1"
              />
            </div>

            <div>
              <Label>Desktop image *</Label>
              <p class="text-xs text-gray-500 mt-0.5">Exact size: {{ desktop.minWidth }}×{{ desktop.minHeight }}px (or within range)</p>
              <input
                type="file"
                accept="image/jpeg,image/png,image/jpg,image/webp"
                class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:rounded file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-orange-700 dark:file:bg-orange-900/30 dark:file:text-orange-300"
                @change="(e) => { form.desktop_image = e.target.files?.[0] || null }"
              />
            </div>

            <div v-if="requiresMobile">
              <Label>Mobile image *</Label>
              <p class="text-xs text-gray-500 mt-0.5">Exact size: {{ mobile.minWidth }}×{{ mobile.minHeight }}px (or within range)</p>
              <input
                type="file"
                accept="image/jpeg,image/png,image/jpg,image/webp"
                class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:rounded file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:text-orange-700 dark:file:bg-orange-900/30 dark:file:text-orange-300"
                @change="(e) => { form.mobile_image = e.target.files?.[0] || null }"
              />
            </div>

            <div class="flex gap-2 pt-4">
              <Button type="submit" :disabled="form.processing || !form.desktop_image || (requiresMobile && !form.mobile_image)">
                Create banner
              </Button>
              <Button type="button" variant="outline" as-child>
                <Link href="/admin/admin-banners">Cancel</Link>
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  </AdminDashboardLayout>
</template>
