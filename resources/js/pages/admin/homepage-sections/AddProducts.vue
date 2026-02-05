<script setup>
import AdminDashboardLayout from '@/components/layout/admin/AdminDashboardLayout.vue'
import Card from '@/components/ui/card.vue'
import CardContent from '@/components/ui/card-content.vue'
import CardHeader from '@/components/ui/card-header.vue'
import CardTitle from '@/components/ui/card-title.vue'
import CardDescription from '@/components/ui/card-description.vue'
import Button from '@/components/ui/button.vue'
import Input from '@/components/ui/input.vue'
import { Head, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import axios from 'axios'

const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
import { ArrowLeft, Search, Plus, ChevronLeft, ChevronRight, Loader2 } from 'lucide-vue-next'

const props = defineProps({
  section: { type: Object, required: true },
})

const searchQuery = ref('')
const products = ref([])
const loading = ref(false)
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 15,
  total: 0,
})
const addingId = ref(null)
const addError = ref(null)

const fetchProducts = () => {
  addError.value = null
  loading.value = true
  axios
    .get('/admin/homepage-sections/product-search', {
      params: {
        q: searchQuery.value,
        section_id: props.section.id,
        page: pagination.value.current_page,
        per_page: 15,
      },
    })
    .then((r) => {
      products.value = r.data.products || []
      if (r.data.pagination) {
        pagination.value = r.data.pagination
      }
    })
    .catch(() => {
      products.value = []
    })
    .finally(() => {
      loading.value = false
    })
}

watch(
  [searchQuery, () => props.section.id],
  () => {
    pagination.value = { ...pagination.value, current_page: 1 }
    fetchProducts()
  },
  { immediate: true }
)

const goToPage = (page) => {
  const p = Number(page)
  if (p >= 1 && p <= pagination.value.last_page) {
    pagination.value = { ...pagination.value, current_page: p }
    fetchProducts()
  }
}

const addProduct = async (product) => {
  addingId.value = product.id
  addError.value = null
  try {
    await axios.post(
      `/admin/homepage-sections/${props.section.id}/products`,
      { product_id: product.id },
      {
        headers: {
          'X-CSRF-TOKEN': getCsrfToken(),
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      }
    )
    await fetchProducts()
  } catch (err) {
    const msg = err.response?.data?.message || err.response?.data?.errors?.product_id?.[0] || 'Failed to add product.'
    addError.value = msg
  } finally {
    addingId.value = null
  }
}

const formatCurrency = (n) =>
  new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN' }).format(n || 0)
</script>

<template>
  <AdminDashboardLayout>
    <Head :title="`Add products: ${section.name}`" />
    <div class="min-h-screen bg-gradient-to-b from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
      <div class="p-4 sm:p-6 lg:p-8 max-w-4xl mx-auto">
        <Button
          variant="ghost"
          class="mb-4 sm:mb-6 -ml-1 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
          @click="router.visit(`/admin/homepage-sections/${section.id}/edit`)"
        >
          <ArrowLeft class="h-4 w-4 mr-2 shrink-0" />
          Back to section
        </Button>

        <Card class="shadow-lg border-0 overflow-hidden rounded-2xl">
          <CardHeader class="bg-white dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700 px-4 sm:px-6 py-4 sm:py-5">
            <CardTitle class="text-lg sm:text-xl font-semibold text-gray-900 dark:text-white">
              Add products to “{{ section.name }}”
            </CardTitle>
            <CardDescription class="text-sm text-gray-500 dark:text-gray-400 mt-1">
              Search for approved products and click Add to add them to this section. Products already in the section are not shown.
            </CardDescription>
          </CardHeader>
          <CardContent class="p-4 sm:p-6 space-y-4">
            <div v-if="addError" class="rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-700 dark:text-red-300">
              {{ addError }}
            </div>
            <div class="relative w-full max-w-md">
              <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 shrink-0" />
              <Input
                v-model="searchQuery"
                type="text"
                placeholder="Search by name or SKU..."
                class="pl-10 rounded-lg w-full"
                @keydown.enter.prevent="fetchProducts"
              />
            </div>

            <div
              v-if="loading"
              class="flex items-center justify-center py-16 text-gray-500 bg-black/10 dark:bg-black/20 rounded-xl"
            >
              <Loader2 class="h-8 w-8 animate-spin" />
            </div>

            <div
              v-else-if="products.length === 0"
              class="rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 py-12 sm:py-16 px-4 text-center text-gray-500 dark:text-gray-400 text-sm"
            >
              {{ searchQuery ? 'No products match your search.' : 'No products available to add.' }}
            </div>

            <template v-else>
              <ul class="divide-y divide-gray-200 dark:divide-gray-700 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-800/50">
                <li
                  v-for="p in products"
                  :key="p.id"
                  class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 p-4 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                >
                  <img
                    :src="p.image || '/placeholder-product.jpg'"
                    :alt="p.name"
                    class="h-14 w-14 rounded-lg object-cover bg-gray-100 dark:bg-gray-700 shrink-0"
                  />
                  <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-900 dark:text-white truncate">{{ p.name }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatCurrency(p.sale_price || p.price) }}</p>
                  </div>
                  <Button
                    variant="outline"
                    size="sm"
                    class="shrink-0 w-full sm:w-auto"
                    :disabled="addingId === p.id"
                    @click="addProduct(p)"
                  >
                    <Loader2 v-if="addingId === p.id" class="h-4 w-4 animate-spin sm:mr-1.5" />
                    <Plus v-else class="h-4 w-4 sm:mr-1.5" />
                    Add
                  </Button>
                </li>
              </ul>

              <div
                v-if="pagination.last_page > 1"
                class="flex flex-col sm:flex-row flex-wrap items-center justify-between gap-3 pt-4"
              >
                <p class="text-sm text-gray-600 dark:text-gray-400 order-2 sm:order-1">
                  Showing {{ (pagination.current_page - 1) * pagination.per_page + 1 }}–{{
                    Math.min(pagination.current_page * pagination.per_page, pagination.total)
                  }}
                  of {{ pagination.total }}
                </p>
                <div class="flex items-center gap-2 order-1 sm:order-2">
                  <Button
                    variant="outline"
                    size="sm"
                    :disabled="pagination.current_page <= 1"
                    @click="goToPage(pagination.current_page - 1)"
                  >
                    <ChevronLeft class="h-4 w-4" />
                  </Button>
                  <span class="px-2 text-sm text-gray-600 dark:text-gray-400 min-w-[100px] text-center">
                    Page {{ pagination.current_page }} of {{ pagination.last_page }}
                  </span>
                  <Button
                    variant="outline"
                    size="sm"
                    :disabled="pagination.current_page >= pagination.last_page"
                    @click="goToPage(pagination.current_page + 1)"
                  >
                    <ChevronRight class="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </template>
          </CardContent>
        </Card>
      </div>
    </div>
  </AdminDashboardLayout>
</template>
