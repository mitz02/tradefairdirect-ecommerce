<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import { router } from '@inertiajs/vue3'
import { toast } from 'vue-sonner'
import { Package, ArrowLeft, CheckCircle, XCircle, DollarSign, Box, Tag, Layers, ShoppingBag, Image as ImageIcon, Ruler, Weight, Star, Award } from 'lucide-vue-next'

const props = defineProps({
  product: {
    type: Object,
    required: true
  }
})

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const getStatusColor = (status) => {
  const colors = {
    'published': 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    'active': 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    'draft': 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
    'inactive': 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
  }
  return colors[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'
}

const getApprovalStatusColor = (status) => {
  const colors = {
    'approved': 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
    'rejected': 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
  }
  return colors[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'
}

const getProductTypeLabel = (type) => {
  const labels = {
    'simple': 'Simple Product',
    'variable': 'Variable Product',
    'virtual': 'Virtual Product',
  }
  return labels[type] || type
}

const getProductTypeColor = (type) => {
  const colors = {
    'simple': 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    'variable': 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    'virtual': 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900 dark:text-cyan-200',
  }
  return colors[type] || 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200'
}

const approveProduct = () => {
  // Show confirmation toast
  const toastId = toast.loading('Confirm approval', {
    description: `Are you sure you want to approve "${props.product.name}"?`,
    action: {
      label: 'Approve',
      onClick: () => {
        toast.dismiss(toastId)
        toast.promise(
          new Promise((resolve, reject) => {
            router.post(`/admin/products/${props.product.id}/approve`, {}, {
              preserveScroll: true,
              onSuccess: () => resolve(),
              onError: () => reject(),
            })
          }),
          {
            loading: 'Approving product...',
            success: 'Product approved successfully!',
            error: 'Failed to approve product. Please try again.',
          }
        )
      },
    },
    cancel: {
      label: 'Cancel',
      onClick: () => {
        toast.dismiss(toastId)
      },
    },
  })
}

const rejectProduct = () => {
  // Show confirmation toast
  const toastId = toast.loading('Confirm rejection', {
    description: `Are you sure you want to reject "${props.product.name}"?`,
    action: {
      label: 'Reject',
      onClick: () => {
        toast.dismiss(toastId)
        toast.promise(
          new Promise((resolve, reject) => {
            router.post(`/admin/products/${props.product.id}/reject`, {}, {
              preserveScroll: true,
              onSuccess: () => resolve(),
              onError: () => reject(),
            })
          }),
          {
            loading: 'Rejecting product...',
            success: 'Product rejected successfully!',
            error: 'Failed to reject product. Please try again.',
          }
        )
      },
    },
    cancel: {
      label: 'Cancel',
      onClick: () => {
        toast.dismiss(toastId)
      },
    },
  })
}

const getProductImages = (product) => {
  if (!product) return []
  
  if (product.images && Array.isArray(product.images)) {
    return product.images.map(img => {
      if (typeof img === 'object' && img.url) {
        return img.url
      }
      if (typeof img === 'string') {
        return img
      }
      return null
    }).filter(Boolean)
  }
  
  if (product.image && typeof product.image === 'string') {
    return [product.image]
  }
  
  return []
}

const formatAttributes = (attributes) => {
  if (!attributes || typeof attributes !== 'object') return 'N/A'
  
  return Object.entries(attributes)
    .map(([key, value]) => `${key}: ${value}`)
    .join(', ')
}

const toggleFeatured = () => {
  router.post(`/admin/products/${props.product.id}/toggle-featured`, {}, { preserveScroll: true })
}

const toggleTopProduct = () => {
  router.post(`/admin/products/${props.product.id}/toggle-top`, {}, { preserveScroll: true })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/products')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Products
      </Button>

      <div class="mb-6 flex items-center justify-between">
        <div>
          <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">{{ product.name }}</h1>
          <p class="text-gray-600 dark:text-gray-400">{{ product.sku || 'No SKU' }}</p>
        </div>
        <div class="flex gap-2">
          <Button
            v-if="product.approval_status === 'pending'"
            @click="approveProduct"
            class="bg-green-600 hover:bg-green-700 text-white"
          >
            <CheckCircle class="h-4 w-4 mr-2" />
            Approve Product
          </Button>
          <Button
            v-if="product.approval_status !== 'rejected'"
            @click="rejectProduct"
            variant="destructive"
          >
            <XCircle class="h-4 w-4 mr-2" />
            Reject Product
          </Button>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <!-- Product Images -->
          <Card v-if="getProductImages(product).length > 0">
            <CardHeader>
              <CardTitle>Product Images</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <div
                  v-for="(image, index) in getProductImages(product)"
                  :key="index"
                  class="relative aspect-square rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700"
                >
                  <img
                    :src="image"
                    :alt="`${product.name} - Image ${index + 1}`"
                    class="w-full h-full object-cover"
                  />
                  <div v-if="index === 0" class="absolute top-2 left-2 bg-jumia-yellow text-black text-xs px-2 py-1 rounded">
                    Primary
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Product Details</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Product Type</p>
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium inline-block', getProductTypeColor(product.type)]">
                      {{ getProductTypeLabel(product.type) }}
                    </span>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Status</p>
                    <span :class="['px-2 py-1 rounded-full text-xs font-medium inline-block', getStatusColor(product.status)]">
                      {{ product.status }}
                    </span>
                  </div>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Short Description</p>
                  <p class="text-gray-900 dark:text-white">{{ product.short_description || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Description</p>
                  <div class="text-gray-900 dark:text-white prose dark:prose-invert max-w-none" v-html="product.description || 'N/A'"></div>
                </div>
                <div v-if="product.type === 'simple' || product.type === 'virtual'" class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Regular Price</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ formatCurrency(product.price) }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Sale Price</p>
                    <p class="font-medium text-gray-900 dark:text-white">
                      <span v-if="product.sale_price" class="text-green-600 dark:text-green-400">{{ formatCurrency(product.sale_price) }}</span>
                      <span v-else class="text-gray-400">N/A</span>
                    </p>
                  </div>
                </div>
                <div v-if="product.type === 'variable'" class="border-t pt-4">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Base Price</p>
                  <p class="font-medium text-gray-900 dark:text-white">{{ formatCurrency(product.price) }}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Note: Variable products have individual prices per variation</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">SKU</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ product.sku || 'N/A' }}</p>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Featured</p>
                    <div class="flex items-center gap-2">
                      <span :class="['px-2 py-1 rounded-full text-xs font-medium', product.featured ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200']">
                        {{ product.featured ? 'Yes' : 'No' }}
                      </span>
                      <Button @click="toggleFeatured" variant="outline" size="sm" :title="product.featured ? 'Unmark as Featured' : 'Mark as Featured'">
                        <Star class="h-4 w-4" :class="{ 'fill-current text-purple-600': product.featured }" />
                      </Button>
                    </div>
                  </div>
                  <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Top Product (Trending)</p>
                    <div class="flex items-center gap-2">
                      <span :class="['px-2 py-1 rounded-full text-xs font-medium', product.is_top_product ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200']">
                        {{ product.is_top_product ? 'Yes' : 'No' }}
                      </span>
                      <Button @click="toggleTopProduct" variant="outline" size="sm" :title="product.is_top_product ? 'Unmark as Top Product' : 'Mark as Top Product'">
                        <Award class="h-4 w-4" :class="{ 'fill-current text-yellow-600': product.is_top_product }" />
                      </Button>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Top products appear in the Trending section on the homepage.</p>
                  </div>
                </div>

                <!-- Shipping Information (Weight/Dimensions) -->
                <div v-if="(product.type === 'simple' || product.type === 'variable') && (product.weight || product.length)" class="pt-4 border-t">
                  <div class="flex items-center gap-2 mb-3">
                    <i class="bi bi-truck text-orange-500"></i>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">Shipping Information</p>
                  </div>
                  
                  <!-- Weight (Always shown for simple/variable products) -->
                  <div v-if="product.weight" class="space-y-3 mb-4">
                    <div class="flex items-center gap-2 text-sm">
                      <Weight class="h-4 w-4 text-gray-500" />
                      <span class="text-gray-500 dark:text-gray-400">Weight:</span>
                      <span class="font-medium text-gray-900 dark:text-white">
                        {{ product.weight }} {{ product.weight_unit || 'kg' }}
                      </span>
                    </div>
                  </div>

                  <!-- Dimensions (Optional, shown if available) -->
                  <div v-if="product.length || product.width || product.height" class="space-y-3">
                    <div class="flex items-center gap-2 text-sm">
                      <Ruler class="h-4 w-4 text-gray-500" />
                      <span class="text-gray-500 dark:text-gray-400">Dimensions:</span>
                    </div>
                    <div class="grid grid-cols-2 gap-4 pl-6">
                      <div v-if="product.length">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Length</p>
                        <p class="font-medium text-gray-900 dark:text-white">
                          {{ product.length }} {{ product.dimension_unit || 'cm' }}
                        </p>
                      </div>
                      <div v-if="product.width">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Width</p>
                        <p class="font-medium text-gray-900 dark:text-white">
                          {{ product.width }} {{ product.dimension_unit || 'cm' }}
                        </p>
                      </div>
                      <div v-if="product.height">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Height</p>
                        <p class="font-medium text-gray-900 dark:text-white">
                          {{ product.height }} {{ product.dimension_unit || 'cm' }}
                        </p>
                      </div>
                      <div v-if="product.dimension_unit">
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Unit</p>
                        <p class="font-medium text-gray-900 dark:text-white">
                          {{ product.dimension_unit.toUpperCase() }}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Categories</CardTitle>
            </CardHeader>
            <CardContent>
              <div v-if="product.categories && product.categories.length > 0" class="flex flex-wrap gap-2">
                <span
                  v-for="category in product.categories"
                  :key="category.id"
                  class="px-2 py-1 bg-gray-100 dark:bg-gray-800 rounded text-sm text-gray-700 dark:text-gray-300"
                >
                  {{ category.category?.name || 'N/A' }}
                </span>
              </div>
              <p v-else class="text-gray-500 dark:text-gray-400">No categories</p>
            </CardContent>
          </Card>

          <!-- Product Tags -->
          <Card v-if="product.tags && product.tags.length > 0">
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Tag class="h-5 w-5" />
                Tags
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="flex flex-wrap gap-2">
                <span
                  v-for="tag in product.tags"
                  :key="tag.id"
                  class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-200 rounded text-sm"
                >
                  {{ tag.name }}
                </span>
              </div>
            </CardContent>
          </Card>

          <!-- Product Attributes -->
          <Card v-if="product.attributes && product.attributes.length > 0">
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <Layers class="h-5 w-5" />
                Product Attributes
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div
                  v-for="attribute in product.attributes"
                  :key="attribute.id"
                  class="border-b dark:border-gray-700 pb-4 last:border-0 last:pb-0"
                >
                  <div class="flex items-start justify-between mb-2">
                    <div>
                      <p class="font-medium text-gray-900 dark:text-white">{{ attribute.name }}</p>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Type: {{ attribute.type }} | 
                        Used for variations: {{ attribute.used_for_variations ? 'Yes' : 'No' }} | 
                        Visible: {{ attribute.visible ? 'Yes' : 'No' }}
                      </p>
                    </div>
                  </div>
                  <div class="flex flex-wrap gap-2 mt-2">
                    <span
                      v-for="(option, index) in (attribute.options || [])"
                      :key="index"
                      class="px-2 py-1 bg-gray-100 dark:bg-gray-800 rounded text-sm text-gray-700 dark:text-gray-300"
                    >
                      {{ option }}
                    </span>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Product Variations (for variable products) -->
          <Card v-if="product.type === 'variable' && product.variations && product.variations.length > 0">
            <CardHeader>
              <CardTitle class="flex items-center gap-2">
                <ShoppingBag class="h-5 w-5" />
                Product Variations ({{ product.variations.length }})
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div
                  v-for="variation in product.variations"
                  :key="variation.id"
                  class="border dark:border-gray-700 rounded-lg p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                >
                  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Variation Image -->
                    <div v-if="variation.image" class="flex items-center justify-center">
                      <div class="relative w-24 h-24 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700">
                        <img
                          :src="variation.image"
                          :alt="`Variation ${variation.id}`"
                          class="w-full h-full object-cover"
                        />
                      </div>
                    </div>
                    <div v-else class="flex items-center justify-center">
                      <div class="w-24 h-24 rounded-lg border border-gray-200 dark:border-gray-700 flex items-center justify-center bg-gray-100 dark:bg-gray-800">
                        <ImageIcon class="h-8 w-8 text-gray-400" />
                      </div>
                    </div>

                    <!-- Variation Details -->
                    <div class="md:col-span-2 space-y-3">
                      <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Attributes</p>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                          {{ formatAttributes(variation.attributes) }}
                        </p>
                      </div>
                      <div class="grid grid-cols-2 gap-4">
                        <div>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">SKU</p>
                          <p class="text-sm font-medium text-gray-900 dark:text-white">{{ variation.sku || 'N/A' }}</p>
                        </div>
                        <div>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Status</p>
                          <span :class="['px-2 py-1 rounded-full text-xs font-medium inline-block', variation.status === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200']">
                            {{ variation.status }}
                          </span>
                        </div>
                      </div>
                      <div class="grid grid-cols-3 gap-4">
                        <div>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Price</p>
                          <p class="text-sm font-medium text-gray-900 dark:text-white">{{ formatCurrency(variation.price) }}</p>
                        </div>
                        <div>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Sale Price</p>
                          <p class="text-sm font-medium text-gray-900 dark:text-white">
                            <span v-if="variation.sale_price" class="text-green-600 dark:text-green-400">{{ formatCurrency(variation.sale_price) }}</span>
                            <span v-else class="text-gray-400">N/A</span>
                          </p>
                        </div>
                        <div>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Stock</p>
                          <p class="text-sm font-bold text-gray-900 dark:text-white">{{ variation.stock_quantity ?? 0 }}</p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- No Variations Message -->
          <Card v-if="product.type === 'variable' && (!product.variations || product.variations.length === 0)">
            <CardContent>
              <div class="text-center py-8">
                <ShoppingBag class="h-12 w-12 text-gray-400 mx-auto mb-4" />
                <p class="text-gray-500 dark:text-gray-400">No variations found for this variable product</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <div class="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle>Vendor Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400">Store Name</p>
                  <p class="font-medium text-gray-900 dark:text-white">{{ product.vendor?.store_name || 'N/A' }}</p>
                </div>
                <Button
                  @click="router.visit(`/admin/vendors/${product.vendor_id}`)"
                  variant="outline"
                  class="w-full"
                >
                  View Vendor
                </Button>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Approval Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Approval Status</p>
                  <span :class="['px-2 py-1 rounded-full text-xs font-medium inline-block', getApprovalStatusColor(product.approval_status)]">
                    {{ product.approval_status }}
                  </span>
                </div>
                <div v-if="product.approved_at">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Approved At</p>
                  <p class="text-sm text-gray-900 dark:text-white">{{ new Date(product.approved_at).toLocaleString() }}</p>
                </div>
                <div v-if="product.rejection_reason">
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Rejection Reason</p>
                  <p class="text-sm text-red-600 dark:text-red-400">{{ product.rejection_reason }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>SEO Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Meta Title</p>
                  <p class="text-sm text-gray-900 dark:text-white">{{ product.meta_title || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Meta Description</p>
                  <p class="text-sm text-gray-900 dark:text-white">{{ product.meta_description || 'N/A' }}</p>
                </div>
                <div>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Slug</p>
                  <p class="text-sm text-gray-900 dark:text-white font-mono">{{ product.slug || 'N/A' }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Stock Information</CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <div v-if="product.type === 'virtual'" class="p-3 bg-cyan-50 dark:bg-cyan-900/20 rounded-lg">
                  <p class="text-sm text-cyan-800 dark:text-cyan-200 font-medium">Virtual Product</p>
                  <p class="text-xs text-cyan-600 dark:text-cyan-300 mt-1">This product does not require stock management</p>
                </div>
                <div v-else-if="product.type === 'variable'" class="p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                  <p class="text-sm text-purple-800 dark:text-purple-200 font-medium">Variable Product</p>
                  <p class="text-xs text-purple-600 dark:text-purple-300 mt-1">Stock is managed per variation (see Variations section below)</p>
                </div>
                <div v-else class="flex items-center justify-between">
                  <span class="text-gray-600 dark:text-gray-400">Stock Quantity</span>
                  <span class="font-bold text-gray-900 dark:text-white">{{ product.stock_quantity ?? 0 }}</span>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>


