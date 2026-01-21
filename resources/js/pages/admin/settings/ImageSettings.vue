<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import CardDescription from "@/components/ui/card-description.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import Label from "@/components/ui/label.vue"
import { useForm } from '@inertiajs/vue3'
import { Image, Info } from 'lucide-vue-next'
import Switch from "@/components/ui/switch.vue"
import { toast } from 'sonner'

const props = defineProps({
  settings: {
    type: Object,
    required: true
  }
})

const form = useForm({
  size_unit: props.settings.size_unit || 'mb',
  max_file_size: props.settings.max_file_size || 5.0,
  min_width: props.settings.min_width || 400,
  min_height: props.settings.min_height || 400,
  max_width: props.settings.max_width || 1200,
  max_height: props.settings.max_height || 1200,
  compression_quality: props.settings.compression_quality || 85.0,
  enable_compression: props.settings.enable_compression ?? true,
  rejection_threshold_multiplier: props.settings.rejection_threshold_multiplier || 2.0,
})

const updateSettings = () => {
  // Validate min < max
  if (form.min_width >= form.max_width) {
    toast.error('Minimum width must be less than maximum width')
    return
  }
  
  if (form.min_height >= form.max_height) {
    toast.error('Minimum height must be less than maximum height')
    return
  }

  form.post('/admin/image-settings/update', {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('Product image settings updated successfully!')
    },
    onError: (errors) => {
      toast.error('Failed to update settings. Please check the errors.')
    }
  })
}

