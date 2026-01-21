<template>
  <VendorDashboardLayout>
    <div class="container mx-auto p-6">
      <!-- Header -->
      <div class="flex justify-between items-center mb-8">
        <div>
          <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ product.name }}</h1>
          <p class="text-gray-600 dark:text-gray-400 mt-1">Product Details</p>
        </div>
        <div class="flex gap-2">
          <Button variant="outline" @click="router.visit('/vendor/products')">
            <i class="bi bi-arrow-left mr-2"></i>
            Back to Products
          </Button>
          <Button class="bg-jumia-yellow hover:bg-jumia-yellow/80 text-black" @click="router.visit(`/vendor/products/edit/${product.id}`)">
            <Edit class="mr-2 h-4 w-4" />
            Edit Product
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Product Images -->
          <Card>
            <CardHeader>
              <CardTitle>Product Images</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="productImages && productImages.length > 0" class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div 
                  v-for="(image, index) in productImages" 
                  :key="index"
                  class="relative group"
                >
                  <div class="aspect-square rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                    <img 
                      :src="getImageUrl(image)" 
                      :alt="`Product image ${index + 1}`"
                      class="w-full h-full object-cover"
                    />
                  </div>
                  <div v-if="index === 0" class="absolute top-2 left-2">
                    <Badge class="bg-jumia-yellow text-black">Primary</Badge>
                  </div>
                </div>
              </div>
              <div v-else class="text-center py-8 text-gray-500">
                No images uploaded for this product
              </div>
            </CardContent>
          </Card>

          <!-- Product Description -->
          <Card>
            <CardHeader>
              <CardTitle>Description</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="product.description" class="prose dark:prose-invert max-w-none" v-html="product.description"></div>
              <p v-else class="text-gray-500">No description provided</p>
              
              <div v-if="product.short_description" class="mt-4">
                <h3 class="font-semibold mb-2">Short Description</h3>
                <p class="text-gray-700 dark:text-gray-300">{{ product.short_description }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Product Attributes & Variations -->
          <Card v-if="product.type === 'variable'">
            <CardHeader>
              <CardTitle>Attributes & Variations</CardTitle>
            </CardHeader>
            <CardContent>
              <!-- Attributes -->
              <div v-if="product.attributes && product.attributes.length > 0" class="mb-6">
                <h3 class="font-semibold mb-3">Product Attributes</h3>
                <div class="space-y-3">
                  <div 
                    v-for="(attribute, index) in product.attributes" 
                    :key="index"
                    class="border rounded-lg p-4"
                  >
                    <div class="font-medium mb-2">{{ attribute.name }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">Type: {{ attribute.type }}</div>
                    <div class="flex flex-wrap gap-2">
                      <Badge 
                        v-for="(option, optIndex) in attribute.options" 
                        :key="optIndex"
                        variant="outline"
                      >
                        <span v-if="typeof option === 'string'">{{ option }}</span>
                        <span v-else-if="option.name">{{ option.name }}</span>
                        <span v-else>{{ JSON.stringify(option) }}</span>
                      </Badge>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Variations -->
              <div v-if="product.variations && product.variations.length > 0">
                <h3 class="font-semibold mb-3">Product Variations</h3>
                <div class="space-y-3">
                  <div 
                    v-for="(variation, index) in product.variations" 
                    :key="index"
                    class="border rounded-lg p-4"
                  >
                    <div class="flex items-start justify-between">
                      <div class="flex-1">
                        <div class="font-medium mb-2">Variation {{ index + 1 }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                          <span v-if="variation.attributes && Object.keys(variation.attributes).length > 0">
                            Attributes: {{ Object.entries(variation.attributes).map(([k, v]) => `${k}: ${v}`).join(', ') }}
                          </span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                          <div>
                            <span class="text-gray-500">Price:</span>
                            <span class="font-medium ml-2">₦{{ parseFloat(variation.price || 0).toFixed(2) }}</span>
                          </div>
                          <div>
                            <span class="text-gray-500">Sale Price:</span>
                            <span class="font-medium ml-2" v-if="variation.sale_price">₦{{ parseFloat(variation.sale_price).toFixed(2) }}</span>
                            <span class="ml-2" v-else>-</span>
                          </div>
                          <div>
                            <span class="text-gray-500">Stock:</span>
                            <span class="font-medium ml-2">{{ variation.stock_quantity || 0 }}</span>
                          </div>
                          <div>
                            <span class="text-gray-500">SKU:</span>
                            <span class="font-medium ml-2">{{ variation.sku }}</span>
                          </div>
                        </div>
                      </div>
                      <div v-if="variation.image" class="ml-4">
                        <img 
                          :src="variation.image" 
                          alt="Variation image"
                          class="w-20 h-20 object-cover rounded-lg border"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Product Info -->
          <Card>
            <CardHeader>
              <CardTitle>Product Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div>
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Type</label>
                <div class="mt-1">
                  <Badge :class="product.type === 'variable' ? 'bg-jumia-orange/10 text-jumia-orange' : ''">
                    {{ product.type === 'variable' ? 'Variable' : 'Simple' }}
                  </Badge>
                </div>
              </div>

              <div>
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</label>
                <div class="mt-1">
                  <Badge
                    :class="{
                      'bg-gray-100 text-gray-800': product.status === 'draft',
                      'bg-yellow-100 text-yellow-800': product.status === 'pending',
                      'bg-green-100 text-green-800': product.status === 'active',
                      'bg-red-100 text-red-800': product.status === 'inactive'
                    }"
                  >
                    {{ product.status || 'draft' }}
                  </Badge>
                </div>
              </div>

              <div>
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">SKU</label>
                <p class="mt-1 text-gray-900 dark:text-white">{{ product.sku }}</p>
              </div>

              <div>
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Price</label>
                <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                  ₦{{ parseFloat(product.price || 0).toFixed(2) }}
                </p>
              </div>

              <div v-if="product.sale_price">
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Sale Price</label>
                <p class="mt-1 text-lg font-semibold text-green-600">
                  ₦{{ parseFloat(product.sale_price).toFixed(2) }}
                </p>
              </div>

              <div>
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Stock Quantity</label>
                <p class="mt-1 text-gray-900 dark:text-white">{{ product.stock_quantity || 0 }}</p>
              </div>

              <!-- Shipping Information (Weight/Dimensions) -->
              <div v-if="(product.type === 'simple' || product.type === 'variable') && (product.weight || product.length)" class="pt-4 border-t space-y-3">
                <div class="flex items-center gap-2">
                  <i class="bi bi-truck text-orange-500"></i>
                  <label class="text-sm font-semibold text-gray-900 dark:text-white">Shipping Information</label>
                </div>
                
                <!-- Weight (Always shown for simple/variable products) -->
                <div v-if="product.weight" class="space-y-2 pl-6">
                  <div class="flex items-center gap-2 text-sm">
                    <i class="bi bi-scale text-gray-500"></i>
                    <span class="text-gray-500 dark:text-gray-400">Weight:</span>
                    <span class="font-medium text-gray-900 dark:text-white">
                      {{ product.weight }} {{ product.weight_unit || 'kg' }}
                    </span>
                  </div>
                </div>

                <!-- Dimensions (Optional, shown if available) -->
                <div v-if="product.length || product.width || product.height" class="space-y-2 pl-6">
                  <div class="flex items-center gap-2 text-sm">
                    <i class="bi bi-rulers text-gray-500"></i>
                    <span class="text-gray-500 dark:text-gray-400">Dimensions:</span>
                  </div>
                  <div class="grid grid-cols-2 gap-3">
                    <div v-if="product.length">
                      <label class="text-xs text-gray-500 dark:text-gray-400">Length</label>
                      <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                        {{ product.length }} {{ product.dimension_unit || 'cm' }}
                      </p>
                    </div>
                    <div v-if="product.width">
                      <label class="text-xs text-gray-500 dark:text-gray-400">Width</label>
                      <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                        {{ product.width }} {{ product.dimension_unit || 'cm' }}
                      </p>
                    </div>
                    <div v-if="product.height">
                      <label class="text-xs text-gray-500 dark:text-gray-400">Height</label>
                      <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                        {{ product.height }} {{ product.dimension_unit || 'cm' }}
                      </p>
                    </div>
                    <div v-if="product.dimension_unit">
                      <label class="text-xs text-gray-500 dark:text-gray-400">Unit</label>
                      <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">
                        {{ product.dimension_unit.toUpperCase() }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>

              <div v-if="product.featured">
                <Badge class="bg-jumia-yellow text-black">Featured Product</Badge>
              </div>

              <div v-if="product.allow_reviews === false">
                <Badge variant="outline">Reviews Disabled</Badge>
              </div>
            </CardContent>
          </Card>

          <!-- Categories & Tags -->
          <Card>
            <CardHeader>
              <CardTitle>Categories & Tags</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div v-if="product.categories && product.categories.length > 0">
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2 block">Categories</label>
                <div class="flex flex-wrap gap-2">
                  <Badge 
                    v-for="(category, index) in product.categories" 
                    :key="index"
                    variant="outline"
                  >
                    {{ category.category?.name || category.name }}
                  </Badge>
                </div>
              </div>

              <div v-if="product.tags && product.tags.length > 0">
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2 block">Tags</label>
                <div class="flex flex-wrap gap-2">
                  <Badge 
                    v-for="(tag, index) in product.tags" 
                    :key="index"
                    variant="outline"
                  >
                    {{ tag.name || tag }}
                  </Badge>
                </div>
              </div>

              <div v-if="(!product.categories || product.categories.length === 0) && (!product.tags || product.tags.length === 0)" class="text-gray-500 text-sm">
                No categories or tags assigned
              </div>
            </CardContent>
          </Card>

          <!-- SEO Information -->
          <Card v-if="product.meta_title || product.meta_description">
            <CardHeader>
              <CardTitle>SEO Information</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4">
              <div v-if="product.meta_title">
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Meta Title</label>
                <p class="mt-1 text-gray-900 dark:text-white">{{ product.meta_title }}</p>
              </div>

              <div v-if="product.meta_description">
                <label class="text-sm font-medium text-gray-500 dark:text-gray-400">Meta Description</label>
                <p class="mt-1 text-gray-900 dark:text-white">{{ product.meta_description }}</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </VendorDashboardLayout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import VendorDashboardLayout from "@/components/layout/vendor/VendorDashboardLayout.vue"
import Button from "@/components/ui/button.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Badge from "@/components/ui/badge.vue"
import { Edit } from 'lucide-vue-next'

const props = defineProps({
  product: {
    type: Object,
    required: true
  }
})

const productImages = computed(() => {
  if (!props.product.images) return []
  
  if (Array.isArray(props.product.images)) {
    return props.product.images
  }
  
  return []
})

const getImageUrl = (image) => {
  if (typeof image === 'string') {
    return image
  }
  
  if (image && typeof image === 'object') {
    return image.url || image.path || image
  }
  
  return '/placeholder-image.jpg'
}
</script>

