<script setup>
import AdminDashboardLayout from "@/components/layout/admin/AdminDashboardLayout.vue"
import Card from "@/components/ui/card.vue"
import CardContent from "@/components/ui/card-content.vue"
import CardHeader from "@/components/ui/card-header.vue"
import CardTitle from "@/components/ui/card-title.vue"
import Button from "@/components/ui/button.vue"
import Input from "@/components/ui/input.vue"
import { router, useForm } from '@inertiajs/vue3'
import { Sparkles, ArrowLeft, Search, X } from 'lucide-vue-next'
import { ref, computed, onMounted } from 'vue'

const props = defineProps({
  sponsoredProduct: {
    type: Object,
    required: true
  },
  products: {
    type: Array,
    default: () => []
  }
})

const form = useForm({
  product_id: props.sponsoredProduct.product_id || '',
  start_date: props.sponsoredProduct.start_date || '',
  end_date: props.sponsoredProduct.end_date || '',
  position: props.sponsoredProduct.position || 1,
  is_active: props.sponsoredProduct.is_active ?? true,
})

const productSearch = ref('')
const showProductModal = ref(false)
const selectedProduct = ref(null)

onMounted(() => {
  if (props.sponsoredProduct.product) {
    selectedProduct.value = {
      id: props.sponsoredProduct.product.id,
      name: props.sponsoredProduct.product.name,
      image: props.sponsoredProduct.product.images && props.sponsoredProduct.product.images.length > 0
        ? (typeof props.sponsoredProduct.product.images[0] === 'string' 
          ? `/storage/${props.sponsoredProduct.product.images[0]}` 
          : `/storage/${props.sponsoredProduct.product.images[0].url}`)
        : '/placeholder-product.jpg',
      vendor: {
        store_name: props.sponsoredProduct.product.vendor?.store_name || 'N/A'
      },
      price: props.sponsoredProduct.product.price,
      sale_price: props.sponsoredProduct.product.sale_price
    }
  }
})

const filteredProducts = computed(() => {
  if (!productSearch.value) return props.products.slice(0, 20)
  const search = productSearch.value.toLowerCase()
  return props.products.filter(p => 
    p.name.toLowerCase().includes(search) ||
    p.vendor.store_name.toLowerCase().includes(search)
  ).slice(0, 20)
})

const selectProduct = (product) => {
  selectedProduct.value = product
  form.product_id = product.id
  productSearch.value = ''
  showProductModal.value = false
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-NG', {
    style: 'currency',
    currency: 'NGN'
  }).format(amount || 0)
}

const submit = () => {
  form.put(`/admin/sponsored-products/${props.sponsoredProduct.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      router.visit('/admin/sponsored-products')
    },
  })
}
</script>

<template>
  <AdminDashboardLayout>
    <div class="p-4 lg:p-6">
      <Button @click="router.visit('/admin/sponsored-products')" variant="outline" class="mb-4">
        <ArrowLeft class="h-4 w-4 mr-2" />
        Back to Sponsored Products
      </Button>

      <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white mb-2">Edit Sponsored Product</h1>
        <p class="text-gray-600 dark:text-gray-400">Update sponsored product campaign details</p>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Product Selection</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">Product *</label>
              <div v-if="selectedProduct" class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 flex items-center gap-4">
                <img 
                  :src="selectedProduct.image" 
                  :alt="selectedProduct.name"
                  class="w-16 h-16 object-cover rounded"
                />
                <div class="flex-1">
                  <h4 class="font-medium">{{ selectedProduct.name }}</h4>
                  <p class="text-sm text-gray-500">{{ selectedProduct.vendor.store_name }}</p>
                  <p class="text-sm font-semibold text-[#F68B1E] mt-1">
                    {{ formatCurrency(selectedProduct.sale_price || selectedProduct.price) }}
                  </p>
                </div>
                <Button type="button" variant="ghost" size="sm" @click="showProductModal = true">
                  <Search class="h-4 w-4" />
                </Button>
              </div>
              <Button 
                v-else
                type="button" 
                variant="outline" 
                @click="showProductModal = true"
                class="w-full"
              >
                <Search class="h-4 w-4 mr-2" />
                Select Product
              </Button>
              <p v-if="form.errors.product_id" class="text-red-500 text-xs mt-1">{{ form.errors.product_id }}</p>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Campaign Details</CardTitle>
          </CardHeader>
          <CardContent class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-medium mb-1">Start Date *</label>
                <Input v-model="form.start_date" type="date" required />
                <p v-if="form.errors.start_date" class="text-red-500 text-xs mt-1">{{ form.errors.start_date }}</p>
              </div>

              <div>
                <label class="block text-sm font-medium mb-1">End Date *</label>
                <Input v-model="form.end_date" type="date" required />
                <p v-if="form.errors.end_date" class="text-red-500 text-xs mt-1">{{ form.errors.end_date }}</p>
              </div>
            </div>

            <div>
              <label class="block text-sm font-medium mb-1">Position *</label>
              <Input v-model.number="form.position" type="number" min="1" max="10" required />
              <p class="text-xs text-gray-500 mt-1">Display position/priority (1-10, lower numbers appear first)</p>
              <p v-if="form.errors.position" class="text-red-500 text-xs mt-1">{{ form.errors.position }}</p>
            </div>

            <div class="flex items-center gap-2">
              <input v-model="form.is_active" type="checkbox" class="rounded" />
              <label class="text-sm font-medium">Active</label>
            </div>
          </CardContent>
        </Card>

        <div class="flex gap-2">
          <Button type="submit" :disabled="form.processing || !form.product_id">
            <Sparkles class="h-4 w-4 mr-2" />
            Update Sponsored Product
          </Button>
          <Button type="button" variant="outline" @click="router.visit('/admin/sponsored-products')">
            Cancel
          </Button>
        </div>
      </form>

      <!-- Product Selection Modal -->
      <div
        v-if="showProductModal"
        @click.self="showProductModal = false"
        class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4"
      >
        <div class="bg-white dark:bg-gray-800 rounded-lg max-w-4xl w-full max-h-[80vh] overflow-hidden flex flex-col">
          <div class="p-6 border-b dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-xl font-bold">Select Product</h3>
              <Button variant="ghost" size="sm" @click="showProductModal = false">
                <X class="h-4 w-4" />
              </Button>
            </div>
            <div class="relative">
              <Search class="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
              <Input
                v-model="productSearch"
                type="text"
                placeholder="Search products..."
                class="pl-10"
              />
            </div>
          </div>
          <div class="flex-1 overflow-y-auto p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div
                v-for="product in filteredProducts"
                :key="product.id"
                @click="selectProduct(product)"
                class="border border-gray-200 dark:border-gray-700 rounded-lg p-4 hover:border-[#F68B1E] cursor-pointer transition-colors"
              >
                <div class="flex items-center gap-4">
                  <img 
                    :src="product.image" 
                    :alt="product.name"
                    class="w-16 h-16 object-cover rounded"
                  />
                  <div class="flex-1">
                    <h4 class="font-medium text-sm">{{ product.name }}</h4>
                    <p class="text-xs text-gray-500">{{ product.vendor.store_name }}</p>
                    <p class="text-sm font-semibold text-[#F68B1E] mt-1">
                      {{ formatCurrency(product.sale_price || product.price) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
            <div v-if="filteredProducts.length === 0" class="text-center py-8 text-gray-500">
              <p>No products found</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminDashboardLayout>
</template>