const formatFileSize = (size, unit) => {
  if (unit === 'mb') {
    return `${size} MB`
  }
  return `${size} KB`
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Product Image Settings</h1>
        <p class="text-gray-600 dark:text-gray-400">Configure image size requirements and file size limits for vendor product uploads</p>
      </div>

      <form @submit.prevent="updateSettings" class="space-y-6">
        <!-- File Size Settings -->
        <Card>
          <CardHeader>
            <CardTitle class="flex items-center gap-2">
              <Image class="h-5 w-5" />
              Maximum File Size
            </CardTitle>
            <CardDescription>
              Set the maximum file size that vendors can upload for product images
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <Label for="size_unit">Size Unit</Label>
                <select
                  id="size_unit"
                  v-model="form.size_unit"
                  class="w-full border rounded-md px-3 py-2 bg-white dark:bg-gray-800"
                >
                  <option value="kb">Kilobytes (KB)</option>
                  <option value="mb">Megabytes (MB)</option>
                </select>
                <p v-if="form.errors.size_unit" class="text-sm text-red-600 mt-1">
                  {{ form.errors.size_unit }}
                </p>
              </div>
              <div>
                <Label for="max_file_size">
                  Maximum File Size
                  <span class="text-red-500">*</span>
                </Label>
                <Input
                  id="max_file_size"
                  v-model.number="form.max_file_size"
                  type="number"
                  step="0.1"
                  min="0.1"
                  max="100"
                  required
                />
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                  Current limit: {{ formatFileSize(form.max_file_size, form.size_unit) }}
                </p>
                <p v-if="form.errors.max_file_size" class="text-sm text-red-600 mt-1">
                  {{ form.errors.max_file_size }}
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <!-- Image Dimension Settings -->
        <Card>
          <CardHeader>
            <CardTitle>Image Dimension Requirements</CardTitle>
            <CardDescription>
              Set the minimum and maximum dimensions for product images. Images will be automatically resized to fit within these dimensions.
              Based on Homepage2 analysis, product images are displayed at 400px width, so we recommend minimum 400×400px for optimal quality.
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-6">
            <!-- Minimum Dimensions -->
            <div class="border-b pb-6">
              <h3 class="font-semibold mb-4 flex items-center gap-2">
                <Info class="h-4 w-4 text-blue-500" />
                Minimum Dimensions
              </h3>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Images smaller than these dimensions will be automatically scaled up to meet the minimum requirements.
                Images smaller than 50% of minimum will be rejected. Recommended: 400×400px (based on Homepage2 display size)
              </p>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <Label for="min_width">
                    Minimum Width (px)
                    <span class="text-red-500">*</span>
                  </Label>
                  <Input
                    id="min_width"
                    v-model.number="form.min_width"
                    type="number"
                    min="100"
                    max="5000"
                    required
                  />
                  <p v-if="form.errors.min_width" class="text-sm text-red-600 mt-1">
                    {{ form.errors.min_width }}
                  </p>
                </div>
                <div>
                  <Label for="min_height">
                    Minimum Height (px)
                    <span class="text-red-500">*</span>
                  </Label>
                  <Input
                    id="min_height"
                    v-model.number="form.min_height"
                    type="number"
                    min="100"
                    max="5000"
                    required
                  />
                  <p v-if="form.errors.min_height" class="text-sm text-red-600 mt-1">
                    {{ form.errors.min_height }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Maximum Dimensions -->
            <div>
              <h3 class="font-semibold mb-4 flex items-center gap-2">
                <Info class="h-4 w-4 text-green-500" />
                Maximum Dimensions
              </h3>
              <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                Images larger than these dimensions will be automatically scaled down to fit within the maximum limits.
                Images exceeding the maximum by more than the rejection threshold multiplier will be rejected. Recommended: 1200×1200px for high-resolution displays
              </p>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <Label for="max_width">
                    Maximum Width (px)
                    <span class="text-red-500">*</span>
                  </Label>
                  <Input
                    id="max_width"
                    v-model.number="form.max_width"
                    type="number"
                    min="100"
                    max="5000"
                    required
                  />
                  <p v-if="form.errors.max_width" class="text-sm text-red-600 mt-1">
                    {{ form.errors.max_width }}
                  </p>
                </div>
                <div>
                  <Label for="max_height">
                    Maximum Height (px)
                    <span class="text-red-500">*</span>
                  </Label>
                  <Input
                    id="max_height"
                    v-model.number="form.max_height"
                    type="number"
                    min="100"
                    max="5000"
                    required
                  />
                  <p v-if="form.errors.max_height" class="text-sm text-red-600 mt-1">
                    {{ form.errors.max_height }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Dimension Summary -->
            <div class="mt-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
              <p class="text-sm font-semibold text-blue-900 dark:text-blue-200 mb-2">Current Dimension Range:</p>
              <p class="text-sm text-blue-800 dark:text-blue-300">
                Width: {{ form.min_width }}px - {{ form.max_width }}px<br>
                Height: {{ form.min_height }}px - {{ form.max_height }}px
              </p>
              <p v-if="form.min_width >= form.max_width || form.min_height >= form.max_height" class="text-sm text-red-600 dark:text-red-400 mt-2">
                ⚠️ Warning: Minimum dimensions must be less than maximum dimensions
              </p>
            </div>
          </CardContent>
        </Card>

        <!-- Compression Settings -->
        <Card>
          <CardHeader>
            <CardTitle>Image Compression Settings</CardTitle>
            <CardDescription>
              Configure automatic image compression to optimize storage and loading speed. 
              All uploaded images (original and resized versions) will be automatically compressed according to these settings.
            </CardDescription>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="flex items-center justify-between p-4 border rounded-lg">
              <div class="flex-1 mr-4">
                <label class="text-sm font-medium block mb-1">Enable Compression</label>
                <p class="text-xs text-gray-500 dark:text-gray-400">Automatically compress uploaded images to reduce file size</p>
              </div>
              <Switch :model-value="form.enable_compression" @update:model-value="form.enable_compression = $event" />
            </div>

            <div v-if="form.enable_compression">
              <Label for="compression_quality">
                Compression Quality
                <span class="text-red-500">*</span>
              </Label>
              <Input
                id="compression_quality"
                v-model.number="form.compression_quality"
                type="number"
                min="1"
                max="100"
                required
              />
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Quality level (1-100). Higher values = better quality but larger file size. Recommended: 85
              </p>
              <p v-if="form.errors.compression_quality" class="text-sm text-red-600 mt-1">
                {{ form.errors.compression_quality }}
              </p>
            </div>

            <div>
              <Label for="rejection_threshold_multiplier">
                Rejection Threshold Multiplier
                <span class="text-red-500">*</span>
              </Label>
              <Input
                id="rejection_threshold_multiplier"
                v-model.number="form.rejection_threshold_multiplier"
                type="number"
                step="0.1"
                min="1"
                max="10"
                required
              />
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Images exceeding max dimensions by this multiplier will be rejected. Default: 2.0 (2x the limit)
              </p>
              <p v-if="form.errors.rejection_threshold_multiplier" class="text-sm text-red-600 mt-1">
                {{ form.errors.rejection_threshold_multiplier }}
              </p>
            </div>
          </CardContent>
        </Card>

        <!-- Auto-Processing Info -->
        <Card class="bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800">
          <CardHeader>
            <CardTitle class="text-blue-900 dark:text-blue-200 flex items-center gap-2">
              <Info class="h-5 w-5" />
              Automatic Image Processing
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p class="text-sm text-blue-800 dark:text-blue-300 mb-4">
              All uploaded product images are automatically processed to meet your requirements:
            </p>
            <ul class="space-y-2 text-sm text-blue-800 dark:text-blue-300 mb-4">
              <li>✓ <strong>Auto-Resize:</strong> Images are automatically resized to fit within min/max dimensions</li>
              <li>✓ <strong>Auto-Compress:</strong> All images (original and resized versions) are compressed according to quality settings</li>
              <li>✓ <strong>Maintain Aspect Ratio:</strong> Images are resized while preserving their original aspect ratio</li>
              <li>✓ <strong>Multiple Sizes:</strong> Thumbnail (300×300), Medium (600×600), and Large (1200×1200) versions are created</li>
            </ul>
            <p class="text-xs text-blue-700 dark:text-blue-400 italic">
              Note: Images smaller than 50% of minimum dimensions or larger than the rejection threshold will be rejected.
            </p>
          </CardContent>
        </Card>

        <!-- Recommended Settings Info -->
        <Card class="bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800">
          <CardHeader>
            <CardTitle class="text-green-900 dark:text-green-200">Recommended Settings (Based on Homepage2)</CardTitle>
          </CardHeader>
          <CardContent>
            <ul class="space-y-2 text-sm text-green-800 dark:text-green-300">
              <li>• <strong>Minimum Dimensions:</strong> 400×400px (matches Homepage2 display size for optimal quality)</li>
              <li>• <strong>Maximum Dimensions:</strong> 1200×1200px (supports high-resolution displays and zoom)</li>
              <li>• <strong>File Size:</strong> 5 MB (good balance between quality and storage)</li>
              <li>• <strong>Compression Quality:</strong> 85% (excellent quality with reasonable file size)</li>
            </ul>
            <Button
              type="button"
              variant="outline"
              class="mt-4 border-green-300 text-green-700 hover:bg-green-100 dark:border-green-700 dark:text-green-300 dark:hover:bg-green-900/40"
              @click="form.min_width = 400; form.min_height = 400; form.max_width = 1200; form.max_height = 1200; form.max_file_size = 5.0; form.size_unit = 'mb'; form.compression_quality = 85.0"
            >
              Apply Recommended Settings
            </Button>
          </CardContent>
        </Card>

        <div class="flex justify-end gap-4">
          <Button type="submit" :disabled="form.processing" class="bg-[#F68B1E] hover:bg-[#F68B1E]/90">
            {{ form.processing ? 'Saving...' : 'Save Settings' }}
          </Button>
        </div>
      </form>
    </div>
  </AdminDashboardLayout>
</template>

